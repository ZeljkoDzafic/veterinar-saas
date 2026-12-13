<?php

namespace Tests\Feature\Scheduling;

use App\Mail\StaffAppointmentRequestMail;
use App\Models\Organization;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * A-11 (AUDIT N5): the anonymous booking endpoint trusts nothing the caller says about WHO they
 * are. It never accepts or validates an animal_id/owner_id; it records a new, unverified owner and
 * animal and a `requested` appointment. Every request runs as the unprivileged app role.
 */
class PublicBookingTrustTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Organization $other;

    private int $serviceId;

    private int $existingOwnerId;

    private int $existingAnimalId;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $this->org = $this->makeOrg('Ordinacija');
        $this->other = $this->makeOrg('Druga');
        $species = $this->makeSpecies();
        $owner = $this->makeOwner($this->org, 'postojeci@example.test', 'Postojeci');
        $this->existingOwnerId = $owner->id;
        $this->existingAnimalId = $this->makeAnimal($this->org, $owner, 'Postojeci pas')->id;

        $this->serviceId = DB::table('services')->insertGetId($this->service($this->org->id, 'Pregled', ['booking_mode' => 'direct']));
        DB::table('species')->where('id', $species->id)->update(['is_active' => true]);

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /** @param array<string, mixed> $extra */
    private function service(int $orgId, string $name, array $extra = []): array
    {
        return $extra + [
            'organization_id' => $orgId, 'name' => $name, 'type' => 'consultation', 'booking_mode' => 'indirect',
            'duration_minutes' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ];
    }

    /** @param array<string, mixed> $override */
    private function payload(array $override = []): array
    {
        return array_replace_recursive([
            'service_id' => $this->serviceId,
            'starts_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
            'owner' => ['first_name' => 'Nova', 'last_name' => 'Osoba', 'phone' => '+38761000111', 'email' => 'nova@example.test'],
            'animal' => ['name' => 'Novi', 'species_code' => 'CANINE'],
            'reason' => 'Kontrola',
        ], $override);
    }

    private function book(array $payload, ?Organization $org = null): TestResponse
    {
        return $this->postJson('/api/public/'.($org ?? $this->org)->slug.'/booking/appointments', $payload);
    }

    #[Test]
    public function anonymousCallerCreatesANewUnverifiedRecordAndARequestedAppointment(): void
    {
        $this->book($this->payload())->assertCreated()->assertJsonPath('data.status', 'requested');

        $appointment = $this->asOwner(fn () => DB::table('appointments')->first());
        $this->assertSame('requested', $appointment->status, 'never auto-confirmed, even for a "direct" service');
        $this->assertNull($appointment->created_by);
        $this->assertNotSame($this->existingOwnerId, (int) $appointment->owner_id);
        $this->assertNotSame($this->existingAnimalId, (int) $appointment->animal_id);

        $owner = $this->asOwner(fn () => DB::table('owners')->where('id', $appointment->owner_id)->first());
        $this->assertSame($this->org->id, (int) $owner->organization_id);
        $this->assertTrue((bool) json_decode($owner->preferences, true)['unverified']);
        $this->assertSame(1, $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'public_booking.requested')->count()));
    }

    #[Test]
    public function aCallerCannotBookForAnExistingAnimalOrOwnerByNamingItsId(): void
    {
        // The legacy contract: animal_id + owner_id of a real client of this practice.
        $legacy = ['service_id' => $this->serviceId, 'starts_at' => now()->addDays(2)->setTime(11, 0)->toIso8601String(),
            'animal_id' => $this->existingAnimalId, 'owner_id' => $this->existingOwnerId, 'ends_at' => now()->addDays(2)->setTime(11, 30)->toIso8601String()];

        $this->book($legacy)->assertUnprocessable();
        $this->assertSame(0, $this->asOwner(fn () => DB::table('appointments')->count()));

        // Even next to a valid new-client block the ids are ignored, not honoured.
        $this->book($this->payload(['animal_id' => $this->existingAnimalId, 'owner_id' => $this->existingOwnerId]))->assertCreated();
        $appointment = $this->asOwner(fn () => DB::table('appointments')->first());
        $this->assertNotSame($this->existingAnimalId, (int) $appointment->animal_id);
        $this->assertNotSame($this->existingOwnerId, (int) $appointment->owner_id);
        $this->assertSame(0, $this->asOwner(fn () => DB::table('appointments')->where('animal_id', $this->existingAnimalId)->count()));
    }

    #[Test]
    public function aMatchingPhoneOrEmailDoesNotAttachTheRequestToTheExistingClient(): void
    {
        $this->asOwner(fn () => DB::table('owners')->where('id', $this->existingOwnerId)->update(['phone' => '+38761000111']));

        $this->book($this->payload(['owner' => ['email' => 'postojeci@example.test']]))->assertCreated();

        $this->assertNotSame($this->existingOwnerId, (int) $this->asOwner(fn () => DB::table('appointments')->value('owner_id')));
        $this->assertSame(2, $this->asOwner(fn () => DB::table('owners')->where('organization_id', $this->org->id)->count()), 'a second, separate record that staff merge');
    }

    #[Test]
    public function slotLookupDoesNotRevealWhetherAnAnimalIdExists(): void
    {
        $url = '/api/public/'.$this->org->slug.'/booking/slots?service_id='.$this->serviceId.'&date_from='.now()->addDay()->toDateString();

        $known = $this->getJson($url.'&animal_id='.$this->existingAnimalId);
        $unknown = $this->getJson($url.'&animal_id=99999999');

        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertSame(200, $known->getStatusCode());
    }

    #[Test]
    public function emergencyAndStaffOnlyServicesAreNotBookableOnlineAndTheNumberIsShown(): void
    {
        [$emergency, $staffOnly] = $this->asOwner(function () {
            DB::table('organizations')->where('id', $this->org->id)->update(['phone' => '+38733123456']);

            return [
                DB::table('services')->insertGetId($this->service($this->org->id, 'Hitno', ['booking_mode' => 'emergency', 'is_emergency' => true])),
                DB::table('services')->insertGetId($this->service($this->org->id, 'Operacija', ['booking_mode' => 'staff_only'])),
            ];
        });

        foreach ([$emergency, $staffOnly] as $id) {
            $this->book($this->payload(['service_id' => $id]))->assertUnprocessable()->assertJsonPath('phone', '+38733123456');
        }
        $this->assertSame(0, $this->asOwner(fn () => DB::table('appointments')->count()));
    }

    #[Test]
    public function aServiceOfAnotherPracticeIsNotReachableThroughThisSlug(): void
    {
        $foreign = $this->asOwner(fn () => DB::table('services')->insertGetId($this->service($this->other->id, 'Tudja usluga')));

        $this->book($this->payload(['service_id' => $foreign]))->assertStatus(422);
        $this->assertSame(0, $this->asOwner(fn () => DB::table('appointments')->count()));
    }

    #[Test]
    public function overlappingRequestsAreRefusedAndOnePhoneCannotFloodThePractice(): void
    {
        $this->book($this->payload())->assertCreated();
        $this->book($this->payload(['owner' => ['phone' => '+38761000222']]))->assertStatus(409);

        foreach ([11, 12] as $hour) {
            $this->book($this->payload(['starts_at' => now()->addDays(2)->setTime($hour, 0)->toIso8601String()]))->assertCreated();
        }
        $this->book($this->payload(['starts_at' => now()->addDays(2)->setTime(14, 0)->toIso8601String()]))->assertStatus(429);
    }

    #[Test]
    public function unknownPracticeAndMissingNewClientDataAreRefused(): void
    {
        $ghost = $this->postJson('/api/public/nema-takve/booking/appointments', $this->payload());
        $ghost->assertNotFound();

        $this->book(['service_id' => $this->serviceId, 'starts_at' => now()->addDays(2)->toIso8601String()])->assertUnprocessable();
    }

    #[Test]
    public function anAnonymousRequestNotifiesOnlyThisPracticesReceptionAndAdmins(): void
    {
        $this->asOwner(function () {
            $make = function (int $orgId, string $email, string $role): void {
                $userId = DB::table('users')->insertGetId(['email' => $email, 'password' => 'x', 'first_name' => 'S', 'last_name' => 'U', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('user_organizations')->insert(['user_id' => $userId, 'organization_id' => $orgId, 'is_default' => true, 'joined_at' => now()]);
                $roleId = DB::table('roles')->where('key', $role)->value('id') ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('user_roles')->insert(['user_id' => $userId, 'organization_id' => $orgId, 'role_id' => $roleId]);
            };
            $make($this->org->id, 'admin-ovdje@example.test', 'org_admin');
            $make($this->other->id, 'admin-drugdje@example.test', 'org_admin');
        });
        Mail::fake();

        $this->postJson('/api/public/'.$this->org->slug.'/booking/appointments', $this->payload())->assertCreated();

        Mail::assertSent(StaffAppointmentRequestMail::class, 1);
        Mail::assertSent(StaffAppointmentRequestMail::class, fn (StaffAppointmentRequestMail $m) => $m->hasTo('admin-ovdje@example.test') && ! $m->hasTo('admin-drugdje@example.test'));
    }
}
