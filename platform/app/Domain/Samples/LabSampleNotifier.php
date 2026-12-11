<?php

namespace App\Domain\Samples;

use App\Domain\Events\OutboxEventRecorder;
use App\Domain\Push\PushSender;
use App\Models\LabSample;
use App\Models\Notification;
use App\Models\Owner;
use App\Models\OwnerDevice;

/**
 * Obavjestava vlasniku kad je nalaz uzorka spreman (status gotov I veterinar ga je oslobodio).
 * U-aplikaciji obavjestenje je servisna poruka (ne marketing); push ide samo uz PUSH_ENABLED i
 * ako vlasnik nije iskljucio `preferences.notify_push`. Sadrzaj ima samo identifikatore.
 */
class LabSampleNotifier
{
    public const TYPE = 'lab_sample.result_ready';

    public function __construct(private readonly OutboxEventRecorder $outbox, private readonly PushSender $push) {}

    public function notifyIfReady(LabSample $sample): bool
    {
        if ($sample->status !== 'completed' || ! $sample->released_to_owner || $sample->owner_notified_at !== null) {
            return false;
        }

        /** @var Owner|null $owner */
        $owner = Owner::query()->find($sample->owner_id);
        if ($owner === null) {
            return false;
        }

        $data = ['sample_id' => $sample->id, 'sample_code' => $sample->sample_code];

        Notification::create([
            'organization_id' => $sample->organization_id,
            'type' => self::TYPE,
            'notifiable_type' => Owner::class,
            'notifiable_id' => $owner->id,
            'data' => $data,
            'channel' => 'database',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $this->outbox->record((string) $sample->organization_id, self::TYPE, LabSample::class, $sample->id, $data + ['owner_id' => $owner->id]);

        if (config('push.enabled') === true && ($owner->preferences['notify_push'] ?? true) !== false) {
            $title = __('owner_portal.notifications.lab_result_ready.title', [], $owner->preferred_language ?: config('app.locale'));
            $body = __('owner_portal.notifications.lab_result_ready.body', ['code' => $sample->sample_code], $owner->preferred_language ?: config('app.locale'));
            OwnerDevice::query()->where('owner_id', $owner->id)->get()->each(
                fn (OwnerDevice $d) => $this->push->send($d->token, $d->platform, $title, $body, $data)
            );
        }

        $sample->forceFill(['owner_notified_at' => now()])->saveQuietly();

        return true;
    }
}
