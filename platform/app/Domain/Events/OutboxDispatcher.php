<?php

namespace App\Domain\Events;

use App\Models\OutboxEvent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Obrada outbox reda: pending (i failed sa manje od 3 pokušaja) događaji
 * šalju se Laravel listenerima po event_type. Bez nijednog listenera
 * događaj se označava kao obrađen. Greška listenera označava event
 * kao failed uz zapis o pokušaju i zadnjoj grešci (bez payload sadržaja).
 */
class OutboxDispatcher
{
    public const MAX_ATTEMPTS = 3;

    public function process(int $limit = 100): array
    {
        $events = OutboxEvent::withoutGlobalScopes()
            ->where(function ($query) {
                $query->where('status', 'pending')
                    ->orWhere(function ($query) {
                        $query->where('status', 'failed')
                            ->where('attempts', '<', self::MAX_ATTEMPTS);
                    });
            })
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $processed = 0;
        $failed = 0;

        foreach ($events as $event) {
            try {
                Event::dispatch($event->event_type, new DomainEvent(
                    $event->event_type,
                    $event->organization_id !== null ? (string) $event->organization_id : null,
                    $event->aggregate_type,
                    $event->aggregate_id,
                    $event->payload ?? [],
                    $event->occurred_at
                ));

                $event->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'last_error' => null,
                ]);
                $processed++;
            } catch (\Throwable $e) {
                $event->update([
                    'status' => 'failed',
                    'attempts' => (int) $event->attempts + 1,
                    'last_error' => Str::limit($e->getMessage(), 500),
                ]);
                $failed++;
            }
        }

        return ['processed' => $processed, 'failed' => $failed];
    }
}
