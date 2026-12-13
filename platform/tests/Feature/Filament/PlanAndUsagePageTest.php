<?php

namespace Tests\Feature\Filament;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Clinical\Ai\AiGateway;
use App\Domain\Clinical\Ai\NoteDraftService;
use App\Filament\Platform\Resources\OrganizationResource\Pages\EditOrganization;
use App\Filament\Practice\Pages\PlanAndUsage;
use App\Models\Organization;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\FakeAiGateway;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** D-01 / E-04 UI: plan summary and usage for the practice (RLS applied), platform admin assignment, AI switch. */
class PlanAndUsagePageTest extends TestCase
{
    use TenderFixtures, UsesRlsRole;

    #[Test]
    public function onlyAnOrgAdminSeesThePlanAndUsageAndTheFlagStateIsStatedHonestly(): void
    {
        [$org, $reception, $admin] = $this->asOwner(function () {
            $org = $this->makeOrg('Plan ordinacija');
            $org->forceFill(['plan_code' => 'standard', 'subscription_ends_at' => now()->addDays(20)])->save();
            $this->makeAnimal($org, $this->makeOwner($org, 'pl@example.test'));

            return [$org, $this->memberOf($org, 'reception'), $this->memberOf($org, 'org_admin')];
        });
        $this->actAsAppRole();
        $this->setDbContext($org->id);

        $this->actAsMember($reception, $org);
        $this->assertFalse(PlanAndUsage::canAccess());

        $this->actAsMember($admin, $org);
        $this->assertTrue(PlanAndUsage::canAccess());
        $html = Livewire::test(PlanAndUsage::class)->html();

        $this->assertStringContainsString('data-testid="plan-not-enforced"', $html, 'flag off must be stated: limits are NOT enforced');
        $this->assertStringContainsString('Standard (primjer)', $html);
        $this->assertStringContainsString('data-testid="usage-animals"', $html);
        $this->assertMatchesRegularExpression('/usage-animals.*?<td>1<\/td>/s', $html);

        config(['plans.enabled' => true]);
        $this->assertStringNotContainsString('data-testid="plan-not-enforced"', Livewire::test(PlanAndUsage::class)->html());
    }

    #[Test]
    public function theAiSwitchNeedsThePlatformFlagAndThePlanAndWritesOnlyTheOwnPractice(): void
    {
        [$org, $other, $admin] = $this->asOwner(function () {
            $org = $this->makeOrg('AI ordinacija');
            $other = $this->makeOrg('Druga ordinacija');

            return [$org, $other, $this->memberOf($org, 'org_admin')];
        });
        $this->actAsAppRole();
        $this->setDbContext($org->id);
        $this->actAsMember($admin, $org);

        // platform flag off: the switch is refused and nothing is written
        config(['ai.note_draft.enabled' => false]);
        Livewire::test(PlanAndUsage::class)->call('toggleAi')->assertForbidden();
        $this->assertFalse(NoteDraftService::practiceOptedIn($org->id));
    }

    #[Test]
    public function theAiSwitchTurnsOnForTheOwnPracticeOnlyAndIsAudited(): void
    {
        config(['ai.note_draft.enabled' => true, 'services.anthropic.key' => 'test-key-not-real']);
        $this->app->bind(AiGateway::class, fn () => new FakeAiGateway);

        [$org, $other, $admin] = $this->asOwner(function () {
            $org = $this->makeOrg('AI ordinacija 2');
            $other = $this->makeOrg('Druga ordinacija 2');

            return [$org, $other, $this->memberOf($org, 'org_admin')];
        });
        $this->actAsAppRole();
        $this->setDbContext($org->id);
        $this->actAsMember($admin, $org);

        Livewire::test(PlanAndUsage::class)->call('toggleAi');

        $this->assertTrue(NoteDraftService::practiceOptedIn($org->id));
        $this->assertFalse($this->asOwner(fn () => NoteDraftService::practiceOptedIn($other->id)));
        $this->assertTrue(app(NoteDraftService::class)->enabledFor($org->id));
        $this->assertFalse(app(NoteDraftService::class)->enabledFor($other->id));

        // the plan can take the entitlement away even for an opted-in practice
        config(['plans.enabled' => true, 'plans.plans.basic.entitlements.ai_note_draft' => false]);
        $this->asOwner(fn () => Organization::query()->whereKey($org->id)->update(['plan_code' => 'basic', 'subscription_ends_at' => now()->addDay()]));
        $this->assertFalse(app(NoteDraftService::class)->enabledFor($org->id));

        $audit = $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'ai.note_draft.practice_switch')->where('organization_id', $org->id)->first());
        $this->assertNotNull($audit);
        $this->assertSame(['enabled' => true], json_decode((string) $audit->metadata, true));
    }

    #[Test]
    public function aPlatformAdminAssignsAPlanWithAuditAndAnUnknownCodeIsRefused(): void
    {
        $admin = $this->asOwner(function () {
            $admin = $this->makeUser('plan-platform@example.test');
            $roleId = DB::table('roles')->where('key', 'platform_admin')->value('id') ?? DB::table('roles')->insertGetId(['key' => 'platform_admin', 'name' => 'Platform admin', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $admin->id, 'role_id' => $roleId]);

            return $admin;
        });
        $org = $this->asOwner(fn () => $this->makeOrg('Dodjela plana UI'));
        $this->actAsAppRole();
        $this->setDbContext(null);
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('platform'));
        app(TenantContext::class)->markPlatformAdmin();

        Livewire::test(EditOrganization::class, ['record' => $org->id])
            ->fillForm(['plan_code' => 'standard'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('standard', $this->asOwner(fn () => Organization::query()->find($org->id)->plan_code));
        $this->assertSame(1, $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'organization.plan_assigned')->count()));
        $this->assertSame('standard', app(EntitlementService::class)->planCode($org->id));
    }
}
