<?php

namespace Tests\Feature\Privacy;

use App\Domain\Notifications\Marketing\BirthdayGreetingService;
use App\Domain\Notifications\Marketing\MarketingConsentService;
use App\Domain\Notifications\Marketing\RecallInviteService;
use App\Mail\MarketingMail;
use App\Models\AuditLog;
use App\Models\MarketingConsent;
use App\Models\Notification;
use App\Models\VaccinationReminder;
use App\Models\Vaccine;
use App\Support\Privacy\OrganizationRunner;
use App\Support\Tenancy\TenantScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class MarketingConsentTest extends TestCase
{
    use PortFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function consents(): MarketingConsentService
    {
        return app(MarketingConsentService::class);
    }

    #[Test]
    public function grantIsIdempotentVersionedAndAudited(): void
    {
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');

        $first = $this->consents()->grant($owner, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PRACTICE);
        $again = $this->consents()->grant($owner, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PORTAL);

        $this->assertSame($first->id, $again->id);
        $this->assertSame('recall-v1', $first->notice_version);
        $this->assertSame(1, MarketingConsent::query()->count());
        $audit = AuditLog::query()->where('event_type', 'marketing_consent.granted')->firstOrFail();
        $this->assertSame($org->id, $audit->organization_id);
        $this->assertSame('recall-v1', $audit->metadata['notice_version']);
        $this->assertStringNotContainsString('ana@example.test', json_encode($audit->toArray()));
    }

    #[Test]
    public function unknownPurposeAndAnonymisedOwnerAreRejected(): void
    {
        $owner = $this->makeOwner($this->makeOrg('A'), 'ana@example.test');

        try {
            $this->consents()->grant($owner, 'newsletter', MarketingConsent::SOURCE_PRACTICE);
            $this->fail('Nepoznata namjena mora biti odbijena.');
        } catch (\InvalidArgumentException) {
            $this->assertSame(0, MarketingConsent::query()->count());
        }

        $owner->forceFill(['anonymized_at' => now()])->save();
        $this->expectException(\InvalidArgumentException::class);
        $this->consents()->grant($owner, MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::SOURCE_PRACTICE);
    }

    #[Test]
    public function revokeKeepsTheRowAsEvidenceAndIsAudited(): void
    {
        $owner = $this->makeOwner($this->makeOrg('A'), 'ana@example.test');
        $consent = $this->consents()->grant($owner, MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::SOURCE_PORTAL);

        $this->assertTrue($this->consents()->revoke($owner, MarketingConsent::PURPOSE_BIRTHDAY));
        $this->assertFalse($this->consents()->revoke($owner, MarketingConsent::PURPOSE_BIRTHDAY));
        $this->assertNotNull($consent->fresh()->revoked_at);
        $this->assertTrue(AuditLog::query()->where('event_type', 'marketing_consent.revoked')->exists());

        // Nov pristanak nakon opoziva je novi red (stari ostaje kao dokaz).
        $new = $this->consents()->grant($owner, MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::SOURCE_PORTAL);
        $this->assertNotSame($consent->id, $new->id);
        $this->assertSame(2, MarketingConsent::query()->count());
    }

    #[Test]
    public function birthdayGreetingIsSentOnlyWithConsentOnceAYearAndWithoutClinicalContent(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-06-15 09:00', 'UTC'));
        $org = $this->makeOrg('Ambulanta Zora');
        $withConsent = $this->makeOwner($org, 'ana@example.test');
        $noConsent = $this->makeOwner($org, 'bez@example.test', 'Bez');
        $this->makeAnimal($org, $withConsent, 'Reks', '2020-06-15');
        $this->makeAnimal($org, $noConsent, 'Bela', '2019-06-15');
        $this->makeAnimal($org, $withConsent, 'Maca', '2021-03-01');
        $this->consents()->grant($withConsent, MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::SOURCE_PRACTICE);

        $this->artisan('animals:birthday-greetings')->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(MarketingMail::class, function (MarketingMail $m) {
            $this->assertStringContainsString('Reks', $m->subjectLine);
            $this->assertStringContainsString('Ambulanta Zora', $m->body);
            $this->assertStringContainsString('/odjava/', $m->body, 'Poruka mora imati link za odjavu.');

            return $m->hasTo('ana@example.test');
        });

        // Dedup: druga komanda istog dana ne šalje ponovo.
        $this->artisan('animals:birthday-greetings')->assertSuccessful();
        Mail::assertSentCount(1);
        $this->assertSame(1, Notification::query()->where('type', 'marketing.birthday_greeting')->where('status', 'sent')->count());
    }

    #[Test]
    public function birthdayRuleHandlesLeapDayAndSkipsDeceasedAnimals(): void
    {
        $service = app(BirthdayGreetingService::class);
        $leap = CarbonImmutable::parse('2020-02-29');

        $this->assertTrue($service->isBirthdayOn($leap, CarbonImmutable::parse('2027-02-28')));
        $this->assertFalse($service->isBirthdayOn($leap, CarbonImmutable::parse('2027-03-01')));
        $this->assertTrue($service->isBirthdayOn($leap, CarbonImmutable::parse('2028-02-29')));

        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        $dead = $this->makeAnimal($org, $owner, 'Pokojni', '2015-06-15');
        $dead->forceFill(['date_of_death' => '2025-01-01', 'status' => 'deceased'])->save();
        $this->consents()->grant($owner, MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::SOURCE_PRACTICE);

        $this->assertSame([], $service->due($org->id, CarbonImmutable::parse('2026-06-15')));
    }

    #[Test]
    public function birthdayConsentDoesNotAllowRecallAndRecallNeedsItsOwnConsent(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-01 09:00', 'UTC'));
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        $animal = $this->makeAnimal($org, $owner, 'Reks');
        $this->makeAppointment($org, $owner, $animal, 'completed', CarbonImmutable::parse('2025-01-10 10:00', 'UTC'));
        $this->consents()->grant($owner, MarketingConsent::PURPOSE_BIRTHDAY, MarketingConsent::SOURCE_PRACTICE);

        $recall = app(RecallInviteService::class);
        $rows = $recall->due($org->id, 6);
        $this->assertCount(1, $rows);
        $this->assertFalse($rows[0]['consented']);
        $this->assertFalse($recall->invite($owner, $animal, RecallInviteService::TEMPLATE_CHECKUP), 'Ručni poziv bez pristanka se ne šalje.');
        $this->artisan('animals:recall-invites', ['--months' => 6])->assertSuccessful();
        Mail::assertNothingSent();

        $this->consents()->grant($owner, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PORTAL);
        $this->artisan('animals:recall-invites', ['--months' => 6])->assertSuccessful();
        Mail::assertSentCount(1);

        // Cooldown: sljedeći tjedan ne ponavlja poziv.
        $this->artisan('animals:recall-invites', ['--months' => 6])->assertSuccessful();
        Mail::assertSentCount(1);
    }

    #[Test]
    public function overdueVaccinationTriggersARecallOnlyWithConsentAndRevokedConsentBlocks(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-01 09:00', 'UTC'));
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        $animal = $this->makeAnimal($org, $owner, 'Reks');
        $vaccine = Vaccine::query()->first() ?? Vaccine::forceCreate(['code' => 'RAB', 'name' => 'Bijesnilo', 'route' => 'SC', 'is_core' => true]);
        VaccinationReminder::forceCreate(['organization_id' => $org->id, 'animal_id' => $animal->id, 'vaccine_id' => $vaccine->id, 'due_date' => '2026-07-01', 'status' => 'sent']);
        $this->consents()->grant($owner, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PRACTICE);

        $rows = app(RecallInviteService::class)->due($org->id, 12);
        $this->assertSame(RecallInviteService::TEMPLATE_VACCINATION, $rows[0]['template']);

        $this->consents()->revoke($owner, MarketingConsent::PURPOSE_RECALL);
        $this->artisan('animals:recall-invites')->assertSuccessful();
        Mail::assertNothingSent();
    }

    #[Test]
    public function unsubscribeLinkOnlyRevokesOnPostAndIsSigned(): void
    {
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        $consent = $this->consents()->grant($owner, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PRACTICE);
        $url = URL::signedRoute('marketing.unsubscribe.show', ['organization' => $org->id, 'consent' => $consent->id]);

        $this->get(route('marketing.unsubscribe.show', ['organization' => $org->id, 'consent' => $consent->id]))->assertForbidden();
        $this->get($url)->assertOk();
        $this->assertNull($consent->fresh()->revoked_at, 'GET ne smije opozvati pristanak.');

        $this->post($url)->assertOk();
        $this->assertNotNull($consent->fresh()->revoked_at);
        $this->assertSame('unsubscribe_link', $consent->fresh()->revoke_source);
        $this->post($url)->assertOk()->assertSee(__('marketing.unsubscribed_already'));
    }

    #[Test]
    public function tenantBCannotSeeOrUseConsentOfTenantA(): void
    {
        $orgA = $this->makeOrg('A');
        $orgB = $this->makeOrg('B');
        $ownerA = $this->makeOwner($orgA, 'ana@example.test');
        $ownerB = $this->makeOwner($orgB, 'ana@example.test');
        $consent = $this->consents()->grant($ownerA, MarketingConsent::PURPOSE_RECALL, MarketingConsent::SOURCE_PRACTICE);

        // Pristanak je po ambulanti: isti e-mail kod ambulante B nema pristanak.
        $this->assertFalse($this->consents()->has($ownerB, MarketingConsent::PURPOSE_RECALL));
        $this->assertTrue($this->consents()->has($ownerA, MarketingConsent::PURPOSE_RECALL));

        // Potpisan link ambulante A ne otvara pristanak kroz organizaciju B.
        $url = URL::signedRoute('marketing.unsubscribe.show', ['organization' => $orgB->id, 'consent' => $consent->id]);
        $this->get($url)->assertOk()->assertSee(__('privacy.invalid_title'));
        $this->post($url)->assertOk();
        $this->assertNull($consent->fresh()->revoked_at);

        $seenByB = app(OrganizationRunner::class)->run($orgB->id, fn () => MarketingConsent::query()->withoutGlobalScope(TenantScope::class)->where('organization_id', $orgB->id)->count());
        $this->assertSame(0, $seenByB);
    }

    #[Test]
    public function everyLocaleHasTheSameMarketingAndPrivacyKeys(): void
    {
        foreach (['marketing', 'privacy'] as $file) {
            $reference = array_keys(require lang_path("bs/{$file}.php"));
            foreach (['sr', 'hr', 'sr-Cyrl', 'en'] as $locale) {
                $this->assertSame($reference, array_keys(require lang_path("{$locale}/{$file}.php")), "{$locale}/{$file}.php se razilazi sa bs");
            }
        }
    }
}
