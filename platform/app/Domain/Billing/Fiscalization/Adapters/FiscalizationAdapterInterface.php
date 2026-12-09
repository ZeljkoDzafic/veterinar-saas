<?php

namespace App\Domain\Billing\Fiscalization\Adapters;

interface FiscalizationAdapterInterface
{
    public function fiscalize(array $payload): array;

    public function refund(array $payload): array;

    public function void(array $payload): array;

    public function checkStatus(string $fiscalNumber): array;
}
