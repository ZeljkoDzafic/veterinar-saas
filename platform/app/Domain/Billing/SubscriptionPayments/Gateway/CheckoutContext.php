<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway;

class CheckoutContext
{
    public function __construct(
        public readonly string $successUrl,
        public readonly string $cancelUrl,
        public readonly string $callbackUrl,
        public readonly string $description,
        public readonly ?string $customerEmail = null,
        public readonly string $locale = 'bs',
    ) {}
}
