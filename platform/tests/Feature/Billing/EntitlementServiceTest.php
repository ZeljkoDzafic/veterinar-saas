<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Billing\Plans\FeatureNotInPlanException;
use App\Domain\Billing\Plans\PlanCatalog;
use App\Domain\Billing\Plans\PlanLimitExceededException;
use App\Domain\Groups\GroupRuleViolation;
use App\Domain\Groups\GroupUserLimit;
use App\Domain\Groups\OrganizationGroupService;
use App\Domain\Messaging\ChannelSettings;
use App\Models\Animal;
use App\Models\ApiKey;
use App\Models\Organization;
use App\Models\Owner;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** D-01 / ADR-0020: planovi i entitlements iza zastavice `plan_entitlements` (zadano isključena). */
class EntitlementServiceTest extends TestCase
{
    use TenderFixtures;

    private function svc(): EntitlementService
    {
        return app(EntitlementService::class);
    }

    private function enable(bool $on = true): void
    {
        config(['plans.enabled' => $on]);
    }

    private function onPlan(Organization $org, string $code, ?string $subscriptionEnds = '+30 days'): Organization
    {
        $org->forceFill(['plan_code' => $code, 'subscription_ends_at' => $subscriptionEnds === null ? null : Carbon::parse($subscriptionEnds)])->save();

        return $org->refresh();
    }

    #[Test]
    public function theFlagIsOffByDefaultAndNothingIsEnforcedThenNothingChanges(): void
    {
        $this->assertFalse((bool) config('plans.enabled'));
        config(['plans.plans.basic.limits.animals' => 1, 'plans.plans.basic.entitlements.ai_note_draft' => false]);
        $org = $this->onPlan($this->makeOrg('Bez provedbe'), 'basic');
        $owner = $this->makeOwner($org, 'bez@example.test');

        $this->makeAnimal($org, $owner, 'Prvi');
        $this->makeAnimal($org, $owner, 'Drugi');

        $this->assertSame(2, Animal::query()->withoutGlobalScopes()->where('organization_id', $org->id)->count());
        $this->assertNull($this->svc()->limit($org->id, 'animals'));
        $this->assertTrue($this->svc()->can($org->id, 'ai_note_draft'));
        $this->svc()->assertCan($org->id, 'ai_note_draft');
        // Prikaz ipak zna pravi limit plana, samo se ne provodi.
        $this->assertSame(1, $this->svc()->planLimit($org->id, 'animals'));
        $this->assertFalse($this->svc()->summary($org->id)['enforced']);
    }

    #[Test]
    public function aLimitBlocksCreationAfterTheThresholdWithAMessageNotAServerError(): void
    {
        $this->enable();
        config(['plans.plans.basic.limits.animals' => 2, 'plans.plans.basic.limits.owners' => 1]);
        $org = $this->onPlan($this->makeOrg('Limit zivotinja'), 'basic');
        $owner = $this->makeOwner($org, 'prvi@example.test');
        $this->makeAnimal($org, $owner, 'A');
        $this->makeAnimal($org, $owner, 'B');

        try {
            $this->makeAnimal($org, $owner, 'C');
            $this->fail('third animal must be blocked');
        } catch (PlanLimitExceededException $e) {
            $this->assertStringContainsString('2', $e->getMessage());
            $this->assertSame('animals', $e->limitKey);
            $json = $e->render(Request::create('/x', 'POST', server: ['HTTP_ACCEPT' => 'application/json']));
            $this->assertSame(422, $json->getStatusCode());
            $this->assertSame('plan_limit_reached', $json->getData(true)['code']);
        }
        $this->assertSame(2, Animal::query()->withoutGlobalScopes()->where('organization_id', $org->id)->count());

        $this->expectException(PlanLimitExceededException::class);
        $this->makeOwner($org, 'drugi@example.test'); // owners limit 1, one already exists
    }

    #[Test]
    public function limitsAreScopedPerPracticeAndAnotherPracticeIsNotAffected(): void
    {
        $this->enable();
        config(['plans.plans.basic.limits.animals' => 1]);
        $a = $this->onPlan($this->makeOrg('Ambulanta A'), 'basic');
        $b = $this->onPlan($this->makeOrg('Ambulanta B'), 'basic');
        $this->makeAnimal($a, $this->makeOwner($a, 'a@example.test'));
        $this->makeAnimal($b, $this->makeOwner($b, 'b@example.test')); // own counter, not blocked by A

        $this->assertSame(1, $this->svc()->usage($a->id, 'animals'));
        $this->assertSame(1, $this->svc()->usage($b->id, 'animals'));
    }

    #[Test]
    public function theDefaultPlanIsUnlimitedPilotSoAnUnassignedPracticeKeepsWorking(): void
    {
        $this->enable();
        $org = $this->makeOrg('Bez plana');
        $state = $this->svc()->state($org->id);
        $this->assertSame('pilot', $state->code);
        $this->assertSame('unassigned', $state->status);
        $this->assertNull($this->svc()->limit($org->id, 'animals'));
        $this->assertTrue($this->svc()->can($org->id, 'ai_note_draft'));
    }

    #[Test]
    public function trialSubscriptionGraceAndLapseDecideWhichPlanApplies(): void
    {
        $this->enable();
        config(['plans.grace_days' => 7]);
        $org = $this->makeOrg('Stanja');

        // trial: paid plan applies until trial_ends_at
        $org->forceFill(['plan_code' => 'standard', 'trial_ends_at' => now()->addDays(3), 'subscription_ends_at' => null])->save();
        $this->assertSame(['standard', 'trial'], [$this->svc()->state($org->id)->code, $this->svc()->state($org->id)->status]);

        // trial over without subscription: fallback, data untouched
        $org->forceFill(['trial_ends_at' => now()->subDay()])->save();
        $this->assertSame(['basic', 'trial_expired'], [$this->svc()->state($org->id)->code, $this->svc()->state($org->id)->status]);

        // active subscription
        $org->forceFill(['subscription_ends_at' => now()->addDays(10)])->save();
        $this->assertSame('active', $this->svc()->state($org->id)->status);

        // expired but inside grace: still the assigned plan
        $org->forceFill(['subscription_ends_at' => now()->subDays(3)])->save();
        $this->assertSame(['standard', 'grace'], [$this->svc()->state($org->id)->code, $this->svc()->state($org->id)->status]);

        // grace over: fallback
        $org->forceFill(['subscription_ends_at' => now()->subDays(8)])->save();
        $this->assertSame(['basic', 'lapsed'], [$this->svc()->state($org->id)->code, $this->svc()->state($org->id)->status]);

        // unknown code never grants a better plan
        $org->forceFill(['plan_code' => 'nepostojeci', 'subscription_ends_at' => now()->addYear()])->save();
        $this->assertSame('basic', $this->svc()->state($org->id)->code);
    }

    #[Test]
    public function aFeatureOutsideThePlanIsBlockedAndAChannelIsSwitchedOff(): void
    {
        $this->enable();
        $org = $this->onPlan($this->makeOrg('Bez SMS'), 'basic');
        $this->assertFalse($this->svc()->can($org->id, 'channel_sms'));
        $this->assertFalse(app(ChannelSettings::class)->enabledFor($org->id, 'sms'));
        $this->assertTrue(app(ChannelSettings::class)->enabledFor($org->id, 'mail'));
        $this->assertTrue(app(ChannelSettings::class)->enabledFor($org->id, 'telegram'));

        $this->expectException(FeatureNotInPlanException::class);
        $this->svc()->assertCan($org->id, 'channel_sms');
    }

    #[Test]
    public function apiKeysNeedTheEntitlementAndRespectTheLimit(): void
    {
        $this->enable();
        $org = $this->onPlan($this->makeOrg('API'), 'basic');
        $this->expectException(FeatureNotInPlanException::class);
        ApiKey::query()->create(['organization_id' => $org->id, 'name' => 'k', 'prefix' => 'abcd', 'key_hash' => str_repeat('a', 64), 'scopes' => ['x'], 'rate_limit_per_minute' => 60, 'expires_at' => now()->addDay(), 'created_at' => now()]);
    }

    #[Test]
    public function storageIsCountedInMegabytesAndBlocksTheUploadThatDoesNotFit(): void
    {
        $this->enable();
        config(['plans.plans.basic.limits.storage_mb' => 2]);
        $org = $this->onPlan($this->makeOrg('Pohrana'), 'basic');
        $doc = fn (int $bytes) => \App\Models\Document::query()->create([
            'organization_id' => $org->id, 'type' => 'other', 'filename' => 'f.pdf', 'original_filename' => 'f.pdf', 'mime_type' => 'application/pdf',
            'file_size' => $bytes, 'storage_disk' => 'local', 'storage_path' => 'x/'.uniqid(), 'checksum' => str_repeat('b', 32), 'status' => 'ready',
        ]);
        $doc(1024 * 1024);
        $this->assertSame(1, $this->svc()->usage($org->id, 'storage_mb'));
        $this->expectException(PlanLimitExceededException::class);
        $doc(2 * 1024 * 1024);
    }

    #[Test]
    public function standaloneUsersAreLimitedByThePlanThroughTheSingleEntryPoint(): void
    {
        $this->enable();
        config(['plans.plans.basic.limits.users' => 1]);
        $org = $this->onPlan($this->makeOrg('Korisnici'), 'basic');
        $first = $this->makeUser('prvi-plan@example.test');
        $second = $this->makeUser('drugi-plan@example.test');

        app(GroupUserLimit::class)->attach($org, $first->id);
        $this->assertSame(1, $this->svc()->usage($org->id, 'users'));

        try {
            app(GroupUserLimit::class)->attach($org, $second->id);
            $this->fail('second user must be blocked');
        } catch (GroupRuleViolation $e) {
            $this->assertNotSame('', $e->getMessage());
        }
        // an existing member is never counted twice
        app(GroupUserLimit::class)->attach($org, $first->id);
        $this->assertSame(1, $this->svc()->usage($org->id, 'users'));
    }

    #[Test]
    public function withTheFlagOffStandaloneUsersAreNotLimited(): void
    {
        config(['plans.plans.basic.limits.users' => 1]);
        $org = $this->onPlan($this->makeOrg('Bez provedbe korisnika'), 'basic');
        app(GroupUserLimit::class)->attach($org, $this->makeUser('x1-plan@example.test')->id);
        app(GroupUserLimit::class)->attach($org, $this->makeUser('x2-plan@example.test')->id);
        $this->assertSame(2, $this->svc()->usage($org->id, 'users'));
    }

    #[Test]
    public function groupUnitsFollowTheHeadquartersPlanAndNeverExceedTheHardGroupLimits(): void
    {
        $this->enable();
        $hq = $this->onPlan($this->makeHeadquarters('Centrala plan'), 'group');
        $unit = $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Jedinica 1');

        // the unit uses the HQ plan, and the HQ pays for the group
        $this->assertSame($hq->id, $this->svc()->planOwnerId($unit->id));
        $this->assertSame('group', $this->svc()->planCode($unit->id));
        $this->assertTrue($this->svc()->summary($unit->id)['group_owner']);

        // hard limits from config/groups.php win over a more generous plan
        config(['plans.plans.group.limits.clinics' => 999, 'plans.plans.group.limits.users' => null]);
        $this->assertSame(20, $this->svc()->limit($hq->id, 'clinics'));
        $this->assertSame(100, $this->svc()->limit($unit->id, 'users'));

        // a plan stricter than the hard limit blocks the next unit with a message
        config(['plans.plans.group.limits.clinics' => 1]);
        $this->expectException(GroupRuleViolation::class);
        $this->makeUnit($hq, Organization::TYPE_CLINIC, 'Jedinica 2');
    }

    #[Test]
    public function groupUnitsAreNotLimitedByThePlanWhileTheFlagIsOff(): void
    {
        config(['plans.plans.group.limits.clinics' => 1]);
        $hq = $this->onPlan($this->makeHeadquarters('Centrala bez provedbe'), 'group');
        $this->makeUnit($hq, Organization::TYPE_CLINIC, 'J1');
        $this->makeUnit($hq, Organization::TYPE_CLINIC, 'J2');
        $this->assertSame(2, $this->svc()->usage($hq->id, 'clinics'));
    }

    #[Test]
    public function assigningAPlanIsValidatedAndAudited(): void
    {
        $org = $this->makeOrg('Dodjela');
        $admin = $this->makeUser('admin-plan@example.test');

        $this->svc()->assignPlan($org, 'standard', $admin->id);
        $this->assertSame('standard', $org->refresh()->plan_code);
        $row = DB::table('audit_logs')->where('event_type', 'organization.plan_assigned')->first();
        $this->assertNotNull($row);
        $this->assertSame(['from' => null, 'to' => 'standard'], json_decode((string) $row->metadata, true));
        $this->assertSame($admin->id, (int) $row->user_id);

        $this->svc()->assignPlan($org, 'standard', $admin->id); // no change, no second row
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'organization.plan_assigned')->count());

        $this->expectException(InvalidArgumentException::class);
        $this->svc()->assignPlan($org, 'ne-postoji', $admin->id);
    }

    #[Test]
    public function theCatalogHasNoPricesAndMarksExamplePlans(): void
    {
        $catalog = app(PlanCatalog::class);
        foreach ($catalog->all() as $code => $plan) {
            $this->assertNull($plan['price'], "{$code}: prices are an owner decision, not code");
        }
        $this->assertTrue($catalog->isExample('basic'));
        $this->assertTrue($catalog->isExample('standard'));
        $this->assertTrue($catalog->isExample('group'));
        $this->assertFalse($catalog->isExample('pilot'));
        $this->assertSame('pilot', $catalog->defaultCode());
        $this->assertSame('basic', $catalog->resolveCode('nepoznat'));
    }

    #[Test]
    public function usageCountsOnlyTheOwnPracticeAndSkipsDeletedRows(): void
    {
        $a = $this->makeOrg('Potrošnja A');
        $b = $this->makeOrg('Potrošnja B');
        $oa = $this->makeOwner($a, 'pa@example.test');
        $this->makeOwner($b, 'pb@example.test');
        $animal = $this->makeAnimal($a, $oa);
        $this->makeAnimal($a, $oa, 'Drugi');
        $animal->delete();

        $this->assertSame(1, $this->svc()->usage($a->id, 'owners'));
        $this->assertSame(1, $this->svc()->usage($a->id, 'animals'));
        $this->assertSame(0, Owner::query()->withoutGlobalScopes()->where('organization_id', $a->id)->where('email', 'pb@example.test')->count());
    }

    #[Test]
    public function theOrganizationRowStoresOnlyTheCodeNotAPrice(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumns('organizations', ['plan_code', 'plan_assigned_at']));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('organizations', 'plan_price'));
    }
}
