<?php

namespace Tests\Unit;

use App\Domain\Billing\Fiscalization\FiscalJurisdiction;
use App\Domain\Billing\Fiscalization\FiscalJurisdictionResolver;
use App\Domain\Billing\Fiscalization\UnsupportedFiscalJurisdictionException;
use App\Jobs\FiscalizeInvoice;
use App\Models\Invoice;
use App\Models\Organization;
use App\Services\FiscalizationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FiscalizationFailClosedTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function jurisdictions(): array
    {
        return ['fbi' => ['fbi'], 'rs' => ['rs'], 'serbia' => ['serbia'], 'mk' => ['mk']];
    }

    #[Test]
    #[DataProvider('jurisdictions')]
    public function everyJurisdictionIsDisabledByDefault(string $jurisdiction): void
    {
        $this->assertFalse(config("fiscalization.jurisdictions.{$jurisdiction}.enabled"));
        $this->assertFalse(FiscalizeInvoice::isEnabled($jurisdiction));
    }

    #[Test]
    #[DataProvider('jurisdictions')]
    public function fiscalizeRefusesBeforeAnyLogOrNetworkCall(string $jurisdiction): void
    {
        $organization = new Organization;
        $organization->fiscalization_jurisdiction = $jurisdiction;
        $invoice = new Invoice;
        $invoice->setRelation('organization', $organization);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('disabled');

        (new FiscalizationService)->fiscalize($invoice);
    }

    #[Test]
    public function onlyTheOfsIntegrationCanEverBeEnabledEvenIfTheSwitchIsFlipped(): void
    {
        config(['fiscalization.jurisdictions.fbi.enabled' => true, 'fiscalization.jurisdictions.serbia.enabled' => true, 'fiscalization.jurisdictions.mk.enabled' => true]);

        foreach (['fbi', 'serbia', 'mk'] as $key) {
            $this->assertFalse(FiscalizeInvoice::isEnabled($key), "{$key} nema integraciju");
        }

        config(['fiscalization.jurisdictions.rs.enabled' => true]);
        $this->assertTrue(FiscalizeInvoice::isEnabled('rs'));
    }

    #[Test]
    public function rsMeansRepublikaSrpskaAndSerbiaIsASeparateKey(): void
    {
        $this->assertSame(FiscalJurisdiction::BosniaSrpska, FiscalJurisdiction::fromStoredKey('rs'));
        $this->assertSame(FiscalJurisdiction::Serbia, FiscalJurisdiction::fromStoredKey('serbia'));
        $this->assertSame('Republika Srpska', config('fiscalization.jurisdictions.rs.name'));
        $this->assertSame('Srbija', config('fiscalization.jurisdictions.serbia.name'));
    }

    #[Test]
    public function aNonSelectedOrUnknownJurisdictionIsNeverAssumed(): void
    {
        $organization = new Organization;
        $organization->fiscalization_jurisdiction = null;
        $organization->country_code = 'BA';

        $this->expectException(UnsupportedFiscalJurisdictionException::class);
        (new FiscalJurisdictionResolver)->resolve($organization);
    }

    #[Test]
    public function theLegacyServiceNoLongerBuildsAnOwnerBearingPayload(): void
    {
        $source = (string) file_get_contents(base_path('app/Services/FiscalizationService.php'));

        foreach (['buyer_name', 'buyer_address', 'request_payload', 'getMessage'] as $leak) {
            $this->assertStringNotContainsString($leak, $source, "Stari servis je slao/cuvao: {$leak}");
        }
    }
}
