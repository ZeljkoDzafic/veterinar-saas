<?php

namespace Tests\Feature\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    public function testEveryScheduledCommandExists(): void
    {
        $registered = array_keys(Artisan::all());

        foreach (app(Schedule::class)->events() as $event) {
            preg_match('/artisan[\'"]?\s+([a-z:\-]+)/', (string) $event->command, $m);
            $this->assertNotEmpty($m, 'Cannot parse scheduled command: '.$event->command);
            $this->assertContains($m[1], $registered, "Scheduled command {$m[1]} is not registered");
        }
    }

    public function testHousekeepingCommandsAreScheduled(): void
    {
        $commands = collect(app(Schedule::class)->events())->map(fn ($e) => (string) $e->command)->implode("\n");

        foreach (['emergency:cleanup', 'inventory:check-stock', 'fiscalization:retry-failed', 'outbox:dispatch'] as $name) {
            $this->assertStringContainsString($name, $commands);
        }
    }

    public function testFiscalizationRetryNeverDispatchesWhenDisabled(): void
    {
        config(['fiscalization.jurisdictions' => []]);
        Queue::fake();

        $this->artisan('fiscalization:retry-failed')->assertSuccessful();

        Queue::assertNothingPushed();
    }
}
