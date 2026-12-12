<?php

namespace Tests\Feature\Portal;

use App\Domain\Privacy\OwnerAnonymizer;
use App\Jobs\DeliverPortalOtp;
use App\Models\Consent;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * A-10 (AUDIT N4): the owner portal works under owner-scoped RLS. Every request here runs as the
 * unprivileged app role; a portal token belongs to the Owner row, and the database only ever
 * knows WHICH owner is asking (no organization context at all).
 */
class PortalUnderRlsTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    private const PHONE = '+38761555111';

    private Organization $orgA;

    private Organization $orgB;

    private Owner $ownerA1;

    private Owner $ownerA2;

    private Owner $ownerB1;

    /** @var array<string, int> */
    private array $animal = [];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');

        $this->orgA = $this->makeOrg('Ambulanta A');
        $this->orgB = $this->makeOrg('Ambulanta B');
        $this->ownerA1 = $this->makeOwner($this->orgA, 'a1@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($this->orgA, 'a2@example.test', 'Ante');
        $this->ownerB1 = $this->makeOwner($this->orgB, 'b1@example.test', 'Bosa');
        $this->ownerA1->forceFill(['phone' => self::PHONE])->save();
        $this->ownerA2->forceFill(['phone' => '+38761555222'])->save();
        $this->ownerB1->forceFill(['phone' => '+38761555333'])->save();

        $this->animal['a1'] = $this->makeAnimal($this->orgA, $this->ownerA1, 'Reks')->id;
        $this->animal['a1b'] = $this->makeAnimal($this->orgA, $this->ownerA1, 'Maca')->id;
        $this->animal['a2'] = $this->makeAnimal($this->orgA, $this->ownerA2, 'Tudji')->id;
        $this->animal['b1'] = $this->makeAnimal($this->orgB, $this->ownerB1, 'Strani')->id;

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /**
     * One test process serves many "requests": the resolved auth guards cache their user, which a
     * real request never does. Start every request with no remembered user.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        Auth::shouldUse('web');
        foreach (['portal', 'sanctum'] as $guard) {
            $instance = $this->app['auth']->guard($guard);
            if (method_exists($instance, 'forgetUser')) {
                $instance->forgetUser();
            }
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    /** @return array<string, string> */
    private function bearer(Owner $owner, ?array $abilities = null): array
    {
        $token = $this->asOwner(fn () => $owner->createToken('t', $abilities ?? ['portal', 'org:'.$owner->organization_id, 'owner:'.$owner->id]))->plainTextToken;

        return ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];
    }

    /** Signed record + unsigned draft for an animal (fixtures through the owner role). */
    private function record(int $animalId, Owner $owner, string $status = 'signed'): int
    {
        return $this->asOwnerWithoutFks(function () use ($animalId, $owner, $status) {
            $encounter = TenantRowFactory::insert('encounters', ['organization_id' => $owner->organization_id, 'owner_id' => $owner->id, 'animal_id' => $animalId, 'practitioner_id' => null, 'deleted_at' => null]);

            return (int) TenantRowFactory::insert('clinical_records', [
                'organization_id' => $owner->organization_id, 'encounter_id' => $encounter, 'animal_id' => $animalId, 'status' => $status,
                'record_type' => 'soap', 'subjective' => 'Povraćanje', 'plan' => 'Dijeta',
            ]);
        });
    }

    // ---------------------------------------------------------------- identity and tokens

    #[Test]
    public function otpLoginIssuesATokenBelongingToTheOwnerRowAndItWorks(): void
    {
        Queue::fake();
        $this->postJson('/api/portal/auth/otp/send', ['phone' => self::PHONE])->assertOk();
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function ($job) use (&$code) {
            $code = $job->code;

            return true;
        });

        $login = $this->postJson('/api/portal/auth/otp/verify', ['phone' => self::PHONE, 'otp' => $code])->assertOk();
        $token = $login->json('data.token');

        $row = $this->asOwner(fn () => DB::table('personal_access_tokens')->orderByDesc('id')->first());
        $this->assertSame(Owner::class, $row->tokenable_type);
        $this->assertSame($this->ownerA1->id, (int) $row->tokenable_id);
        $this->assertEqualsCanonicalizing(['portal', 'org:'.$this->orgA->id, 'owner:'.$this->ownerA1->id], json_decode($row->abilities, true));
        $this->assertNotNull($row->expires_at);

        $me = $this->withToken($token)->getJson('/api/portal/me')->assertOk();
        $this->assertSame($this->ownerA1->id, $me->json('data.owner.id'));
        $this->assertSame('Ambulanta A', $me->json('data.owner.practice'));
    }

    #[Test]
    public function aStaffUsersTokenIsRefusedByThePortal(): void
    {
        $user = $this->asOwner(fn () => User::forceCreate(['first_name' => 'Osoblje', 'last_name' => 'X', 'email' => 'staff@example.test', 'password' => bcrypt('x'), 'status' => 'active']));
        $token = $this->asOwner(fn () => $user->createToken('staff', ['portal', 'org:'.$this->orgA->id]))->plainTextToken;

        $this->getJson('/api/portal/animals', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        $this->getJson('/api/portal/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }

    #[Test]
    public function tokenAbilitiesAreCheckedOnEveryRequest(): void
    {
        $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1, []))->assertForbidden();
        $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1, ['portal']))->assertForbidden();
        // A token minted for another organization does not open this owner.
        $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1, ['portal', 'org:'.$this->orgB->id, 'owner:'.$this->ownerA1->id]))->assertForbidden();
        // ... nor for another owner's id.
        $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1, ['portal', 'org:'.$this->orgA->id, 'owner:'.$this->ownerA2->id]))->assertForbidden();
        $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1))->assertOk();
    }

    #[Test]
    public function aDeactivatedOrAnonymizedOwnerLosesAccessImmediately(): void
    {
        $headers = $this->bearer($this->ownerA1);
        $this->getJson('/api/portal/animals', $headers)->assertOk();

        $this->asOwner(fn () => DB::table('owners')->where('id', $this->ownerA1->id)->update(['is_active' => false]));
        $this->getJson('/api/portal/animals', $headers)->assertForbidden();

        $this->asOwner(fn () => DB::table('owners')->where('id', $this->ownerA1->id)->update(['is_active' => true, 'anonymized_at' => now()]));
        $this->getJson('/api/portal/animals', $headers)->assertForbidden();
    }

    #[Test]
    public function anExpiredTokenIsRefused(): void
    {
        $headers = $this->bearer($this->ownerA1);
        $this->travel(31)->days();

        $this->getJson('/api/portal/me', $headers)->assertUnauthorized();
    }

    #[Test]
    public function logoutRevokesTheToken(): void
    {
        $headers = $this->bearer($this->ownerA1);

        $this->postJson('/api/portal/auth/logout', [], $headers)->assertOk();

        $this->getJson('/api/portal/me', $headers)->assertUnauthorized();
    }

    #[Test]
    public function theOwnerContextDoesNotOutliveTheRequest(): void
    {
        $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1))->assertOk();

        $this->assertSame('0', DB::selectOne("select current_setting('app.current_owner_id', true) as v")->v);
    }

    // ---------------------------------------------------------------- reads are owner scoped

    #[Test]
    public function anOwnerSeesOnlyTheirOwnAnimalsAndAForeignOneIsA404(): void
    {
        $list = $this->getJson('/api/portal/animals', $this->bearer($this->ownerA1))->assertOk();
        $this->assertEqualsCanonicalizing(['Reks', 'Maca'], collect($list->json('data'))->pluck('name')->all());

        $this->getJson('/api/portal/animals/'.$this->animal['a1'], $this->bearer($this->ownerA1))->assertOk()->assertJsonPath('data.name', 'Reks');
        // same practice, other owner; other practice
        $this->getJson('/api/portal/animals/'.$this->animal['a2'], $this->bearer($this->ownerA1))->assertNotFound();
        $this->getJson('/api/portal/animals/'.$this->animal['b1'], $this->bearer($this->ownerA1))->assertNotFound();
        $this->getJson('/api/portal/animals/'.$this->animal['a2'].'/records', $this->bearer($this->ownerA1))->assertNotFound();
    }

    #[Test]
    public function aLinkedSecondOwnerSeesTheSharedAnimal(): void
    {
        $this->asOwner(fn () => DB::table('owner_animal')->insert(['owner_id' => $this->ownerA2->id, 'animal_id' => $this->animal['a1'], 'is_primary' => false, 'linked_at' => now()]));

        $names = collect($this->getJson('/api/portal/animals', $this->bearer($this->ownerA2))->assertOk()->json('data'))->pluck('name')->all();

        $this->assertEqualsCanonicalizing(['Tudji', 'Reks'], $names);
    }

    #[Test]
    public function onlySignedRecordsOfOwnAnimalsAreReadable(): void
    {
        $signed = $this->record($this->animal['a1'], $this->ownerA1);
        $draft = $this->record($this->animal['a1'], $this->ownerA1, 'draft');
        $foreign = $this->record($this->animal['a2'], $this->ownerA2);
        $headers = $this->bearer($this->ownerA1);

        $show = $this->getJson('/api/portal/records/'.$signed, $headers)->assertOk();
        $this->assertSame('Dijeta', $show->json('data.plan'));
        $this->assertArrayNotHasKey('author_id', $show->json('data'));
        $this->assertArrayNotHasKey('signature_hash', $show->json('data'));
        $this->getJson('/api/portal/records/'.$draft, $headers)->assertNotFound();
        $this->getJson('/api/portal/records/'.$foreign, $headers)->assertNotFound();

        $listed = $this->getJson('/api/portal/animals/'.$this->animal['a1'].'/records', $headers)->assertOk();
        $ids = collect($listed->json('data.encounters'))->flatMap(fn ($e) => collect($e['records'])->pluck('id'))->all();
        $this->assertSame([$signed], $ids);
    }

    #[Test]
    public function readingARecordLeavesAnAuditRowWithIdsOnly(): void
    {
        $signed = $this->record($this->animal['a1'], $this->ownerA1);

        $this->getJson('/api/portal/records/'.$signed, $this->bearer($this->ownerA1))->assertOk();

        $row = $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'portal.record_read')->first());
        $this->assertNotNull($row);
        $this->assertSame($this->orgA->id, (int) $row->organization_id);
        $this->assertStringNotContainsString('Povra', (string) $row->metadata);
    }

    #[Test]
    public function anOwnerIdIsNeverMistakenForAStaffUserId(): void
    {
        // A staff user whose id equals the owner's id, with a membership in ANOTHER practice.
        $this->asOwner(function () {
            DB::table('users')->insert(['id' => $this->ownerA1->id, 'first_name' => 'Osoblje', 'last_name' => 'Isti Id', 'email' => 'same-id@example.test', 'password' => 'x', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_organizations')->insert(['user_id' => $this->ownerA1->id, 'organization_id' => $this->orgB->id, 'is_default' => true, 'joined_at' => now()]);
        });
        $record = $this->record($this->animal['a1'], $this->ownerA1);

        $this->getJson('/api/portal/records/'.$record, $this->bearer($this->ownerA1))->assertOk();

        // The audit row records the OWNER action without attributing it to the staff user that
        // happens to share the number, and nothing of practice B became visible meanwhile.
        $row = $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'portal.record_read')->first());
        $this->assertNull($row->user_id);
        $this->assertSame($this->ownerA1->id, json_decode($row->metadata, true)['owner_id']);
        $this->getJson('/api/portal/animals/'.$this->animal['b1'], $this->bearer($this->ownerA1))->assertNotFound();
    }

    // ---------------------------------------------------------------- database level proofs

    #[Test]
    public function withoutAnyContextTheAppRoleSeesNothingAndWithAnOwnerContextOnlyThatOwner(): void
    {
        foreach (['owners', 'animals', 'consents', 'encounters', 'clinical_records', 'organizations', 'practitioners'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), "{$table} must be empty without context");
        }

        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA1->id]);

        $this->assertSame([$this->ownerA1->id], DB::table('owners')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(2, DB::table('animals')->count());
        $this->assertSame([$this->orgA->id], DB::table('organizations')->pluck('id')->map(fn ($i) => (int) $i)->all());
        // nothing org-wide
        $this->assertSame(0, DB::table('invoices')->count());
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    #[Test]
    public function anOwnerContextCannotWriteForAnotherOwnerOrOrganization(): void
    {
        $foreign = $this->asOwner(fn () => Consent::forceCreate(['organization_id' => $this->orgA->id, 'owner_id' => $this->ownerA2->id, 'purpose' => 'vaccinations', 'status' => 'active', 'granted_at' => now()]));
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA1->id]);

        // UPDATE of someone else's row touches zero rows.
        $this->assertSame(0, DB::table('consents')->where('id', $foreign->id)->update(['status' => 'revoked']));

        // INSERT for another owner, or into another organization, is refused by WITH CHECK.
        foreach ([
            ['organization_id' => $this->orgA->id, 'owner_id' => $this->ownerA2->id],
            ['organization_id' => $this->orgB->id, 'owner_id' => $this->ownerA1->id],
        ] as $row) {
            try {
                DB::transaction(fn () => DB::table('consents')->insert($row + ['purpose' => 'vaccinations', 'status' => 'active', 'granted_at' => now(), 'created_at' => now(), 'updated_at' => now()]));
                $this->fail('insert must be refused');
            } catch (QueryException $e) {
                $this->assertStringContainsString('row-level security', $e->getMessage());
            }
        }

        // The owner cannot rewrite their own identity row (no UPDATE policy on owners).
        $this->assertSame(0, DB::table('owners')->where('id', $this->ownerA1->id)->update(['organization_id' => $this->orgB->id]));
    }

    // ---------------------------------------------------------------- consent through the portal

    #[Test]
    public function marketingConsentIsGivenWithTheShownNoticeVersionListedAndRevoked(): void
    {
        $headers = $this->bearer($this->ownerA1);

        $this->postJson('/api/portal/marketing-consents/recall', ['notice_version' => 'old-v0'], $headers)->assertUnprocessable();
        $this->postJson('/api/portal/marketing-consents/nonsense', ['notice_version' => 'x'], $headers)->assertNotFound();

        $this->postJson('/api/portal/marketing-consents/recall', ['notice_version' => 'recall-v1'], $headers)->assertCreated();
        $list = collect($this->getJson('/api/portal/marketing-consents', $headers)->assertOk()->json('data'))->keyBy('purpose');
        $this->assertTrue($list['recall']['granted']);
        $this->assertFalse($list['birthday_greeting']['granted']);

        $row = $this->asOwner(fn () => DB::table('marketing_consents')->first());
        $this->assertSame('owner_portal', $row->source);
        $this->assertSame($this->ownerA1->id, (int) $row->owner_id);
        $this->assertSame($this->orgA->id, (int) $row->organization_id);

        $this->postJson('/api/portal/marketing-consents/recall/revoke', [], $headers)->assertOk();
        $this->assertFalse(collect($this->getJson('/api/portal/marketing-consents', $headers)->json('data'))->keyBy('purpose')['recall']['granted']);
        $this->assertNotNull($this->asOwner(fn () => DB::table('marketing_consents')->first())->revoked_at, 'the row stays as proof');
        $this->assertSame(2, $this->asOwner(fn () => DB::table('audit_logs')->whereIn('event_type', ['marketing_consent.granted', 'marketing_consent.revoked'])->count()));
    }

    #[Test]
    public function aMarketingConsentOfAnotherOwnerIsInvisibleAndUntouchedByRevoke(): void
    {
        $this->postJson('/api/portal/marketing-consents/recall', ['notice_version' => 'recall-v1'], $this->bearer($this->ownerA2))->assertCreated();

        $mine = collect($this->getJson('/api/portal/marketing-consents', $this->bearer($this->ownerA1))->json('data'))->keyBy('purpose');
        $this->assertFalse($mine['recall']['granted']);

        $this->postJson('/api/portal/marketing-consents/recall/revoke', [], $this->bearer($this->ownerA1))->assertOk();
        $this->assertNull($this->asOwner(fn () => DB::table('marketing_consents')->where('owner_id', $this->ownerA2->id)->first())->revoked_at);
    }

    private function listPublished(Organization $org): void
    {
        $this->asOwner(fn () => DB::table('directory_listings')->insert([
            'organization_id' => $org->id, 'slug' => 'dir-'.$org->id, 'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    #[Test]
    public function anOwnerSharesOneOfTheirAnimalsWithAnotherPracticeAndRevokesIt(): void
    {
        $this->listPublished($this->orgB);
        $headers = $this->bearer($this->ownerA1);
        $payload = ['recipient_organization_id' => $this->orgB->id, 'categories' => ['vaccinations', 'clinical_record'], 'purpose' => 'second_opinion', 'days' => 30];

        $created = $this->postJson('/api/portal/animals/'.$this->animal['a1'].'/shares', $payload, $headers)->assertCreated();
        $this->assertCount(2, $created->json('data'));

        $rows = $this->asOwner(fn () => DB::table('consents')->orderBy('id')->get());
        $this->assertCount(2, $rows);
        foreach ($rows as $row) {
            $this->assertSame($this->orgA->id, (int) $row->organization_id);
            $this->assertSame($this->animal['a1'], (int) $row->animal_id);
            $this->assertNotNull($row->expires_at, 'a share always expires');
            $this->assertSame('cross_clinic_share', json_decode($row->metadata, true)['kind']);
        }

        $listed = collect($this->getJson('/api/portal/consents', $headers)->assertOk()->json('data'));
        $this->assertSame(['share', 'share'], $listed->pluck('kind')->all());
        $this->assertSame([$this->orgB->id, $this->orgB->id], $listed->pluck('recipient_organization_id')->all());

        $this->postJson('/api/portal/consents/'.$listed[0]['id'].'/revoke', [], $headers)->assertOk();
        $this->assertSame(1, $this->asOwner(fn () => DB::table('consents')->where('status', 'revoked')->count()));
        $this->assertGreaterThanOrEqual(3, $this->asOwner(fn () => DB::table('audit_logs')->whereIn('event_type', ['consent_grant.granted', 'consent_grant.revoked'])->count()));
    }

    #[Test]
    public function sharingIsRefusedForForeignAnimalsUnlistedOrOwnPracticeAndLongExpiries(): void
    {
        $this->listPublished($this->orgB);
        $headers = $this->bearer($this->ownerA1);
        $ok = ['recipient_organization_id' => $this->orgB->id, 'categories' => ['vaccinations'], 'purpose' => 'referral'];

        // someone else's animal: a plain 404, never a consent for it
        $this->postJson('/api/portal/animals/'.$this->animal['a2'].'/shares', $ok, $headers)->assertNotFound();
        // a practice that is not in the public directory
        $this->postJson('/api/portal/animals/'.$this->animal['a1'].'/shares', ['recipient_organization_id' => $this->orgA->id] + $ok, $headers)->assertUnprocessable();
        $hidden = $this->asOwner(fn () => $this->makeOrg('Skrivena'));
        $this->postJson('/api/portal/animals/'.$this->animal['a1'].'/shares', ['recipient_organization_id' => $hidden->id] + $ok, $headers)->assertUnprocessable();
        // bad categories / expiry beyond the maximum
        $this->postJson('/api/portal/animals/'.$this->animal['a1'].'/shares', ['categories' => ['billing']] + $ok, $headers)->assertUnprocessable();
        $this->postJson('/api/portal/animals/'.$this->animal['a1'].'/shares', ['days' => 400] + $ok, $headers)->assertUnprocessable();

        $this->assertSame(0, $this->asOwner(fn () => DB::table('consents')->count()));
    }

    #[Test]
    public function anOwnerCannotRevokeAnotherOwnersConsent(): void
    {
        $foreign = $this->asOwner(fn () => Consent::forceCreate(['organization_id' => $this->orgA->id, 'owner_id' => $this->ownerA2->id, 'purpose' => 'vaccinations', 'status' => 'active', 'granted_at' => now()]));

        $this->postJson('/api/portal/consents/'.$foreign->id.'/revoke', [], $this->bearer($this->ownerA1))->assertNotFound();

        $this->assertSame('active', $this->asOwner(fn () => DB::table('consents')->where('id', $foreign->id)->value('status')));
    }

    #[Test]
    public function theLegacyGenericConsentGrantEndpointIsGone(): void
    {
        $this->postJson('/api/portal/consents', ['purpose' => 'marketing'], $this->bearer($this->ownerA1))->assertStatus(405);
    }

    // ---------------------------------------------------------------- my appointments

    #[Test]
    public function myAppointmentsAreBoundToTheTokensOwnPracticeAndOwner(): void
    {
        $now = now()->addDays(3);
        $this->asOwner(function () use ($now) {
            $this->makeAppointment($this->orgA, $this->ownerA1, Owner::find($this->ownerA1->id)->animals()->first(), 'confirmed', $now);
            $this->makeAppointment($this->orgA, $this->ownerA2, Owner::find($this->ownerA2->id)->animals()->first(), 'confirmed', $now->copy()->addHour());
        });
        $headers = $this->bearer($this->ownerA1);

        $mine = $this->getJson('/api/public/'.$this->orgA->slug.'/booking/my-appointments', $headers)->assertOk();
        $this->assertCount(1, $mine->json('data'));
        // The token is bound to practice A: practice B's address is a 404.
        $this->getJson('/api/public/'.$this->orgB->slug.'/booking/my-appointments', $headers)->assertNotFound();
        $this->getJson('/api/public/'.$this->orgA->slug.'/booking/my-appointments')->assertUnauthorized();
    }

    #[Test]
    public function portalAppointmentsListCancelAndIcsAreOwnerScoped(): void
    {
        $when = now()->addDays(3);
        [$mine, $foreign, $soon] = $this->asOwner(function () use ($when) {
            return [
                $this->makeAppointment($this->orgA, $this->ownerA1, Owner::find($this->ownerA1->id)->animals()->first(), 'confirmed', $when)->id,
                $this->makeAppointment($this->orgA, $this->ownerA2, Owner::find($this->ownerA2->id)->animals()->first(), 'confirmed', $when->copy()->addHour())->id,
                $this->makeAppointment($this->orgA, $this->ownerA1, Owner::find($this->ownerA1->id)->animals()->first(), 'confirmed', now()->addMinutes(30))->id,
            ];
        });
        $h = $this->bearer($this->ownerA1);

        $this->assertCount(2, $this->getJson('/api/portal/appointments', $h)->assertOk()->json('data'));
        $this->getJson('/api/portal/appointments/'.$mine.'/ics', $h)->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertSee('BEGIN:VEVENT', false);
        $this->getJson('/api/portal/appointments/'.$foreign.'/ics', $h)->assertNotFound();
        $this->postJson('/api/portal/appointments/'.$foreign.'/cancel', [], $h)->assertNotFound();
        $this->postJson('/api/portal/appointments/'.$soon.'/cancel', [], $h)->assertStatus(422);

        $this->postJson('/api/portal/appointments/'.$mine.'/cancel', ['reason' => 'ne mogu doći'], $h)->assertOk();
        $this->assertSame('cancelled', $this->asOwner(fn () => DB::table('appointments')->where('id', $mine)->value('status')));
        $this->assertSame('confirmed', $this->asOwner(fn () => DB::table('appointments')->where('id', $foreign)->value('status')));
        $this->postJson('/api/portal/appointments/'.$mine.'/cancel', [], $h)->assertStatus(422);
    }

    #[Test]
    public function portalExportContainsOnlyTheOwnersOwnData(): void
    {
        $h = $this->bearer($this->ownerA1);
        $json = $this->getJson('/api/portal/export', $h)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $names = collect($json->json('data.animals'))->pluck('name')->all();

        $this->assertEqualsCanonicalizing(['Reks', 'Maca'], $names);
        $this->assertSame($this->ownerA1->id, $json->json('data.owner.id'));
        $this->getJson('/api/portal/export')->assertUnauthorized();
    }

    #[Test]
    public function ownerSeesAllergiesAndWeightsOfOwnAnimalsOnly(): void
    {
        $this->asOwner(function () {
            foreach (['a1' => 'Piletina', 'a2' => 'Tudja alergija'] as $key => $allergen) {
                DB::table('animal_allergies')->insert(['organization_id' => $this->orgA->id, 'animal_id' => $this->animal[$key], 'allergen' => $allergen, 'severity' => 'severe', 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('animal_weights')->insert(['organization_id' => $this->orgA->id, 'animal_id' => $this->animal['a1'], 'weight_kg' => 12.5, 'measured_at' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        });
        $h = $this->bearer($this->ownerA1);

        $json = $this->getJson('/api/portal/animals/'.$this->animal['a1'], $h)->assertOk();
        $this->assertSame(['Piletina'], collect($json->json('data.allergies'))->pluck('allergen')->all());
        $this->assertCount(1, $json->json('data.weights'));
        $this->getJson('/api/portal/animals/'.$this->animal['a2'], $h)->assertNotFound();
    }

    #[Test]
    public function anonymizingAnOwnerRevokesTheirTokens(): void
    {
        $this->bearer($this->ownerA1);
        $this->assertSame(1, $this->asOwner(fn () => DB::table('personal_access_tokens')->where('tokenable_id', $this->ownerA1->id)->count()));

        $this->asOwner(function () {
            app(OwnerAnonymizer::class)->anonymizeByEmail('a1@example.test');
        });

        $this->assertSame(0, $this->asOwner(fn () => DB::table('personal_access_tokens')->where('tokenable_id', $this->ownerA1->id)->count()));
    }
}
