<?php

namespace App\Mail;

use App\Support\MailRotation\Concerns\HasMailPriority;
use App\Support\MailRotation\Concerns\RetriesWhenMailUnavailable;
use App\Support\MailRotation\MessagePriority;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Zahtjev ispitanika (pristup, ispravka, brisanje, prigovor) sa javne stranice /zahtjev-podataka, poslat na
 * LEGAL_PRIVACY_EMAIL. Ne čuva se u bazi (repo nema tabelu data_requests); poruka ne ide u log.
 */
class DataRequestMail extends Mailable implements ShouldQueue
{
    use HasMailPriority;
    use Queueable, SerializesModels;
    use RetriesWhenMailUnavailable;

    public function __construct(public string $kind, public string $name, public string $contact, public string $details) {}

    public function build(): static
    {
        $this->mailPriority(MessagePriority::Critical);

        return $this->subject('[zahtjev-podataka] '.$this->kind)
            ->replyTo($this->contact, $this->name)
            ->text('mail.plain', ['body' => "Vrsta zahtjeva: {$this->kind}\nIme: {$this->name}\nKontakt: {$this->contact}\n\n{$this->details}"]);
    }
}
