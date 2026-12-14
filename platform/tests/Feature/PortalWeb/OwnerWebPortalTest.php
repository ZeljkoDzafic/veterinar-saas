<?php

namespace Tests\Feature\PortalWeb;

use App\Domain\Notifications\Marketing\MarketingConsentService;
use App\Jobs\DeliverPortalOtp;
use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Organization;
use App\Models\Owner;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\DeterministicThrottle;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * Spec 007: owner web portal (/moj-portal). Every request runs as the unprivileged application role
 * under owner-scoped RLS, exactly like the API; the proofs that matter are the login protections and
 * that owner A (same practice and other practice) never sees anything of owner B.
 */
class OwnerWebPortalTest extends TestCase
{
    use DeterministicThrottle;
    use PortFixtures;
    use UsesRlsRole;

    private const PHONE_A = '+38761111111';

    private const PHONE_A2 = '+38761222222';

    private const PHONE_B = '+38761333333';

    private Organization $org;

    private Organization $orgB;

    private Owner $ownerA;

    private Owner $ownerA2;

    private Owner $ownerB;

    private Animal $petA;

    private Animal $petA2;

    private Animal $petB;

    /** @var array<string, int> */
    private array $farm = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateThrottleAndClock();

        $this->org = $this->makeOrg('Ambulanta Alfa');
        $this->orgB = $this->makeOrg('Ambulanta Beta');
        $this->ownerA = $this->makeOwner($this->org, 'a@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($this->org, 'a2@example.test', 'Ante');
        $this->ownerB = $this->makeOwner($this->orgB, 'b@example.test', 'Bosa');
        $this->ownerA->update(['phone' => self::PHONE_A]);
        $this->ownerA2->update(['phone' => self::PHONE_A2]);
        $this->ownerB->update(['phone' => self::PHONE_B]);
        $this->petA = $this->makeAnimal($this->org, $this->ownerA, 'Reks');
        $this->petA2 = $this->makeAnimal($this->org, $this->ownerA2, 'Tudjaksa');
        $this->petB = $this->makeAnimal($this->orgB, $this->ownerB, 'Bobi');
        $this->makeSpecies();

        foreach (['a' => [$this->org, $this->ownerA], 'a2' => [$this->org, $this->ownerA2], 'b' => [$this->orgB, $this->ownerB]] as $k => [$org, $owner]) {
            $this->farm[$k] = (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert('farms', [
                'organization_id' => $org->id, 'owner_id' => $owner->id, 'name' => 'Farma '.$k, 'is_active' => true, 'deleted_at' => null,
            ]));
        }

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /** Real login flow: phone, SMS code (captured from the queued job), code. */
    private function login(string $phone): void
    {
        $this->clearPortalThrottle($phone);
        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => $phone])->assertRedirect('/moj-portal/prijava/kod');
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $job) use (&$code) {
            $code = $job->code;

            return true;
        });
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect();
    }

    /** @param array<string, mixed> $row */
    private function insert(string $table, array $row): int
    {
        return (int) $this->asOwnerWithoutFks(fn () => TenantRowFactory::insert($table, $row + ['deleted_at' => null]));
    }

    private function audit(string $event): int
    {
        return (int) $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', $event)->count());
    }

    // ------------------------------------------------------------------ login

    #[Test]
    public function passwordRegistrationRequiresCodeAndOnlyUnlocksTheMatchingOwner(): void
    {
        Queue::fake();
        $credentials = ['email' => 'A@example.test', 'password' => 'long-test-password'];
        $registration = $credentials + ['password_confirmation' => $credentials['password'], 'accept_legal' => '1'];
        $this->post('/moj-portal/registracija', $registration)->assertRedirect('/moj-portal/prijava');
        $this->post('/moj-portal/registracija/kod', ['email' => $credentials['email']])->assertRedirect('/moj-portal/prijava/kod');
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $job) use (&$code) {
            $code = $job->code;

            return $job->ownerIds === [$this->ownerA->id];
        });
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect('/moj-portal/registracija');
        $this->get('/moj-portal/registracija')->assertOk()->assertSee('password_confirmation')->assertSee('name="accept_legal"', false)->assertSee('/politika-privatnosti', false);
        $this->post('/moj-portal/registracija', ['email' => 'b@example.test'] + $registration)->assertSessionHasErrors('email');
        $this->post('/moj-portal/registracija', array_diff_key($registration, ['accept_legal' => 1]))->assertSessionHasErrors('accept_legal');
        $this->assertSame(0, $this->audit('portal.legal_accepted'));
        $this->post('/moj-portal/registracija', $registration)->assertRedirect('/moj-portal');
        $this->assertSame(1, $this->audit('portal.web_password_set'));
        $this->assertSame(1, $this->audit('portal.legal_accepted'));
        $this->post('/moj-portal/odjava')->assertRedirect();

        $this->asOwner(fn () => DB::table('owners')->where('organization_id', $this->orgB->id)
            ->where('id', $this->ownerB->id)->update(['email' => 'a@example.test']));
        $this->post('/moj-portal/prijava/email', ['password' => 'wrong'] + $credentials)->assertSessionHasErrors('email');
        $this->post('/moj-portal/prijava/email', $credentials)->assertRedirect('/moj-portal');
        $this->get('/moj-portal/ljubimci')->assertOk()->assertSee('Reks')->assertDontSee('Bobi');
        $this->get('/moj-portal/ljubimci/'.$this->petB->id)->assertNotFound();
        $this->post('/moj-portal/registracija', $registration)->assertForbidden();
    }

    #[Test]
    public function unknownRegistrationEmailGetsTheSameRedirectWithoutDelivery(): void
    {
        Queue::fake();
        $this->post('/moj-portal/registracija/kod', ['email' => 'unknown@example.test'])->assertRedirect('/moj-portal/prijava/kod');
        Queue::assertNotPushed(DeliverPortalOtp::class);
        $this->post('/moj-portal/prijava/kod', ['code' => '123456'])->assertSessionHasErrors('code');
    }

    #[Test]
    public function loginPageIsPublicAndProtectedPagesRedirectGuests(): void
    {
        $this->get('/moj-portal/prijava')->assertOk()->assertSee('type="tel"', false);
        foreach (['/moj-portal', '/moj-portal/ljubimci', '/moj-portal/gazdinstva', '/moj-portal/termini', '/moj-portal/dokumenti', '/moj-portal/podaci/izvoz'] as $url) {
            $this->get($url)->assertRedirect('/moj-portal/prijava');
        }
        $this->post('/moj-portal/termini', [])->assertRedirect('/moj-portal/prijava');
    }

    #[Test]
    public function knownAndUnknownPhonesGetTheSameAnswerAndOnlyKnownOnesGetACode(): void
    {
        Queue::fake();
        $known = $this->post('/moj-portal/prijava', ['phone' => self::PHONE_A]);
        $unknown = $this->post('/moj-portal/prijava', ['phone' => '+38761999999']);

        $known->assertRedirect('/moj-portal/prijava/kod');
        $unknown->assertRedirect('/moj-portal/prijava/kod');
        $this->assertSame(session('status'), __('portal_web.login.sent'));
        Queue::assertPushed(DeliverPortalOtp::class, 1);
    }

    #[Test]
    public function aWrongCodeIsRefusedAuditedWithoutThePhoneAndTheCorrectOneLogsIn(): void
    {
        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => self::PHONE_A]);
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $j) use (&$code) {
            $code = $j->code;

            return true;
        });

        $wrong = $code === '000000' ? '111111' : '000000';
        $this->post('/moj-portal/prijava/kod', ['code' => $wrong])->assertSessionHasErrors('code');
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
        $this->assertSame(1, $this->audit('portal.web_otp_failed'));
        $meta = (string) $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'portal.web_otp_failed')->value('metadata'));
        $this->assertStringNotContainsString(substr(self::PHONE_A, -6), $meta);

        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect('/moj-portal');
        $this->get('/moj-portal')->assertOk()->assertSee('Ana');
        $this->assertSame(1, $this->audit('portal.web_login'));
        // single use
        $this->post('/moj-portal/odjava')->assertRedirect('/moj-portal/prijava');
        $this->assertSame(1, $this->audit('portal.web_logout'));
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect('/moj-portal/prijava');
    }

    #[Test]
    public function sendingIsCappedPerPhoneAndPerDay(): void
    {
        Queue::fake();
        foreach (range(1, 3) as $i) {
            $this->post('/moj-portal/prijava', ['phone' => self::PHONE_A])->assertRedirect('/moj-portal/prijava/kod');
        }
        $this->post('/moj-portal/prijava', ['phone' => self::PHONE_A])->assertSessionHasErrors('phone');
        Queue::assertPushed(DeliverPortalOtp::class, 3);
    }

    #[Test]
    public function codeAttemptsAreCappedEvenForTheCorrectCodeAfterwards(): void
    {
        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => self::PHONE_A]);
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $j) use (&$code) {
            $code = $j->code;

            return true;
        });
        $wrong = $code === '000000' ? '111111' : '000000';
        foreach (range(1, 5) as $i) {
            $this->post('/moj-portal/prijava/kod', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertSessionHasErrors('code');
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
    }

    #[Test]
    public function aPhoneInSeveralPracticesChoosesOneAndCannotPickAnother(): void
    {
        $second = $this->asOwner(fn () => Owner::forceCreate([
            'organization_id' => $this->orgB->id, 'first_name' => 'Ana', 'last_name' => 'Druga', 'phone' => self::PHONE_A, 'is_active' => true,
        ]));
        $this->asOwner(fn () => $this->makeAnimal($this->orgB, $second, 'Druga Mica'));

        $this->login(self::PHONE_A);
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
        $this->get('/moj-portal/ambulanta')->assertOk()->assertSee('Ambulanta Alfa')->assertSee('Ambulanta Beta')->assertDontSee('Ambulanta Gama');

        // an owner row of somebody else is refused
        $this->post('/moj-portal/ambulanta', ['owner' => $this->ownerB->id])->assertSessionHasErrors('owner');
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');

        $this->post('/moj-portal/ambulanta', ['owner' => $this->ownerA->id])->assertRedirect('/moj-portal');
        $this->get('/moj-portal/ljubimci')->assertOk()->assertSee('Reks')->assertDontSee('Druga Mica');

        $this->post('/moj-portal/ambulanta', ['owner' => $second->id])->assertRedirect('/moj-portal');
        $this->get('/moj-portal/ljubimci')->assertOk()->assertSee('Druga Mica')->assertDontSee('Reks');
    }

    #[Test]
    public function aDeactivatedOwnerLosesTheSessionAtOnce(): void
    {
        $this->login(self::PHONE_A);
        $this->get('/moj-portal')->assertOk();
        $this->asOwner(fn () => Owner::query()->whereKey($this->ownerA->id)->update(['is_active' => false]));
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
    }

    #[Test]
    public function theSessionExpiresWhenIdleAndAfterTheAbsoluteLimit(): void
    {
        $this->login(self::PHONE_A);
        $this->get('/moj-portal')->assertOk();

        $this->travel(config('portal.web.idle_minutes') + 1)->minutes();
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
        $this->travelBack();

        $this->login(self::PHONE_A);
        // keep it active but cross the absolute cap
        for ($i = 0; $i < 4; $i++) {
            $this->travel((int) (config('portal.web.absolute_minutes') / 3))->minutes();
            $this->get('/moj-portal/vise');
        }
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
        $this->travelBack();
    }

    #[Test]
    public function aStaffSessionIsNotAnOwnerSession(): void
    {
        $user = $this->asOwner(fn () => $this->makeUser());
        $this->actingAs($user)->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
    }

    // ------------------------------------------------------------------ isolation

    #[Test]
    public function ownerANeverSeesOwnerBOrASecondOwnersDataInTheSamePractice(): void
    {
        $this->insert('vaccinations', ['organization_id' => $this->org->id, 'animal_id' => $this->petA->id, 'administered_at' => now()->subMonth(), 'next_due_at' => now()->addMonth(), 'certificate_number' => 'MOJ-CERT-1']);
        $this->insert('vaccinations', ['organization_id' => $this->org->id, 'animal_id' => $this->petA2->id, 'administered_at' => now()->subMonth(), 'next_due_at' => now()->addMonth(), 'certificate_number' => 'TUDJ-CERT-2']);
        $this->insert('vaccinations', ['organization_id' => $this->orgB->id, 'animal_id' => $this->petB->id, 'administered_at' => now()->subMonth(), 'next_due_at' => now()->addMonth(), 'certificate_number' => 'TUDJ-CERT-3']);
        $this->insert('herd_animals', ['organization_id' => $this->org->id, 'farm_id' => $this->farm['a2'], 'species_id' => $this->makeSpecies()->id, 'ear_tag' => 'TUDJA-MARKICA', 'sex' => 'female', 'status' => 'active']);

        $this->login(self::PHONE_A);
        $this->get('/moj-portal/ljubimci')->assertOk()->assertSee('Reks')->assertDontSee('Tudjaksa')->assertDontSee('Bobi');
        $this->get('/moj-portal/zdravlje')->assertOk()->assertSee('MOJ-CERT-1')->assertDontSee('TUDJ-CERT');
        $this->get('/moj-portal/gazdinstva')->assertOk()->assertSee('Farma a')->assertDontSee('Farma a2')->assertDontSee('Farma b');

        foreach ([$this->petA2->id, $this->petB->id] as $foreignPet) {
            $this->get('/moj-portal/ljubimci/'.$foreignPet)->assertNotFound();
            $this->post('/moj-portal/ljubimci/'.$foreignPet.'/qr', ['action' => 'enable'])->assertNotFound();
        }
        foreach ([$this->farm['a2'], $this->farm['b']] as $foreignFarm) {
            $this->get('/moj-portal/gazdinstva/'.$foreignFarm)->assertNotFound();
        }
        $this->get('/moj-portal/gazdinstva/'.$this->farm['a'])->assertOk()->assertDontSee('TUDJA-MARKICA');
        $this->get('/moj-portal/ljubimci/'.$this->petA->id)->assertOk()->assertSee('MOJ-CERT-1')->assertDontSee('TUDJ-CERT');
    }

    #[Test]
    public function samplesDocumentsAppointmentsAndNotificationsAreOwnerScopedAndUnreleasedSamplesStayHidden(): void
    {
        $sample = fn (Owner $o, string $code, bool $released, string $farm) => $this->insert('lab_samples', [
            'organization_id' => $o->organization_id, 'owner_id' => $o->id, 'farm_id' => $this->farm[$farm], 'sample_code' => $code, 'sample_type' => 'krv',
            'collected_at' => now()->subDay(), 'collected_by_name' => 'Dr. Vet', 'tests_requested' => json_encode(['Brucella']), 'status' => 'completed',
            'external_lab_name' => 'Vanjski lab', 'released_to_owner' => $released, 'veterinarian_note' => 'Sve uredno.',
            'results' => json_encode([['name' => 'Hemoglobin', 'value' => '9.1', 'unit' => 'g/dl', 'ref_low' => '11', 'ref_high' => '16', 'flag' => 'L']]),
        ]);
        $mine = $sample($this->ownerA, 'MOJ-U-1', true, 'a');
        $hidden = $sample($this->ownerA, 'SKRIVEN-U-2', false, 'a');
        $foreign = $sample($this->ownerA2, 'TUDJ-U-3', true, 'a2');
        $other = $sample($this->ownerB, 'TUDJ-U-4', true, 'b');

        $doc = fn (Owner $o, string $vis, string $name) => $this->insert('documents', [
            'organization_id' => $o->organization_id, 'owner_id' => $o->id, 'type' => 'report', 'filename' => $name, 'original_filename' => $name,
            'mime_type' => 'application/pdf', 'file_size' => 3, 'storage_disk' => 'local', 'storage_path' => 'docs/'.$name, 'checksum' => 'x', 'visibility' => $vis, 'status' => 'ready',
        ]);
        $myDoc = $doc($this->ownerA, 'owner', 'moj-dokument.pdf');
        $doc($this->ownerA, 'private', 'interni-dokument.pdf');
        $foreignDoc = $doc($this->ownerA2, 'owner', 'tudji-dokument.pdf');
        Storage::fake('local');
        Storage::disk('local')->put('docs/moj-dokument.pdf', 'pdf');

        $mineAppt = $this->asOwner(fn () => $this->makeAppointment($this->org, $this->ownerA, $this->petA, 'confirmed', now()->addDays(5)));
        $foreignAppt = $this->asOwner(fn () => $this->makeAppointment($this->org, $this->ownerA2, $this->petA2, 'confirmed', now()->addDays(5)));

        $this->login(self::PHONE_A);

        $this->get('/moj-portal/uzorci')->assertOk()->assertSee('MOJ-U-1')->assertDontSee('SKRIVEN-U-2')->assertDontSee('TUDJ-U');
        foreach ([$hidden, $foreign, $other] as $id) {
            $this->get('/moj-portal/uzorci/'.$id)->assertNotFound();
        }
        $this->get('/moj-portal/uzorci/'.$mine)->assertOk()->assertSee('Hemoglobin')->assertSee('11')->assertSee('16')->assertSee('g/dl')->assertSee('Sve uredno.');

        $this->get('/moj-portal/dokumenti')->assertOk()->assertSee('moj-dokument.pdf')->assertDontSee('interni-dokument.pdf')->assertDontSee('tudji-dokument.pdf');
        $this->get('/moj-portal/dokumenti/'.$myDoc.'/preuzmi')->assertOk()->assertHeader('Cache-Control');
        $this->assertSame(1, $this->audit('portal.document_downloaded'));
        $this->get('/moj-portal/dokumenti/'.$foreignDoc.'/preuzmi')->assertNotFound();

        $this->get('/moj-portal/termini')->assertOk();
        $this->post('/moj-portal/termini/'.$foreignAppt->id.'/otkazi')->assertNotFound();
        $this->assertSame('confirmed', $this->asOwner(fn () => Appointment::withoutGlobalScopes()->find($foreignAppt->id)->status));
        $this->post('/moj-portal/termini/'.$mineAppt->id.'/otkazi')->assertRedirect('/moj-portal/termini');
        $this->assertSame('cancelled', $this->asOwner(fn () => Appointment::withoutGlobalScopes()->find($mineAppt->id)->status));
        $this->assertSame(1, $this->audit('portal.appointment_cancelled'));
        $this->get('/moj-portal/termini/'.$foreignAppt->id.'/kalendar')->assertNotFound();
        $this->assertSame(1, $this->audit('portal.sample_read'));
    }

    // ------------------------------------------------------------------ key screens

    #[Test]
    public function homeShowsPetsAsIdCardsAndFarmersGetFarmsAndAnAlertForActiveWithdrawals(): void
    {
        $base = ['organization_id' => $this->org->id, 'confirmed_by' => 1, 'confirmed_at' => now(), 'rule_version' => 'v1', 'rule_version_verified' => true, 'farm_id' => $this->farm['a']];
        $this->insert('withdrawal_confirmations', $base + ['product_key' => 'x', 'product_name' => 'Lijek aktivan', 'administered_at' => now()->subDay(), 'meat_until' => now()->addDays(10), 'milk_until' => now()->addDays(3), 'eggs_until' => null]);
        $this->insert('withdrawal_confirmations', $base + ['product_key' => 'y', 'product_name' => 'Lijek istekao', 'administered_at' => now()->subDays(40), 'meat_until' => now()->subDays(20), 'milk_until' => null, 'eggs_until' => null]);
        $this->insert('withdrawal_confirmations', ['farm_id' => $this->farm['a2']] + $base + ['product_key' => 'z', 'product_name' => 'Tudji lijek', 'administered_at' => now(), 'meat_until' => now()->addDays(9), 'milk_until' => null, 'eggs_until' => null]);

        $this->login(self::PHONE_A);
        $home = $this->get('/moj-portal')->assertOk();
        $home->assertSee('mv-id', false)->assertSee('Reks')->assertSee('Farma a')->assertSee('Aktivnih karenci: 1');
        $home->assertSee(__('portal_web.withdrawal_note'));

        $page = $this->get('/moj-portal/karence')->assertOk();
        $page->assertSee('Lijek aktivan')->assertDontSee('Lijek istekao')->assertDontSee('Tudji lijek');
        $page->assertSee('ne pravni savjet');
        $this->get('/moj-portal/karence?all=1')->assertOk()->assertSee('Lijek istekao');
        $this->assertSame(3, $this->audit('portal.withdrawals_read'), 'home, list and full list are each audited');
    }

    #[Test]
    public function navigationIsPersonalisedByWhatTheOwnerHas(): void
    {
        $this->login(self::PHONE_A);
        $this->get('/moj-portal')->assertOk()->assertSee('/moj-portal/ljubimci', false)->assertSee('/moj-portal/gazdinstva', false);
        $this->post('/moj-portal/odjava');

        // owner B has a pet and a farm; make a pure farmer by retiring the pet
        $this->asOwner(fn () => Animal::withoutGlobalScopes()->whereKey($this->petB->id)->update(['status' => 'deceased']));
        $this->login(self::PHONE_B);
        $this->get('/moj-portal')->assertOk()->assertDontSee('/moj-portal/ljubimci', false)->assertSee('/moj-portal/gazdinstva', false);
    }

    #[Test]
    public function exportDownloadsOnlyTheOwnersDataWithoutCachingAndIsAudited(): void
    {
        $this->login(self::PHONE_A);
        $res = $this->get('/moj-portal/podaci/izvoz')->assertOk();
        $this->assertStringContainsString('attachment', (string) $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $json = json_decode((string) $res->getContent(), true);
        $this->assertSame(['Reks'], collect($json['animals'])->pluck('name')->all());
        $this->assertStringNotContainsString('Tudjaksa', (string) $res->getContent());
        $this->assertSame(1, $this->audit('portal.export'));
        $this->get('/moj-portal/podaci')->assertOk()->assertSee(route('owner-request.form'), false);
    }

    #[Test]
    public function consentsCanBeSwitchedForMarketingByTheOwnerOnly(): void
    {
        $this->login(self::PHONE_A);
        $this->get('/moj-portal/saglasnosti')->assertOk();
        $purposes = collect(MarketingConsentService::NOTICE_VERSIONS)->keys();
        $purpose = $purposes->first();
        $this->post('/moj-portal/saglasnosti/marketing/'.$purpose, ['grant' => 1])->assertRedirect('/moj-portal/saglasnosti');
        $this->assertSame(1, $this->asOwner(fn () => DB::table('marketing_consents')->where('owner_id', $this->ownerA->id)->where('purpose', $purpose)->whereNull('revoked_at')->count()));
        $this->post('/moj-portal/saglasnosti/marketing/'.$purpose, ['grant' => 0])->assertRedirect('/moj-portal/saglasnosti');
        $this->assertSame(0, $this->asOwner(fn () => DB::table('marketing_consents')->where('owner_id', $this->ownerA->id)->where('purpose', $purpose)->whereNull('revoked_at')->count()));
        $this->post('/moj-portal/saglasnosti/marketing/nepostojeci', ['grant' => 1])->assertNotFound();
        $this->post('/moj-portal/saglasnosti/999999/povuci')->assertNotFound();
    }

    // ------------------------------------------------------------------ headers and sessions

    #[Test]
    public function portalPagesCarryStrictHeadersAndAreNeverCacheable(): void
    {
        $this->login(self::PHONE_A);
        foreach (['/moj-portal', '/moj-portal/prijava', '/moj-portal/zdravlje'] as $url) {
            $res = $this->get($url);
            $this->assertStringContainsString("default-src 'self'", (string) $res->headers->get('Content-Security-Policy'), $url);
            $this->assertStringContainsString("frame-ancestors 'none'", (string) $res->headers->get('Content-Security-Policy'), $url);
            $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'), $url);
            $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
            $this->assertSame('DENY', $res->headers->get('X-Frame-Options'));
            $this->assertStringContainsString('noindex', (string) $res->headers->get('X-Robots-Tag'));
        }
    }

    #[Test]
    public function portalMarkupHasNoInlineScriptOrStyleSoTheCspHolds(): void
    {
        $this->login(self::PHONE_A);
        foreach (['/moj-portal', '/moj-portal/ljubimci/'.$this->petA->id, '/moj-portal/termini/novi', '/moj-portal/vise', '/moj-portal/prijava'] as $url) {
            $html = (string) $this->get($url)->getContent();
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/\son(click|load|submit|error)=/i', $html, $url);
        }
    }

    #[Test]
    public function everyStateChangingPortalRouteIsCsrfProtectedAndRateLimitedWhereItSendsOrBooks(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'moj-portal'));
        $this->assertGreaterThan(20, $routes->count());
        foreach ($routes as $route) {
            $methods = array_diff($route->methods(), ['GET', 'HEAD']);
            if ($methods === [] || in_array($route->getName(), ['portal.manifest', 'portal.sw', 'portal.offline'], true)) {
                continue;
            }
            $stack = app('router')->gatherRouteMiddleware($route);
            $this->assertContains(ValidateCsrfToken::class, $stack, $route->uri().' must be CSRF protected');
            $this->assertContains(StartSession::class, $stack, $route->uri().' needs the session');
        }
        $limited = fn (string $name) => collect(app('router')->gatherRouteMiddleware(app('router')->getRoutes()->getByName($name)))->contains(fn ($m) => is_string($m) && str_contains($m, 'ThrottleRequests'));
        foreach (['portal.login.send', 'portal.login.verify', 'portal.appointments.store', 'portal.data.export', 'portal.documents.download'] as $name) {
            $this->assertTrue($limited($name), $name.' needs a throttle');
        }
    }

    #[Test]
    public function logoutEndsTheSessionAndSessionIdChangesOnLogin(): void
    {
        $this->get('/moj-portal/prijava');
        $before = session()->getId();
        $this->login(self::PHONE_A);
        $this->assertNotSame($before, session()->getId(), 'session id must be regenerated on login (fixation)');
        $this->get('/moj-portal')->assertOk();
        $this->post('/moj-portal/odjava')->assertRedirect('/moj-portal/prijava');
        $this->get('/moj-portal')->assertRedirect('/moj-portal/prijava');
    }

    #[Test]
    public function languageCanBeSwitchedAndSerbianLatinStaysTheDefault(): void
    {
        $this->get('/moj-portal/prijava')->assertOk()->assertSee('Broj telefona')->assertSee('lang="sr"', false);
        $this->get('/moj-portal/jezik/en')->assertRedirect();
        $this->get('/moj-portal/prijava')->assertOk()->assertSee('Phone number');
        $this->get('/moj-portal/jezik/sr-Cyrl')->assertRedirect();
        $this->get('/moj-portal/prijava')->assertOk()->assertSee('Број телефона');
        $this->get('/moj-portal/jezik/xx')->assertNotFound();
    }

    /** @return array<string, array{string}> */
    public static function screens(): array
    {
        $urls = ['/moj-portal', '/moj-portal/vise', '/moj-portal/ljubimci', '/moj-portal/zdravlje', '/moj-portal/gazdinstva', '/moj-portal/karence',
            '/moj-portal/uzorci', '/moj-portal/termini', '/moj-portal/termini/novi', '/moj-portal/dokumenti', '/moj-portal/podsjetnici', '/moj-portal/obavjestenja',
            '/moj-portal/saglasnosti', '/moj-portal/omiljeno', '/moj-portal/izgubljeni', '/moj-portal/podaci'];

        return array_combine($urls, array_map(fn (string $u) => [$u], $urls));
    }

    #[Test]
    #[DataProvider('screens')]
    public function everyScreenRendersForALoggedInOwnerWithNavigationAndPwaMeta(string $url): void
    {
        $this->login(self::PHONE_A);
        $this->get($url)->assertOk()
            ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">', false)
            ->assertSee('rel="manifest"', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('class="pw-tabs"', false)
            ->assertSee('<main id="main"', false);
    }
}
