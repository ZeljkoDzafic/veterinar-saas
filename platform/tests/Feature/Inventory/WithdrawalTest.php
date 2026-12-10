<?php

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\Exceptions\WithdrawalRuleNotVerifiedException;
use App\Domain\Inventory\WithdrawalService;
use App\Models\Farm;
use App\Models\FarmHerd;
use App\Models\Organization;
use App\Models\Species;
use App\Models\User;
use App\Models\WithdrawalConfirmation;
use App\Models\WithdrawalRuleCatalogue;
use App\Support\Tenancy\TenantContext;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    protected Organization $orgA;

    protected Organization $orgB;

    protected User $vet;

    protected Farm $farmA;

    protected WithdrawalService $withdrawal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withdrawal = app(WithdrawalService::class);
        $this->actingAs($this->vet = User::forceCreate([
            'first_name' => 'Dr',
            'last_name' => 'Vet',
            'email' => 'vet-farm@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]));

        $this->orgA = Organization::forceCreate([
            'name' => 'Ordinacija A',
            'slug' => 'farm-a',
            'status' => 'active',
        ]);
        $this->orgB = Organization::forceCreate([
            'name' => 'Ordinacija B',
            'slug' => 'farm-b',
            'status' => 'active',
        ]);

        $species = Species::create([
            'code' => 'BOVINE',
            'category' => 'livestock',
            'name' => ['bs' => 'Govedo'],
        ]);

        $this->farmA = Farm::forceCreate([
            'organization_id' => $this->orgA->id,
            'name' => 'Farma A',
            'is_active' => true,
        ]);

        FarmHerd::forceCreate([
            'organization_id' => $this->orgA->id,
            'farm_id' => $this->farmA->id,
            'species_id' => $species->id,
            'name' => 'Krave',
            'head_count' => 40,
            'is_active' => true,
        ]);

        WithdrawalRuleCatalogue::create([
            'version' => '2026-01',
            'status' => 'active',
            'rules' => [
                'amoxicillin-15' => ['meat_days' => 14, 'milk_days' => 3],
            ],
            'source_reference' => 'test katalog',
        ]);

        WithdrawalRuleCatalogue::create([
            'version' => '2026-02',
            'status' => 'pending_verification',
            'rules' => [
                'amoxicillin-15' => ['meat_days' => 21, 'milk_days' => 5],
            ],
        ]);

        app(TenantContext::class)->setTenant($this->orgA);
    }

    #[Test]
    public function knownRuleVersionProducesSeparateMeatAndMilkDeadlines(): void
    {
        $confirmation = $this->withdrawal->confirmWithdrawal(
            (string) $this->orgA->id,
            $this->farmA,
            [
                'product_key' => 'amoxicillin-15',
                'rule_version' => '2026-01',
                'administered_at' => '2026-12-01 08:00:00',
            ],
            $this->vet
        );

        $this->assertSame('2026-12-15', $confirmation->meat_until->toDateString());
        $this->assertSame('2026-12-04', $confirmation->milk_until->toDateString());
        $this->assertTrue($confirmation->rule_version_verified);
        $this->assertFalse($confirmation->isMilkSafeAt(now()->parse('2026-12-03')));
        $this->assertTrue($confirmation->isMilkSafeAt(now()->parse('2026-12-04 08:00:00')));
    }

    #[Test]
    public function unknownRuleVersionRequiresVetVerification(): void
    {
        try {
            $this->withdrawal->confirmWithdrawal(
                (string) $this->orgA->id,
                $this->farmA,
                [
                    'product_key' => 'amoxicillin-15',
                    'rule_version' => '2099-99',
                    'administered_at' => '2026-12-01 08:00:00',
                    'meat_days' => 10,
                    'milk_days' => 2,
                ],
                $this->vet
            );
            $this->fail('Očekivan WithdrawalRuleNotVerifiedException za nepoznatu verziju.');
        } catch (WithdrawalRuleNotVerifiedException) {
            $this->assertDatabaseCount('withdrawal_confirmations', 0);
        }

        $confirmation = $this->withdrawal->confirmWithdrawal(
            (string) $this->orgA->id,
            $this->farmA,
            [
                'product_key' => 'amoxicillin-15',
                'rule_version' => '2099-99',
                'administered_at' => '2026-12-01 08:00:00',
                'meat_days' => 10,
                'milk_days' => 2,
            ],
            $this->vet,
            ruleVersionVerified: true
        );

        $this->assertSame('2026-12-11', $confirmation->meat_until->toDateString());
        $this->assertSame('2026-12-03', $confirmation->milk_until->toDateString());
        $this->assertTrue($confirmation->rule_version_verified);
        $this->assertSame('2099-99', $confirmation->rule_version);
    }

    #[Test]
    public function pendingVerificationCatalogueIsNotAppliedSilently(): void
    {
        $this->expectException(WithdrawalRuleNotVerifiedException::class);

        $this->withdrawal->confirmWithdrawal(
            (string) $this->orgA->id,
            $this->farmA,
            [
                'product_key' => 'amoxicillin-15',
                'rule_version' => '2026-02',
                'administered_at' => '2026-12-01 08:00:00',
            ],
            $this->vet
        );
    }

    #[Test]
    public function tenantBCannotSeeOrConfirmOnTenantAFarm(): void
    {
        $confirmation = $this->withdrawal->confirmWithdrawal(
            (string) $this->orgA->id,
            $this->farmA,
            [
                'product_key' => 'amoxicillin-15',
                'rule_version' => '2026-01',
                'administered_at' => '2026-12-01 08:00:00',
            ],
            $this->vet
        );

        app(TenantContext::class)->setTenant($this->orgB);

        $this->assertNull(Farm::query()->find($this->farmA->id));
        $this->assertNull(WithdrawalConfirmation::query()->find($confirmation->id));

        $this->expectException(\InvalidArgumentException::class);

        $this->withdrawal->confirmWithdrawal(
            (string) $this->orgB->id,
            $this->farmA,
            [
                'product_key' => 'amoxicillin-15',
                'rule_version' => '2026-01',
                'administered_at' => '2026-12-01 08:00:00',
            ],
            $this->vet
        );
    }
}
