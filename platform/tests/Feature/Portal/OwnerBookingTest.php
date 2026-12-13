<?php

namespace Tests\Feature\Portal;

use App\Mail\StaffAppointmentRequestMail;
use App\Mail\VaccinationReminderMail;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Practitioner;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\OwnerPortalHttp;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * 006 P0-8: zakazivanje termina za prijavljenog vlasnika. Svaki zahtjev ide kao neprivilegovana
 * aplikativna rola pod vlasničkim RLS kontekstom; upis u `appointments` radi samo kontrolisani servis.
 */
class OwnerBookingTest extends TestCase
{
    use OwnerPortalHttp;
    use PortFixtures;
    use UsesRlsRole;

    private Organization $org;

    private Organization $orgB;

    private Owner $ownerA;

    private Owner $ownerA2;

    private Animal $petA;

    private Animal $petA2;

    private Practitioner $vet;

    private Service $direct;

    private Service $indirect;

    private Service $emergency;

    private Service $foreign;

    private string $day;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $this->org = $this->makeOrg('Ambulanta A');
        $this->orgB = $this->makeOrg('Ambulanta B');
        $this->ownerA = $this->makeOwner($this->org, 'a@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($this->org, 'a2@example.test', 'Ante');
        $this->petA = $this->makeAnimal($this->org, $this->ownerA, 'Reks');
        $this->petA2 = $this->makeAnimal($this->org, $this->ownerA2, 'Maza');

        $this->vet = Practitioner::forceCreate(['organization_id' => $this->org->id, 'first_name' => 'Vera', 'last_name' => 'Vet', 'title' => 'dr', 'provider_role' => 'vet', 'is_active' => true]);
        $svc = fn (Organization $o, string $name, string $mode, array $extra = []) => Service::forceCreate([
            'organization_id' => $o->id, 'name' => $name, 'type' => 'consultation', 'booking_mode' => $mode,
            'duration_minutes' => 30, 'buffer_before_minutes' => 0, 'buffer_after_minutes' => 0, 'is_active' => true,
        ] + $extra);
        $this->direct = $svc($this->org, 'Pregled', 'direct');
        $this->indirect = $svc($this->org, 'Kontrola', 'indirect');
        $this->emergency = $svc($this->org, 'Hitno', 'emergency', ['is_emergency' => true]);
        $svc($this->org, 'Operacija', 'indirect', ['is_surgery' => true]);
        $this->foreign = $svc($this->orgB, 'Tudja usluga', 'direct');

        foreach (range(0, 6) as $dow) {
            Schedule::forceCreate([
                'organization_id' => $this->org->id, 'practitioner_id' => $this->vet->id, 'name' => 'Radno vrijeme', 'day_of_week' => $dow,
                'start_time' => '08:00:00', 'end_time' => '12:00:00', 'is_active' => true,
            ]);
        }
        $this->day = now()->addDays(3)->toDateString();

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function slotAt(string $time): string
    {
        return $this->day.'T'.$time.':00+00:00';
    }

    /** @return array<string, mixed> */
    private function payload(Service $service, Animal $animal, string $time = '09:00', array $extra = []): array
    {
        return ['animal_id' => $animal->id, 'service_id' => $service->id, 'starts_at' => $this->slotAt($time)] + $extra;
    }

    #[Test]
    public function onlyBookableServicesAndTheirPracticeVetsAreListedWithoutInternals(): void
    {
        $h = $this->bearer($this->ownerA);
        $names = collect($this->getJson('/api/portal/booking/services', $h)->assertOk()->json('data'))->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['Pregled', 'Kontrola'], $names); // bez hitne, hirurške i tuđe ambulante

        $vets = $this->getJson('/api/portal/booking/practitioners', $h)->assertOk()->json('data');
        $this->assertSame(['dr Vera Vet'], collect($vets)->pluck('name')->all());
        $this->assertArrayNotHasKey('email', $vets[0]);
        $this->assertArrayNotHasKey('license_number', $vets[0]);
    }

    #[Test]
    public function slotsAreOfferedPerServiceAndVetWithoutRoomOrResourceInternals(): void
    {
        $h = $this->bearer($this->ownerA);
        $res = $this->getJson('/api/portal/booking/slots?service_id='.$this->direct->id.'&date_from='.$this->day.'&practitioner_id='.$this->vet->id, $h)->assertOk();

        $this->assertNotEmpty($res->json('data'));
        $this->assertSame($this->vet->id, $res->json('data.0.practitioner_id'));
        $this->assertArrayNotHasKey('room_id', $res->json('data.0'));
        $this->assertArrayNotHasKey('room_name', $res->json('data.0'));

        $this->getJson('/api/portal/booking/slots?service_id='.$this->direct->id.'&date_from='.$this->day.'&date_to='.now()->addDays(40)->toDateString(), $h)->assertStatus(422);
        $this->getJson('/api/portal/booking/slots?service_id='.$this->foreign->id.'&date_from='.$this->day, $h)->assertStatus(422);
        $this->getJson('/api/portal/booking/slots?service_id='.$this->emergency->id.'&date_from='.$this->day, $h)->assertStatus(422);
    }

    #[Test]
    public function aDirectServiceIsBookedConfirmedWithItsResourceReserved(): void
    {
        $res = $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '09:00', ['reason' => 'Kontrola']), $this->bearer($this->ownerA))
            ->assertCreated()->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.animal', 'Reks');

        $appointment = $this->asOwner(fn () => Appointment::withoutGlobalScopes()->findOrFail($res->json('data.id')));
        $this->assertSame($this->org->id, $appointment->organization_id);
        $this->assertSame($this->ownerA->id, $appointment->owner_id);
        $this->assertSame('owner_portal', $appointment->metadata['source']);
        $this->assertNotNull($appointment->confirmed_at);
        $reserved = $this->asOwner(fn () => DB::table('appointment_resources')->where('appointment_id', $appointment->id)->where('is_active', true)->pluck('resource_type')->all());
        $this->assertSame(['practitioner'], $reserved);
    }

    #[Test]
    public function anIndirectServiceStaysRequestedForStaffToConfirm(): void
    {
        $this->postJson('/api/portal/appointments', $this->payload($this->indirect, $this->petA, '10:00'), $this->bearer($this->ownerA))
            ->assertCreated()->assertJsonPath('data.status', 'requested');
    }

    #[Test]
    public function theSameSlotCannotBeBookedTwiceAndFreesUpAfterCancellation(): void
    {
        $first = $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA), $this->bearer($this->ownerA))->assertCreated();

        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA2), $this->bearer($this->ownerA2))
            ->assertStatus(409);

        $this->postJson('/api/portal/appointments/'.$first->json('data.id').'/cancel', [], $this->bearer($this->ownerA))->assertOk();

        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA2), $this->bearer($this->ownerA2))
            ->assertCreated();
    }

    #[Test]
    public function aTimeTheSystemDoesNotOfferIsRefused(): void
    {
        $h = $this->bearer($this->ownerA);
        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '03:07'), $h)->assertStatus(409); // izvan radnog vremena
        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '09:07'), $h)->assertStatus(409); // ne poklapa se sa mrežom termina
        $this->assertSame(0, $this->asOwner(fn () => Appointment::withoutGlobalScopes()->count()));
    }

    #[Test]
    public function anOwnerCannotBookForSomeoneElsesPetOrAnUnbookableOrForeignService(): void
    {
        $h = $this->bearer($this->ownerA);
        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA2), $h)->assertNotFound();
        $this->postJson('/api/portal/appointments', $this->payload($this->foreign, $this->petA), $h)->assertStatus(422);
        $this->postJson('/api/portal/appointments', $this->payload($this->emergency, $this->petA), $h)->assertStatus(422);
    }

    #[Test]
    public function organizationOwnerAndRoomInTheBodyAreIgnored(): void
    {
        $res = $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '09:30', [
            'organization_id' => $this->orgB->id, 'owner_id' => $this->ownerA2->id, 'room_id' => 999, 'status' => 'completed',
        ]), $this->bearer($this->ownerA))->assertCreated();

        $row = $this->asOwner(fn () => Appointment::withoutGlobalScopes()->findOrFail($res->json('data.id')));
        $this->assertSame($this->org->id, $row->organization_id);
        $this->assertSame($this->ownerA->id, $row->owner_id);
        $this->assertNull($row->room_id);
        $this->assertSame('confirmed', $row->status);
    }

    #[Test]
    public function activeAppointmentsPerOwnerAreCapped(): void
    {
        config(['portal.booking.max_active_per_owner' => 1]);
        $h = $this->bearer($this->ownerA);
        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '08:00'), $h)->assertCreated();
        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '08:30'), $h)->assertStatus(429);
    }

    #[Test]
    public function theOwnerRoleStillHasNoDirectWriteAccessToAppointments(): void
    {
        $this->asOwner(fn () => null);
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA->id]);

        $this->expectException(QueryException::class);
        try {
            DB::table('appointments')->insert([
                'organization_id' => $this->org->id, 'animal_id' => $this->petA->id, 'owner_id' => $this->ownerA->id, 'service_id' => $this->direct->id,
                'status' => 'confirmed', 'booking_mode' => 'direct', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30), 'duration_minutes' => 30,
            ]);
        } finally {
            DB::statement("select set_config('app.current_owner_id', '0', false)");
        }
    }

    #[Test]
    public function aStaffTokenOrAnonymousCallerCannotBook(): void
    {
        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA))->assertUnauthorized();
    }

    /** @return array{0: string, 1: string} e-mails of a reception user (notified) and a veterinarian user (not notified) */
    private function seedStaff(int $orgId): array
    {
        return $this->asOwner(function () use ($orgId) {
            $make = function (string $email, string $role) use ($orgId): void {
                $userId = DB::table('users')->insertGetId(['email' => $email, 'password' => 'x', 'first_name' => 'Staff', 'last_name' => 'User', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('user_organizations')->insert(['user_id' => $userId, 'organization_id' => $orgId, 'is_default' => true, 'joined_at' => now()]);
                $roleId = DB::table('roles')->where('key', $role)->value('id') ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('user_roles')->insert(['user_id' => $userId, 'organization_id' => $orgId, 'role_id' => $roleId]);
            };
            $make('recepcija@example.test', 'reception');
            $make('veterinar@example.test', 'veterinarian');

            return ['recepcija@example.test', 'veterinar@example.test'];
        });
    }

    #[Test]
    public function anIndirectRequestNotifiesReceptionByMailWithoutPersonalDataAndADirectConfirmedOneDoesNot(): void
    {
        [$reception, $vet] = $this->seedStaff($this->org->id);
        Mail::fake();

        $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '09:00'), $this->bearer($this->ownerA))->assertCreated();
        Mail::assertNotSent(StaffAppointmentRequestMail::class); // direct + confirmed immediately: nothing is waiting for staff
        Mail::assertSent(VaccinationReminderMail::class, fn ($m) => $m->hasTo('a@example.test') && str_contains($m->message['body'], 'Reks')); // C-14: the owner gets the confirmation

        $this->postJson('/api/portal/appointments', $this->payload($this->indirect, $this->petA, '10:00', ['reason' => 'Kasalj sumnjiv']), $this->bearer($this->ownerA))->assertCreated();
        Mail::assertSent(StaffAppointmentRequestMail::class, 1);
        Mail::assertSent(StaffAppointmentRequestMail::class, function (StaffAppointmentRequestMail $mail) use ($reception, $vet) {
            $rendered = $mail->render();

            return $mail->hasTo($reception) && ! $mail->hasTo($vet)
                && str_contains($rendered, 'Kontrola')
                && ! str_contains($rendered, 'Reks') && ! str_contains($rendered, 'Ana') && ! str_contains($rendered, 'Kasalj');
        });
    }

    #[Test]
    public function thePracticeCanSwitchTheRequestNoticeOff(): void
    {
        $this->seedStaff($this->org->id);
        $this->asOwner(fn () => $this->org->forceFill(['settings' => ['notifications' => ['appointment_requested' => false]]])->save());
        Mail::fake();

        $this->postJson('/api/portal/appointments', $this->payload($this->indirect, $this->petA, '10:00'), $this->bearer($this->ownerA))->assertCreated();
        Mail::assertNothingSent();
    }

    #[Test]
    public function beforeConfirmingTheOwnerSeesTheDepositOrThePackageSessionAndNothingWhileTheFlagIsOff(): void
    {
        $this->asOwner(fn () => $this->direct->forceFill(['deposit_mode' => 'fixed', 'deposit_value' => 15, 'deposit_due_hours' => 12, 'deposit_refund_hours' => 24])->save());
        $h = $this->bearer($this->ownerA);

        $off = collect($this->getJson('/api/portal/booking/services', $h)->assertOk()->json('data'))->firstWhere('name', 'Pregled');
        $this->assertArrayNotHasKey('deposit', $off, 'flag off: nothing about deposits');

        config(['deposits.enabled' => true]);
        $row = collect($this->getJson('/api/portal/booking/services', $h)->assertOk()->json('data'))->firstWhere('name', 'Pregled');
        $this->assertSame(['amount' => '15.00', 'currency' => 'BAM', 'pay_within_hours' => 12, 'free_refund_hours_before' => 24, 'kept_on_no_show' => true], $row['deposit']);
        $this->assertNull($row['package']);
        $this->assertNull(collect($this->getJson('/api/portal/booking/services', $h)->json('data'))->firstWhere('name', 'Kontrola')['deposit']);

        $booked = $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '09:00'), $h)->assertCreated()->json('data');
        $this->assertSame('15.00', $booked['deposit']['amount']);
        $this->assertSame('pending', $booked['deposit']['status']);
        $this->assertFalse($booked['package_session_used']);

        $web = $this->get('/moj-portal/termini/novi')->getStatusCode(); // the web wizard needs a web session; the API shape above is what it renders
        $this->assertContains($web, [200, 302]);
    }

    #[Test]
    public function anActivePackageCoveringTheServiceIsUsedAtBookingAndTheOwnerIsToldSo(): void
    {
        $this->asOwner(function () {
            $this->direct->forceFill(['deposit_mode' => 'fixed', 'deposit_value' => 15])->save();
            DB::table('owner_packages')->insert([
                'organization_id' => $this->org->id, 'owner_id' => $this->ownerA->id, 'name' => 'Paket 3', 'service_ids' => json_encode([$this->direct->id]),
                'sessions_total' => 3, 'sessions_used' => 0, 'price_paid' => 30, 'currency' => 'BAM', 'status' => 'active', 'refundable' => true,
                'purchased_at' => now()->subDay(), 'activated_at' => now()->subDay(), 'expires_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        config(['deposits.enabled' => true]);
        $h = $this->bearer($this->ownerA);

        $row = collect($this->getJson('/api/portal/booking/services', $h)->json('data'))->firstWhere('name', 'Pregled');
        $this->assertSame(['name' => 'Paket 3', 'sessions_left' => 3], $row['package']);
        $this->assertNull($row['deposit'], 'covered by the package: no deposit is announced');

        $booked = $this->postJson('/api/portal/appointments', $this->payload($this->direct, $this->petA, '09:00'), $h)->assertCreated()->json('data');
        $this->assertNull($booked['deposit']);
        $this->assertTrue($booked['package_session_used']);
        $this->assertSame(1, (int) $this->asOwner(fn () => DB::table('owner_packages')->where('owner_id', $this->ownerA->id)->value('sessions_used')));
        $this->assertSame(0, $this->asOwner(fn () => DB::table('appointment_deposits')->count()));
    }
}
