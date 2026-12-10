<?php

namespace App\Domain\Events;

use App\Models\OutboxEvent;

/**
 * Snima domenski događaj u outbox tabelu. Pozivati unutar poslovne transakcije —
 * događaj i promjena potvrđuju se ili poništavaju zajedno.
 * Payload smije sadržavati samo identifikatore i mjerljive atribute
 * (bez kliničkog slobodnog teksta i koordinata vlasnika).
 */
class OutboxEventRecorder
{
    public function record(
        ?string $organizationId,
        string $eventType,
        string $aggregateType,
        int|string|null $aggregateId,
        array $payload = []
    ): OutboxEvent {
        return OutboxEvent::create([
            'organization_id' => $organizationId,
            'event_type' => $eventType,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId !== null ? (string) $aggregateId : null,
            'payload' => $payload,
            'status' => 'pending',
            'occurred_at' => now(),
        ]);
    }
}
