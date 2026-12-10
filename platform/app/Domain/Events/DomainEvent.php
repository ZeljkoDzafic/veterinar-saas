<?php

namespace App\Domain\Events;

use Carbon\Carbon;

/**
 * Generički DTO domenskog događaja za Laravel event dispatcher.
 * Slušaoci se registruju po event_type stringu (npr. 'appointment.confirmed').
 */
class DomainEvent
{
    public function __construct(
        public string $eventType,
        public ?string $organizationId,
        public string $aggregateType,
        public ?string $aggregateId,
        public array $payload,
        public Carbon $occurredAt
    ) {}
}
