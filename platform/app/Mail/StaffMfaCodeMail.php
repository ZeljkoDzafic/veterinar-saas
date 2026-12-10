<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/**
 * Staff login code. Plain text, short-lived. Never log or persist the rendered message
 * (MAIL_MAILER=log would write the code into the application log: use mailpit/SMTP).
 */
class StaffMfaCodeMail extends Mailable
{
    public function __construct(public string $code, public int $ttlMinutes) {}

    public function build(): static
    {
        return $this->subject('Moj Veterinar: kod za prijavu')
            ->text('mail.plain', ['body' => "Vaš kod za prijavu je {$this->code}.\nVaži {$this->ttlMinutes} minuta. Ako se niste prijavljivali, odmah promijenite lozinku."]);
    }
}
