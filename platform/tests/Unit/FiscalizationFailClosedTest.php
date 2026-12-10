<?php

namespace Tests\Unit;

use App\Models\Invoice;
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
    }

    #[Test]
    #[DataProvider('jurisdictions')]
    public function fiscalizeRefusesBeforeAnyLogOrNetworkCall(string $jurisdiction): void
    {
        $invoice = new Invoice;
        $invoice->fiscalization_jurisdiction = $jurisdiction;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('disabled');

        (new FiscalizationService)->fiscalize($invoice);
    }

    #[Test]
    public function payloadLineItemsAreNeutralAndAllowlisted(): void
    {
        $service = new class extends FiscalizationService
        {
            public function items(array $items): array
            {
                return $this->neutralLineItems($items);
            }
        };

        $rows = $service->items([[
            'service_code' => 'VAC01',
            'service_name' => 'Vakcina protiv bjesnila - Rex',
            'animal_name' => 'Rex',
            'diagnosis' => 'x',
            'quantity' => 1,
            'unit_price' => 20,
            'vat_rate' => 17,
            'total' => 20,
        ]]);

        $this->assertSame('Usluga', $rows[0]['service_name']);
        $this->assertArrayNotHasKey('animal_name', $rows[0]);
        $this->assertArrayNotHasKey('diagnosis', $rows[0]);
        $this->assertSame(20, $rows[0]['total']);
    }
}
