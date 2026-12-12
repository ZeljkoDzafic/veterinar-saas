<?php

namespace App\Domain\Messaging;

use App\Models\Owner;
use Closure;
use Throwable;

/**
 * The channel cascade (ADR-0019). For a purpose it walks the configured order and picks, per channel, the
 * first owner row for which ALL hold: the platform channel is available (flag + credentials), the owner's
 * practice has not switched it off, the owner's consent permits it, and the owner is reachable on it
 * (linked chat / phone / e-mail). A failing send falls through to the next channel. Nothing reachable =
 * an empty result; the caller answers generically.
 */
final class ChannelDispatcher
{
    public function __construct(private readonly ChannelRegistry $registry, private readonly ChannelSettings $settings) {}

    /**
     * @param  list<Owner>  $owners  rows of the same person (e.g. one phone number across practices)
     * @return list<array{channel: MessageChannel, address: string, owner: Owner}> in cascade order, one per channel
     */
    public function candidates(array $owners, Purpose $purpose): array
    {
        $out = [];
        foreach ($this->registry->order($purpose) as $key) {
            $channel = $this->registry->get($key);
            if (! $channel->available($purpose)) {
                continue;
            }
            foreach ($owners as $owner) {
                if (! $this->settings->enabledFor((int) $owner->organization_id, $key) || ! ChannelConsent::allows($owner, $key, $purpose)) {
                    continue;
                }
                $address = $channel->addressFor($owner);
                if ($address !== null && $address !== '') {
                    $out[] = ['channel' => $channel, 'address' => $address, 'owner' => $owner];
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * @param  list<Owner>  $owners
     * @param  Closure(Owner, string): OutboundMessage  $build  message for this owner and channel key
     * @param  (Closure(string, Owner, ?Throwable): void)|null  $onAttempt  called after every attempt (channel key, owner, error)
     */
    public function deliver(array $owners, Purpose $purpose, Closure $build, ?Closure $onAttempt = null): DeliveryResult
    {
        $attempts = [];
        foreach ($this->candidates($owners, $purpose) as $candidate) {
            $key = $candidate['channel']->key();
            $owner = $candidate['owner'];
            try {
                $candidate['channel']->send($candidate['address'], $build($owner, $key), $owner);
            } catch (Throwable $e) {
                $attempts[] = ['channel' => $key, 'ok' => false, 'error' => class_basename($e)];
                if ($onAttempt !== null) {
                    $onAttempt($key, $owner, $e);
                }

                continue; // cascade: next channel
            }
            $attempts[] = ['channel' => $key, 'ok' => true, 'error' => null];
            if ($onAttempt !== null) {
                $onAttempt($key, $owner, null);
            }

            return new DeliveryResult($key, $owner, $attempts);
        }

        return new DeliveryResult(null, null, $attempts);
    }
}
