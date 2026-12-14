<?php

namespace App\Support\Tenancy;

use Closure;

/**
 * Izvrsava callback u RLS kontekstu JEDNE organizacije (TenantContext::runAs) i vraca prethodni kontekst, pa radi i kad je RLS FORCE.
 * Pozadinski fiskalni tokovi (outbox, komande) moraju raditi organizaciju po organizaciju.
 */
class RunsInOrganization
{
    public function __construct(private readonly TenantContext $tenant) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(int|string $organizationId, Closure $callback): mixed
    {
        return $this->tenant->runAs($organizationId, $callback);
    }
}
