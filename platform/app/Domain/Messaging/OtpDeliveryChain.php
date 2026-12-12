<?php

namespace App\Domain\Messaging;

use App\Models\Owner;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\SystemContext;

/**
 * Delivers a portal login code over the OTP cascade (OTP_CHANNEL_ORDER, default Telegram, Viber, WhatsApp,
 * SMS, e-mail; SMS and e-mail are optional and off unless their flags are on). Runs from the queue job, so
 * the response to the owner never depends on (or reveals) what happened here.
 *
 * Audit: channel key and owner id only. Never the phone number, the code, an address or a chat id.
 * Nothing reachable is not an error for the caller: the answer to "send code" is generic either way;
 * a first-time owner without a linked chat gets the practice's link/QR at reception (ADR-0019).
 */
final class OtpDeliveryChain
{
    public function __construct(private readonly ChannelDispatcher $dispatcher, private readonly AuditLogger $audit) {}

    /** @param list<int|string> $ownerIds */
    public function deliver(array $ownerIds, string $code): DeliveryResult
    {
        return SystemContext::run(function () use ($ownerIds, $code): DeliveryResult {
            /** @var list<Owner> $owners */
            $owners = Owner::withoutGlobalScopes()
                ->whereIn('id', $ownerIds)->where('is_active', true)->whereNull('anonymized_at')->whereNull('deleted_at')
                ->orderBy('id')->get()->all();
            if ($owners === []) {
                return new DeliveryResult(null, null, []);
            }

            $result = $this->dispatcher->deliver($owners, Purpose::Otp, fn (Owner $owner) => $this->message($owner, $code));
            $this->record($owners[0], $result);

            return $result;
        });
    }

    private function message(Owner $owner, string $code): OutboundMessage
    {
        $locale = $owner->preferred_language ?: (string) config('app.locale');

        return new OutboundMessage(
            Purpose::Otp,
            (string) __('messaging.otp.text', ['code' => $code], $locale),
            (string) __('messaging.otp.subject', [], $locale),
            $locale,
            [$code],
        );
    }

    private function record(Owner $first, DeliveryResult $result): void
    {
        if ($result->delivered()) {
            $this->audit->record('portal.otp_sent', $result->owner, ['owner_id' => $result->owner?->id, 'channel' => $result->channel], organizationId: $result->owner?->organization_id, entityType: 'portal');

            return;
        }
        $event = $result->noChannel() ? 'portal.otp_undeliverable' : 'portal.otp_delivery_failed';
        $this->audit->record($event, $first, [
            'owner_id' => $first->id,
            'channels_tried' => array_column($result->attempts, 'channel'),
        ], organizationId: $first->organization_id, entityType: 'portal');
    }
}
