<?php

namespace Tests\Feature\TenantIsolation;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * Every place that steps out of row level security into the BYPASSRLS system role is listed here
 * with the reason it was reviewed. A new use fails this test until someone reviews it and adds a
 * line (A-15: review of the public directory / emergency routing / webhooks exceptions).
 */
class SystemContextUsageTest extends TestCase
{
    /** file => why a cross-tenant (system role) read/write is legitimate there */
    private const REVIEWED = [
        'app/Auth/SystemScopedUserProvider.php' => 'who is signing in is known before any tenant context exists; returns the identity row only',
        'app/Models/PersonalAccessToken.php' => 'resolving the token principal (user or owner row) happens before any context exists',
        'app/Support/Auth/OrganizationTokens.php' => 'membership check for token issue/validation (identity, no tenant data)',
        'app/Support/Privacy/OrganizationRunner.php' => 'lists/validates organizations (ids and status only) for per-organization jobs',
        'app/Domain/Billing/Plans/EntitlementService.php' => 'plan check: reads only plan_code/trial/subscription dates and type/parent of the plan-owning (headquarters) organization and COUNTS of users/units/animals/owners/documents/keys; no tenant rows leave',
        'app/Domain/Groups/OrganizationGroupService.php' => 'group limits: locks the headquarters row and returns only COUNTS of its child units (units are other tenants); no unit data leaves',
        'app/Domain/Groups/GroupUserLimit.php' => 'group user limit: locks the headquarters row and returns only COUNTS/boolean membership of users across the group units; no tenant rows leave',
        'app/Domain/Pets/MicrochipLookup.php' => 'microchip duplicate warning inside one group: only name/type/city of a sister unit that has an animal with the chip (EXISTS, no animal/owner/record data leaves)',
        'app/Domain/Groups/GroupOverviewService.php' => 'headquarters overview: after the group.overview gate and a current-tenant check, aggregate counts per unit only (allow-listed columns, no clinical or owner rows)',
        'app/Domain/Billing/SubscriptionPayments/SubscriptionPayments.php' => 'platform subscription payments: signed webhook / platform-admin confirmation / reminder update ONE payment row and the clinic plan columns after authority was proven; no tenant rows leave',
        'app/Support/Tenancy/TenantContext.php' => 'loads the Organization row for runAs() of a trusted caller',
        'app/Support/Tenancy/TenantRunner.php' => 'lists active organization ids for scheduled commands',
        'app/Support/Deploy/DeployChecker.php' => 'proves the app role can step into the system role',
        'app/Support/Audit/AuditPartitions.php' => 'counts rows in the default partition (count only, no content)',
        'app/Console/Commands/ImportDirectoryProfiles.php' => 'imports public business data into the global directory_profiles table (no tenant data)',
        'app/Domain/Directory/DirectoryRequests.php' => 'public claim/correction submissions write to platform-only tables; no tenant data is read or returned',
        'app/Http/Controllers/Public/DirectoryPageController.php' => 'a signed link proves the submitter created the claim request; only the status page of that one request is rendered',
        'app/Http/Middleware/RunsInSystemContext.php' => 'public directory/emergency/OTP routes; controllers answer with allow-listed fields only',
        'app/Http/Middleware/EnsureTokenOrganization.php' => 'loads the token claim organization after membership was verified',
        'app/Http/Middleware/ResolvePublicTenant.php' => 'resolves the practice by its public slug, then runs as an ordinary tenant request',
        'app/Domain/Scheduling/CalendarFeed.php' => 'resolves a feed token hash to practitioner and organization ids; the feed itself renders under that practice RLS context',
        'app/Http/Controllers/Portal/AppointmentController.php' => 'owner self-cancel: ownership proven by the owner-scoped read first, then a minimal status update (owner policies grant no UPDATE)',
        'app/Http/Controllers/Portal/ConsentController.php' => 'is the recipient practice published in the public directory (boolean only)',
        'app/Http/Controllers/Portal/FavoritesController.php' => 'is the favorite practice published in the directory / is the practitioner active in the owner practice (booleans and ids), plus allow-listed public fields of the favorites',
        'app/Http/Controllers/PortalWeb/LoginController.php' => 'owner web login: the audit row of a login/logout/failed code has no owner RLS context yet (insert only, no content)',
        'app/Support/Portal/PortalSession.php' => 'owner web session: phone lookup across practices after nothing is known, re-reading the session owner row, practice names and counts for the practice picker (allow-listed columns)',
        'app/Http/Controllers/Webhooks/PaymentWebhookController.php' => 'after the provider signature was verified',
        'app/Http/Controllers/Webhooks/MessagingWebhookController.php' => 'after the provider signature was verified',
        'app/Http/Controllers/Webhooks/ChannelWebhookController.php' => 'chat channel link/STOP after the provider signature was verified: the webhook knows only a one-time token or a chat id, so the owner link is found across practices (ids and consent flag written, no content)',
        'app/Domain/Messaging/OtpDeliveryChain.php' => 'login code delivery from the queue: the code was issued for owner ids found by the login lookup; reads the linked chat / phone / e-mail of exactly those rows, writes the audit row without a phone number',
        'app/Jobs/Middleware/InSystemContext.php' => 'public emergency triage job (unrouted case has no organization)',
        'app/Filament/Platform/Widgets/PricingOverviewWidget.php' => 'platform admin pricing overview: COUNT of organizations per plan_code (no tenant rows leave)',
        'app/Models/User.php' => 'panel access check (canAccessPanel) runs before sign-in completes: reads only this user\'s own role/membership rows',
        'routes/console.php' => 'emergency cleanup and outbox dispatch (cross-tenant queues by design)',
    ];

    #[Test]
    public function everyUseOfTheSystemRoleIsReviewedAndListed(): void
    {
        $found = [];
        $finder = (new Finder)->files()->in([base_path('app'), base_path('routes')])->name('*.php');
        foreach ($finder as $file) {
            $relative = str_replace(base_path().'/', '', $file->getPathname());
            if ($relative === 'app/Support/Tenancy/SystemContext.php') {
                continue;
            }
            if (preg_match('/SystemContext::run\(/', $file->getContents())) {
                $found[] = $relative;
            }
        }
        sort($found);

        $expected = array_keys(self::REVIEWED);
        sort($expected);
        $this->assertSame($expected, $found, 'SystemContext usage changed: review it, then update REVIEWED (file => reason).');
    }

    #[Test]
    public function onlyTheReviewedPublicRoutesRunWholeRequestsInTheSystemRole(): void
    {
        $systemRoutes = [];
        foreach (Route::getRoutes() as $route) {
            if (in_array('public.system', $route->gatherMiddleware(), true)) {
                $systemRoutes[] = implode('|', array_diff($route->methods(), ['HEAD'])).' '.$route->uri();
            }
        }
        sort($systemRoutes);

        $this->assertSame([
            'GET api/public/emergency-numbers',
            'GET api/public/emergency/{token}',
            'GET api/public/lost-pets',
            'GET api/public/lost-pets/{publicId}',
            'GET api/public/lost-pets/{publicId}/photo',
            'GET api/public/pet-profiles/{token}',
            'GET api/public/practices',
            'GET api/public/practices/{slug}',
            'GET api/public/practices/{slug}/services',
            'GET api/public/species',
            'GET pet/{token}',
            'POST api/portal/auth/otp/send',
            'POST api/portal/auth/otp/verify',
            'POST api/public/emergency',
            'POST api/public/emergency/nearby',
            'POST api/public/lost-pets/lookup',
            'POST api/public/practices/search',
        ], $systemRoutes);
    }
}
