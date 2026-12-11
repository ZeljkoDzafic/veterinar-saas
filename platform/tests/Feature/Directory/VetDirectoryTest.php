<?php

namespace Tests\Feature\Directory;

use App\Domain\Directory\DirectoryImporter;
use App\Domain\Directory\DirectoryRequests;
use App\Mail\DirectoryClaimCodeMail;
use App\Models\DirectoryClaimRequest;
use App\Models\DirectoryCorrectionRequest;
use App\Models\DirectoryProfile;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\TestCase;

class VetDirectoryTest extends TestCase
{
    use UsesRlsRole;

    private function profile(array $o = []): DirectoryProfile
    {
        static $n = 0;
        $n++;

        return DirectoryProfile::create($o + [
            'slug' => 'vet-'.$n, 'name' => 'Vet '.$n, 'kind' => 'station', 'city' => 'Zenica', 'city_slug' => 'zenica',
            'address' => 'Ulica '.$n, 'phone' => '032/111-22'.$n, 'status' => 'active',
        ]);
    }

    #[Test]
    public function seedFileImportsDeduplicatedAndIsIdempotent(): void
    {
        $path = database_path('data/vet_directory_bih.csv');
        $first = app(DirectoryImporter::class)->import($path);
        $this->assertGreaterThanOrEqual(50, $first['created']);
        $this->assertSame($first['created'], DirectoryProfile::count());

        $second = app(DirectoryImporter::class)->import($path);
        $this->assertSame(0, $second['created']);
        $this->assertSame($first['created'], DirectoryProfile::count());
        $this->assertSame(DirectoryProfile::count(), DirectoryProfile::distinct('slug')->count('slug'));
        $this->assertSame('active', DirectoryProfile::first()->status);
    }

    #[Test]
    public function reimportDoesNotTouchHiddenOrClaimedProfiles(): void
    {
        app(DirectoryImporter::class)->import(database_path('data/vet_directory_bih.csv'));
        $p = DirectoryProfile::where('slug', 'veterinarska-stanica-ketti-sarajevo')->firstOrFail();
        $p->update(['status' => 'hidden', 'name' => 'Preimenovano']);
        app(DirectoryImporter::class)->import(database_path('data/vet_directory_bih.csv'));
        $this->assertSame('Preimenovano', $p->fresh()->name);
        $this->assertSame('hidden', $p->fresh()->status);
    }

    #[Test]
    public function publicPagesRenderWithFiltersCityJsonLdAndUnclaimedBanner(): void
    {
        $this->profile(['name' => 'Hitna Zenica', 'has_emergency' => true, 'serves_livestock' => true, 'slug' => 'hitna-zenica']);
        $this->profile(['name' => 'Mostar Pet', 'city' => 'Mostar', 'city_slug' => 'mostar', 'kind' => 'clinic', 'serves_pets' => true]);
        $this->profile(['name' => 'Skriven', 'status' => 'hidden', 'slug' => 'skriven']);

        $this->get('/imenik')->assertOk()->assertSee('Hitna Zenica')->assertSee('Mostar Pet')->assertDontSee('Skriven')
            ->assertSee('Nije potvrđeno')->assertSee('application/ld+json', false);
        $this->get('/imenik?city=mostar')->assertOk()->assertSee('Mostar Pet')->assertDontSee('Hitna Zenica')
            ->assertSee('noindex', false);
        $this->get('/imenik?emergency=1')->assertSee('Hitna Zenica')->assertDontSee('Mostar Pet');
        $this->get('/imenik?animals=pets')->assertSee('Mostar Pet')->assertDontSee('Hitna Zenica');
        $this->get('/imenik/poljoprivrednici')->assertOk()->assertSee('Hitna Zenica')->assertSee('Nazovite ustanovu');
        $this->get('/imenik/kucni-ljubimci')->assertOk();
        $this->get('/imenik/grad/zenica')->assertOk()->assertSee('Veterinari u gradu Zenica')->assertDontSee('noindex', false);
        $this->get('/imenik/grad/nema')->assertNotFound();

        $show = $this->get('/imenik/hitna-zenica')->assertOk()->assertSee('Preuzmi profil')->assertSee('"@type":"VeterinaryCare"', false);
        $show->assertSee('potvrdila ustanova');
        $this->get('/imenik/skriven')->assertNotFound();
        $this->get('/imenik?lang=en')->assertSee('Unverified');
        $this->get('/imenik?lang=sr-Cyrl')->assertSee('Није потврђено');
    }

    #[Test]
    public function sitemapAndRobotsListOnlyPublicPages(): void
    {
        $this->profile(['slug' => 'javan']);
        $this->profile(['slug' => 'sakriven', 'status' => 'hidden']);
        $xml = $this->get('/imenik/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/imenik/javan', $xml);
        $this->assertStringContainsString('/imenik/grad/zenica', $xml);
        $this->assertStringNotContainsString('sakriven', $xml);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
    }

    #[Test]
    public function claimWithCodeSentToPublicEmailThenAdminApprovalCreatesOrganization(): void
    {
        Mail::fake();
        $p = $this->profile(['email' => 'info@vet.ba', 'slug' => 'sa-mailom']);

        $response = $this->post('/imenik/sa-mailom/preuzmi', [
            'contact_name' => 'Amra Hodžić', 'contact_email' => 'amra@example.com',
        ])->assertRedirect();
        $claim = DirectoryClaimRequest::firstOrFail();
        $this->assertSame('code_sent', $claim->status);
        $this->assertStringNotContainsString('info@vet.ba', $response->headers->get('Location'));

        $sent = null;
        Mail::assertSent(DirectoryClaimCodeMail::class, function ($m) use (&$sent) {
            $sent = $m->code;

            return $m->hasTo('info@vet.ba');
        });

        $status = URL::signedRoute('directory.claim.verify', ['claim' => $claim->id]);
        $this->post($status, ['code' => $sent === '123456' ? '654321' : '123456'])->assertSessionHasErrors('code');
        $this->post($status, ['code' => $sent])->assertRedirect();
        $this->assertSame('verified', $claim->fresh()->status);

        $org = app(DirectoryRequests::class)->approve($claim->fresh(), null);
        $this->assertSame('claimed', $p->fresh()->status);
        $this->assertSame($org->id, $p->fresh()->claimed_organization_id);
        $user = User::where('email', 'amra@example.com')->firstOrFail();
        $this->assertTrue($user->belongsToOrganization($org));
        $this->get('/imenik/sa-mailom')->assertSee('potvrdila sama ustanova')->assertDontSee('Preuzmi profil');
        $this->get('/imenik/sa-mailom/preuzmi')->assertNotFound();
    }

    #[Test]
    public function claimWithoutPublicEmailIsManualAndCannotBeApprovedUnverified(): void
    {
        Mail::fake();
        $this->profile(['slug' => 'bez-maila']);
        $this->post('/imenik/bez-maila/preuzmi', ['contact_name' => 'Jasmin K', 'contact_email' => 'j@example.com'])->assertRedirect();
        Mail::assertNothingSent();
        $claim = DirectoryClaimRequest::firstOrFail();
        $this->assertSame('manual', $claim->method);

        try {
            app(DirectoryRequests::class)->approve($claim, null);
            $this->fail('Unverified claim must not be approved.');
        } catch (\DomainException) {
            $this->assertSame('pending', $claim->fresh()->status);
        }
        app(DirectoryRequests::class)->approve($claim, null, true);
        $this->assertSame('approved', $claim->fresh()->status);
    }

    #[Test]
    public function codeIsLockedAfterTooManyAttempts(): void
    {
        Mail::fake();
        $this->profile(['email' => 'a@vet.ba', 'slug' => 'zakljucan']);
        $claim = app(DirectoryRequests::class)->submitClaim(DirectoryProfile::where('slug', 'zakljucan')->first(), 'X Y', 'x@example.com', null, null);
        for ($i = 0; $i < 5; $i++) {
            app(DirectoryRequests::class)->verifyCode($claim, '000000');
        }
        $this->assertSame('locked', app(DirectoryRequests::class)->verifyCode($claim, '000000'));
    }

    #[Test]
    public function claimStatusPageRequiresSignature(): void
    {
        $this->get('/imenik/preuzimanje/1')->assertForbidden();
    }

    #[Test]
    public function correctionAndRemovalRequestsWorkWithoutAccountAndRemovalHidesProfile(): void
    {
        $this->profile(['slug' => 'ispravka']);
        $this->post('/imenik/ispravka/ispravka', ['kind' => 'correction', 'message' => 'Novi broj telefona'])->assertOk();
        $this->assertSame('active', DirectoryProfile::where('slug', 'ispravka')->value('status'));

        $this->post('/imenik/ispravka/ispravka', ['kind' => 'removal', 'message' => 'Molim uklanjanje'])->assertOk();
        $this->assertSame('hidden', DirectoryProfile::where('slug', 'ispravka')->value('status'));
        $this->get('/imenik/ispravka')->assertNotFound();

        $req = DirectoryCorrectionRequest::where('kind', 'removal')->firstOrFail();
        app(DirectoryRequests::class)->resolveCorrection($req, null, false);
        $this->assertSame('active', DirectoryProfile::where('slug', 'ispravka')->value('status'));
        app(DirectoryRequests::class)->resolveCorrection($req->fresh(), null, true);
        $this->assertSame('removed', DirectoryProfile::where('slug', 'ispravka')->value('status'));
    }

    #[Test]
    public function honeypotAndValidationRejectBadSubmissions(): void
    {
        $this->profile(['slug' => 'spam']);
        $this->post('/imenik/spam/preuzmi', ['contact_name' => 'A', 'contact_email' => 'a@b.ba', 'website_url' => 'x'])->assertSessionHasErrors('website_url');
        $this->post('/imenik/spam/ispravka', ['kind' => 'nesto', 'message' => 'x'])->assertSessionHasErrors('kind');
        $this->assertSame(0, DirectoryClaimRequest::count());
    }

    #[Test]
    public function rlsLetsThePublicReadOnlyActiveProfilesAndNeverTheRequestTables(): void
    {
        $this->profile(['slug' => 'a-javan']);
        $this->profile(['slug' => 'b-sakriven', 'status' => 'hidden']);
        $this->profile(['slug' => 'c-uklonjen', 'status' => 'removed']);
        $this->profile(['slug' => 'd-preuzet', 'status' => 'claimed']);
        $p = DirectoryProfile::first();
        DB::table('directory_claim_requests')->insert(['directory_profile_id' => $p->id, 'contact_name' => 'N', 'contact_email' => 'n@x.ba', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('directory_correction_requests')->insert(['directory_profile_id' => $p->id, 'kind' => 'correction', 'message' => 'm', 'created_at' => now(), 'updated_at' => now()]);

        $this->actAsAppRole();
        $this->setDbContext(null);

        $this->assertEqualsCanonicalizing(['a-javan', 'd-preuzet'], DB::table('directory_profiles')->pluck('slug')->all());
        $this->assertSame(0, DB::table('directory_claim_requests')->count());
        $this->assertSame(0, DB::table('directory_correction_requests')->count());

        // Pisanje bez platform/sistemskog konteksta je blokirano.
        $blocked = false;
        try {
            DB::statement("update directory_profiles set name = 'x'");
            $blocked = DB::table('directory_profiles')->where('name', 'x')->exists();
        } catch (\Throwable) {
            $blocked = false;
        }
        $this->assertFalse($blocked);
        $this->assertSame(0, DB::table('directory_profiles')->where('name', 'x')->count());
        $this->setDbContext(null, null, true);
        $this->assertSame(4, DB::table('directory_profiles')->count());
    }

    #[Test]
    public function localeFilesHaveIdenticalKeys(): void
    {
        $keys = fn (string $l) => array_keys(Arr::dot(require lang_path("{$l}/directory.php")));
        $base = $keys('sr');
        foreach (['en', 'bs', 'hr', 'sr-Cyrl'] as $l) {
            $this->assertSame($base, $keys($l), $l);
        }
    }
}
