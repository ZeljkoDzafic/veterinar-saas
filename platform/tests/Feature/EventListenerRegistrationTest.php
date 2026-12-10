<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Laravel auto-discovers listeners; registering the same listener explicitly as
 * well makes it run twice. This guards against that for every registered event.
 */
class EventListenerRegistrationTest extends TestCase
{
    #[Test]
    public function noEventHasTheSameListenerRegisteredTwice(): void
    {
        $dispatcher = Event::getFacadeRoot();
        $listeners = (fn () => $this->listeners)->call($dispatcher);

        foreach ($listeners as $event => $registered) {
            $keys = [];
            foreach ($registered as $listener) {
                if (is_string($listener)) {
                    $keys[] = $listener;
                }
            }
            $this->assertSame(
                $keys,
                array_values(array_unique($keys)),
                "Duplicate listener registration for event {$event}"
            );
        }
    }

    #[Test]
    public function applicationListenersAreNotDoubleDiscovered(): void
    {
        $dir = app_path('Listeners');
        if (! is_dir($dir)) {
            $this->assertDirectoryDoesNotExist($dir, 'No app/Listeners directory; nothing can be double-registered.');

            return;
        }

        // Once listeners exist, bootstrap/app.php must either rely on discovery only
        // or call withEvents(discover: false) and register explicitly.
        $this->fail('Listeners were added: choose discovery or explicit registration (withEvents(discover: false)).');
    }
}
