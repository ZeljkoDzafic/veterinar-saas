<?php

namespace Tests\Feature\Privacy;

use App\Domain\Privacy\OwnerAccountRequestService;
use App\Mail\OwnerRequestLinkMail;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\MarketingConsent;
use App\Models\Owner;
use App\Models\OwnerAccountRequest;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class OwnerAccountRequestTest extends TestCase
{
    use PortFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        RateLimiter::clear('owner-request:'.OwnerAccountRequestService::emailHash('ana@example.test'));
    }

    /** @return array{0: string, 1: string} token and url of the mail sent */
    private function submitAndGetLink(string $email, string $kind): array
    {
        $this->post(route('owner-request.submit'), ['email' => $email, 'kind' => $kind])->assertOk();
        $url = null;
        Mail::assertQueued(OwnerRequestLinkMail::class, function (OwnerRequestLinkMail $m) use (&$url) {
            $url = $m->url;

            return true;
        });
        $this->assertNotNull($url);
        preg_match('#/vlasnik/zahtjev/([A-Za-z0-9]+)\?#', $url, $m);

        return [$m[1], $url];
    }

    /** Tijelo bez Livewire resursa koje test okruženje ubacuje samo u prvi odgovor procesa. */
    private function body(TestResponse $response): string
    {
        $html = (string) preg_replace('#<!-- Livewire Styles -->.*?</style>#s', '', (string) $response->getContent());

        $html = (string) preg_replace('#<!-- Livewire Scripts -->\s*<script.*?</script>#s', '', $html);
        // Auto-injected Livewire script (no marker comment) appears only after a Livewire test ran earlier in the process.
        $html = (string) preg_replace('#<script src="[^"]*livewire[^"]*"[^>]*></script>#', '', $html);

        return (string) preg_replace('/\s+/', ' ', $html);
    }

    #[Test]
    public function responseIsIdenticalForKnownAndUnknownAddresses(): void
    {
        $this->makeOwner($this->makeOrg('A'), 'ana@example.test');

        $known = $this->post(route('owner-request.submit'), ['email' => 'ana@example.test', 'kind' => 'delete']);
        $unknown = $this->post(route('owner-request.submit'), ['email' => 'nepoznat@example.test', 'kind' => 'delete']);

        $known->assertOk();
        $unknown->assertOk();
        $this->assertSame($this->body($known), $this->body($unknown));
        Mail::assertQueuedCount(1);
        $this->assertSame(1, OwnerAccountRequest::query()->count());
    }

    #[Test]
    public function getOnTheSignedLinkNeverExecutesAndPostIsOneTime(): void
    {
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        [$token, $url] = $this->submitAndGetLink('ana@example.test', 'delete');

        $this->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->assertSame('pending', OwnerAccountRequest::query()->firstOrFail()->status);
        $this->assertNull($owner->fresh()->anonymized_at);

        $this->post($url)->assertOk();
        $this->assertSame('scheduled', OwnerAccountRequest::query()->firstOrFail()->status);
        // Anonimizacija tek poslije grace perioda, ne pri POST-u.
        $this->assertNull($owner->fresh()->anonymized_at);

        // Drugi POST i GET na isti link: neutralna stranica, bez posljedice.
        $this->post($url)->assertOk()->assertSee(__('privacy.invalid_title'));
        $this->get($url)->assertOk()->assertSee(__('privacy.invalid_title'));
        $this->assertSame(1, OwnerAccountRequest::query()->count());
    }

    #[Test]
    public function tamperedOrUnsignedLinkIsRejected(): void
    {
        $this->makeOwner($this->makeOrg('A'), 'ana@example.test');
        [$token, $url] = $this->submitAndGetLink('ana@example.test', 'delete');

        $this->get(route('owner-request.show', ['token' => $token]))->assertForbidden();
        $this->post(route('owner-request.execute', ['token' => $token]))->assertForbidden();
        $this->post($url.'x')->assertForbidden();
        $this->assertSame('pending', OwnerAccountRequest::query()->firstOrFail()->status);
    }

    #[Test]
    public function deletionAnonymisesAfterGraceAndKeepsMinimalRecord(): void
    {
        $orgA = $this->makeOrg('A');
        $orgB = $this->makeOrg('B');
        $user = $this->makeUser('ana@example.test');
        $ownerA = $this->makeOwner($orgA, 'ana@example.test', 'Ana', $user->id);
        $ownerB = $this->makeOwner($orgB, 'Ana@Example.test');
        $other = $this->makeOwner($orgA, 'druga@example.test', 'Druga');
        $animal = $this->makeAnimal($orgA, $ownerA);
        DB::table('owner_locales')->insert(['owner_id' => $ownerA->id, 'locale' => 'bs', 'first_name' => 'Ana']);
        Consent::forceCreate(['organization_id' => $orgA->id, 'owner_id' => $ownerA->id, 'purpose' => 'clinical_record', 'status' => 'active', 'granted_at' => now()]);
        MarketingConsent::forceCreate(['organization_id' => $orgA->id, 'owner_id' => $ownerA->id, 'purpose' => 'recall', 'source' => 'in_practice', 'notice_version' => 'recall-v1', 'granted_at' => now()]);
        if (\Schema::hasTable('personal_access_tokens')) {
            $user->createToken('portal');
        }

        [, $url] = $this->submitAndGetLink('ana@example.test', 'delete');
        $this->post($url)->assertOk()->assertSee(now()->addDays(14)->format('d.m.Y.'));

        $this->artisan('owners:process-account-requests')->assertSuccessful();
        $this->assertNull($ownerA->fresh()->anonymized_at, 'Grace period nije istekao.');

        $this->travel(15)->days();
        $this->artisan('owners:process-account-requests')->assertSuccessful();

        foreach ([$ownerA, $ownerB] as $o) {
            $fresh = Owner::withTrashed()->withoutGlobalScope(TenantScope::class)->findOrFail($o->id);
            $this->assertNotNull($fresh->anonymized_at);
            $this->assertNull($fresh->email);
            $this->assertNull($fresh->phone);
            $this->assertNull($fresh->address);
            $this->assertNull($fresh->tax_id);
            $this->assertNull($fresh->notes);
            $this->assertNull($fresh->user_id);
            $this->assertFalse((bool) $fresh->is_active);
            $this->assertSame('Obrisan', $fresh->first_name);
        }

        // Minimalan zapis: red i životinja (klinički zapis) ostaju.
        $this->assertNotNull(Owner::withoutGlobalScope(TenantScope::class)->find($ownerA->id));
        $this->assertSame($ownerA->id, $animal->fresh()->owner_id);
        $this->assertSame(0, DB::table('owner_locales')->where('owner_id', $ownerA->id)->count());
        $this->assertSame('revoked', Consent::withoutGlobalScope(TenantScope::class)->where('owner_id', $ownerA->id)->value('status'));
        $this->assertNotNull(MarketingConsent::withoutGlobalScope(TenantScope::class)->where('owner_id', $ownerA->id)->value('revoked_at'));

        // Nalog portala: bez e-adrese i tokena.
        if (\Schema::hasTable('personal_access_tokens')) {
            $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count());
        }
        $this->assertSame('deleted-'.$user->id.'@deleted.invalid', $user->fresh()->email);

        // Tuđi vlasnik nije dirnut.
        $this->assertSame('druga@example.test', $other->fresh()->email);

        // Zahtjev nema adresu poslije izvršenja; audit bez ličnih podataka.
        $req = OwnerAccountRequest::query()->firstOrFail();
        $this->assertSame('executed', $req->status);
        $this->assertNull($req->email_encrypted);
        $this->assertNull($req->token_hash);
        $audit = AuditLog::query()->where('event_type', 'owner.anonymized')->get();
        $this->assertCount(2, $audit);
        $this->assertStringNotContainsString('example.test', (string) json_encode($audit->toArray()));
    }

    #[Test]
    public function cancelWithinGraceKeepsTheAccount(): void
    {
        $owner = $this->makeOwner($this->makeOrg('A'), 'ana@example.test');
        [$token, $url] = $this->submitAndGetLink('ana@example.test', 'delete');
        $response = $this->post($url)->assertOk();

        $cancelUrl = app(OwnerAccountRequestService::class)->cancelUrl($token, now()->addDays(14));
        $this->post($cancelUrl)->assertOk()->assertSee(__('privacy.cancelled_title'));

        $this->travel(30)->days();
        $this->artisan('owners:process-account-requests')->assertSuccessful();
        $this->assertSame('ana@example.test', $owner->fresh()->email);
        $this->assertSame('cancelled', OwnerAccountRequest::query()->firstOrFail()->status);
        $this->assertNull(OwnerAccountRequest::query()->firstOrFail()->email_encrypted);
    }

    #[Test]
    public function upcomingAppointmentBlocksAnonymisationUntilItPasses(): void
    {
        $org = $this->makeOrg('A');
        $owner = $this->makeOwner($org, 'ana@example.test');
        $animal = $this->makeAnimal($org, $owner);
        $appointment = $this->makeAppointment($org, $owner, $animal, 'confirmed', now()->addDays(20));

        [, $url] = $this->submitAndGetLink('ana@example.test', 'delete');
        $this->post($url)->assertOk();

        $this->travel(15)->days();
        $this->artisan('owners:process-account-requests')->assertSuccessful();
        $this->assertSame('blocked', OwnerAccountRequest::query()->firstOrFail()->status);
        $this->assertNull($owner->fresh()->anonymized_at);
        $this->assertSame('confirmed', $appointment->fresh()->status, 'Termin se nikad ne otkazuje tiho.');

        $this->travel(10)->days();
        $this->artisan('owners:process-account-requests')->assertSuccessful();
        $this->assertNotNull($owner->fresh()->anonymized_at);
        $this->assertSame('executed', OwnerAccountRequest::query()->firstOrFail()->status);
    }

    #[Test]
    public function exportDownloadsJsonWithOwnersAnimalsAcrossPracticesAndIsOneTime(): void
    {
        $orgA = $this->makeOrg('A');
        $orgB = $this->makeOrg('B');
        $ownerA = $this->makeOwner($orgA, 'ana@example.test');
        $ownerB = $this->makeOwner($orgB, 'ana@example.test');
        $this->makeOwner($orgA, 'druga@example.test', 'Druga');
        $this->makeAnimal($orgA, $ownerA, 'Reks');
        $this->makeAnimal($orgB, $ownerB, 'Maca');

        [, $url] = $this->submitAndGetLink('ana@example.test', 'export');
        $response = $this->post($url);

        $response->assertOk()->assertHeader('Content-Disposition');
        $this->assertStringContainsString('application/json', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $data = json_decode($response->streamedContent(), true);
        $this->assertCount(2, $data['practices']);
        $names = collect($data['practices'])->flatMap(fn ($p) => collect($p['animals'])->pluck('name'))->sort()->values()->all();
        $this->assertSame(['Maca', 'Reks'], $names);
        $this->assertStringNotContainsString('druga@example.test', json_encode($data));

        // Jednokratno.
        $this->post($url)->assertOk()->assertSee(__('privacy.invalid_title'));
        $this->assertSame('executed', OwnerAccountRequest::query()->firstOrFail()->status);
        $this->assertNull(OwnerAccountRequest::query()->firstOrFail()->email_encrypted);
        $this->assertNotNull(AuditLog::query()->where('event_type', 'owner.exported')->first());
    }

    #[Test]
    public function tenantBDataIsNotTouchedByAnotherAddressRequest(): void
    {
        $orgA = $this->makeOrg('A');
        $orgB = $this->makeOrg('B');
        $this->makeOwner($orgA, 'ana@example.test');
        $boris = $this->makeOwner($orgB, 'boris@example.test', 'Boris');

        [, $url] = $this->submitAndGetLink('ana@example.test', 'delete');
        $this->post($url)->assertOk();
        $this->travel(15)->days();
        $this->artisan('owners:process-account-requests')->assertSuccessful();

        $this->assertSame('boris@example.test', $boris->fresh()->email);
        $this->assertNull($boris->fresh()->anonymized_at);
    }

    #[Test]
    public function silentRateLimitKeepsTheSameResponse(): void
    {
        $this->makeOwner($this->makeOrg('A'), 'ana@example.test');
        $first = null;
        foreach (range(1, 5) as $i) {
            $r = $this->post(route('owner-request.submit'), ['email' => 'ana@example.test', 'kind' => 'export']);
            $r->assertOk();
            $first ??= $this->body($r);
            $this->assertSame($first, $this->body($r));
        }
        $this->assertSame(3, OwnerAccountRequest::query()->count());
    }

    #[Test]
    public function requestTableHasNoPlainEmailAndIsNotATenantTable(): void
    {
        $this->makeOwner($this->makeOrg('A'), 'ana@example.test');
        $this->submitAndGetLink('ana@example.test', 'delete');

        $dump = (string) json_encode(DB::table('owner_account_requests')->get());
        $this->assertStringNotContainsString('ana@example.test', $dump);
        $this->assertFalse(\Schema::hasColumn('owner_account_requests', 'organization_id'));
    }

    #[Test]
    public function staffUserIsNotAnonymisedByOwnerDeletion(): void
    {
        $org = $this->makeOrg('A');
        $staff = $this->makeUser('ana@example.test');
        DB::table('user_organizations')->insert(['user_id' => $staff->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);
        $this->makeOwner($org, 'ana@example.test', 'Ana', $staff->id);

        [, $url] = $this->submitAndGetLink('ana@example.test', 'delete');
        $this->post($url);
        $this->travel(15)->days();
        $this->artisan('owners:process-account-requests')->assertSuccessful();

        $this->assertInstanceOf(User::class, $staff->fresh());
        $this->assertSame('ana@example.test', $staff->fresh()->email);
    }
}
