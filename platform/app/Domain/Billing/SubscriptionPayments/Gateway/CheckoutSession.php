<?php

namespace App\Domain\Billing\SubscriptionPayments\Gateway;

/**
 * Sta korisnik treba uraditi da plati: `instructions` (uplatnica/virman), `redirect` (GET na hostovanu stranicu) ili `form` (POST forma ka procesoru).
 */
class CheckoutSession
{
    public const INSTRUCTIONS = 'instructions';

    public const REDIRECT = 'redirect';

    public const FORM = 'form';

    /**
     * @param  array<string, string>  $fields  polja forme (type=form)
     * @param  array<string, string>  $instructions  oznaka => vrijednost (type=instructions)
     */
    public function __construct(
        public readonly string $type,
        public readonly ?string $url = null,
        public readonly array $fields = [],
        public readonly array $instructions = [],
        public readonly ?string $providerReference = null,
    ) {}
}
