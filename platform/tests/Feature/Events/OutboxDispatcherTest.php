<?php

namespace Tests\Feature\Events;

use App\Domain\Events\DomainEvent;
use App\Domain\Events\OutboxDispatcher;
use App\Domain\Events\OutboxEventRecorder;
use App\Models\Organization;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OutboxDispatcherTest extends TestCase
{
    protected OutboxDispatcher $dispatcher;

    protected OutboxEventRecorder $recorder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dispatcher = app(OutboxDispatcher::class);
        $this->recorder = app(OutboxEventRecorder::class);
    }

    #[Test]
    public function pendingEventsAreProcessedAndListenersReceiveDomainEvent(): void
    {
        $org = Organization::forceCreate(['name' => 'A', 'slug' => 'dispatch-a', 'status' => 'active']);

        $received = [];
        Event::listen('test.dispatcher.ok', function (DomainEvent $event) use (&$received) {
            $received[] = $event;
        });

        $event = $this->recorder->record((string) $org->id, 'test.dispatcher.ok', 'TestAggregate', 7, ['foo' => 'bar']);
        $this->recorder->record((string) $org->id, 'test.dispatcher.no_listener', 'TestAggregate', 8, []);

        $result = $this->dispatcher->process();

        $this->assertSame(['processed' => 2, 'failed' => 0], $result);
        $this->assertCount(1, $received);
        $this->assertSame('bar', $received[0]->payload['foo']);
        $this->assertSame('7', $received[0]->aggregateId);

        $this->assertSame('processed', $event->fresh()->status);
        $this->assertNotNull($event->fresh()->processed_at);
    }

    #[Test]
    public function failingListenerMarksEventFailedAndRetrySucceeds(): void
    {
        $shouldFail = true;
        Event::listen('test.dispatcher.flaky', function () use (&$shouldFail) {
            if ($shouldFail) {
                throw new \RuntimeException('Privremeni kvar potrošača');
            }
        });

        $event = $this->recorder->record(null, 'test.dispatcher.flaky', 'TestAggregate', 9, []);

        $first = $this->dispatcher->process();
        $this->assertSame(['processed' => 0, 'failed' => 1], $first);

        $failed = $event->fresh();
        $this->assertSame('failed', $failed->status);
        $this->assertSame(1, (int) $failed->attempts);
        $this->assertStringContainsString('Privremeni kvar', (string) $failed->last_error);

        $shouldFail = false;
        $second = $this->dispatcher->process();
        $this->assertSame(['processed' => 1, 'failed' => 0], $second);
        $this->assertSame('processed', $event->fresh()->status);

        // Treći poziv nema šta raditi.
        $this->assertSame(['processed' => 0, 'failed' => 0], $this->dispatcher->process());
    }

    #[Test]
    public function eventsBeyondMaxAttemptsAreNotRetried(): void
    {
        $event = $this->recorder->record(null, 'test.dispatcher.dead', 'TestAggregate', 10, []);
        $event->update(['status' => 'failed', 'attempts' => OutboxDispatcher::MAX_ATTEMPTS]);

        Event::listen('test.dispatcher.dead', function () {
            throw new \RuntimeException('Uvijek pada');
        });

        $result = $this->dispatcher->process();

        $this->assertSame(['processed' => 0, 'failed' => 0], $result);
        $this->assertSame('failed', $event->fresh()->status);
        $this->assertSame(OutboxDispatcher::MAX_ATTEMPTS, (int) $event->fresh()->attempts);
    }
}
