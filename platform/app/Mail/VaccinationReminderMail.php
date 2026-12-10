<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/**
 * Plain-text vaccination reminder e-mail. The body is built by SendVaccinationReminder::buildMessage().
 */
class VaccinationReminderMail extends Mailable
{
    /**
     * @param  array{title: string, body: string, data?: array<string, mixed>}  $message
     */
    public function __construct(public array $message) {}

    public function build(): static
    {
        return $this->subject($this->message['title'])
            ->text('mail.plain', ['body' => $this->message['body']]);
    }
}
