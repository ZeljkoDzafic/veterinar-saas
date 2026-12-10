<?php

namespace Tests\Feature;

use App\Services\EmergencyRoutingService;
use App\Services\FiscalizationService;
use App\Services\InventoryService;
use App\Services\SchedulingService;
use App\Services\VaccinationService;
use App\Support\Tenancy\TenantContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ContainerBindingsTest extends TestCase
{
    /** @return array<string, array{class-string}> */
    public static function services(): array
    {
        return [
            'tenant context' => [TenantContext::class],
            'scheduling' => [SchedulingService::class],
            'vaccination' => [VaccinationService::class],
            'inventory' => [InventoryService::class],
            'emergency routing' => [EmergencyRoutingService::class],
            'fiscalization' => [FiscalizationService::class],
        ];
    }

    /** @param class-string $class */
    #[Test]
    #[DataProvider('services')]
    public function serviceResolvesFromContainer(string $class): void
    {
        $this->assertInstanceOf($class, $this->app->make($class));
    }

    #[Test]
    public function tenantAliasResolvesToTheSameSingleton(): void
    {
        $this->assertSame($this->app->make(TenantContext::class), $this->app->make('tenant'));
    }
}
