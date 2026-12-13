<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/** TB-15: plain-text notice to staff about a new appointment request (no owner, animal or reason in the body). */
class StaffAppointmentRequestMail extends Mailable
{
    public function __construct(
        public readonly string $service,
        public readonly string $when,
        public readonly string $source,
        public readonly string $url,
    ) {}

    public function build(): static
    {
        $body = implode("\n", [
            __('staff_notifications.request.line', ['service' => $this->service, 'when' => $this->when, 'source' => __('staff_notifications.source.'.$this->source)]),
            __('staff_notifications.request.action', ['url' => $this->url]),
        ]);

        return $this->subject(__('staff_notifications.request.subject'))->text('mail.plain', ['body' => $body]);
    }
}
