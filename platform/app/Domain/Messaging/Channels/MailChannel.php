<?php

namespace App\Domain\Messaging\Channels;

use App\Domain\Messaging\MessageChannel;
use App\Domain\Messaging\OutboundMessage;
use App\Domain\Messaging\Purpose;
use App\Mail\VaccinationReminderMail;
use App\Models\Owner;
use Illuminate\Support\Facades\Mail;

/**
 * E-mail: the optional last-resort channel for login codes (OTP_EMAIL_ENABLED) and the service channel for
 * reminders (REMINDER_EMAIL_ENABLED). The address is the one the practice stored for the owner.
 */
final class MailChannel implements MessageChannel
{
    public function key(): string
    {
        return 'mail';
    }

    public function available(Purpose $purpose): bool
    {
        return (bool) config('messaging.channels.mail.enabled_'.$purpose->value) === true;
    }

    public function addressFor(Owner $owner): ?string
    {
        return filled($owner->email) ? (string) $owner->email : null;
    }

    public function send(string $address, OutboundMessage $message, Owner $owner): void
    {
        Mail::to($address)->send(new VaccinationReminderMail(['title' => $message->subject, 'body' => $message->text]));
    }
}
