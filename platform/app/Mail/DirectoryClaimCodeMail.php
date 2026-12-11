<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

/**
 * Kod za provjeru zahtjeva za preuzimanje profila; šalje se na javni kontakt ustanove kao odgovor na
 * zahtjev. Transakcijska poruka, ne marketing. Kod nikad ne ide u log.
 */
class DirectoryClaimCodeMail extends Mailable
{
    public function __construct(public string $profileName, public string $code, public int $ttlMinutes) {}

    public function build(): static
    {
        return $this->subject(__('directory.mail.subject'))
            ->text('mail.plain', ['body' => __('directory.mail.body', ['name' => $this->profileName, 'code' => $this->code, 'minutes' => $this->ttlMinutes])]);
    }
}
