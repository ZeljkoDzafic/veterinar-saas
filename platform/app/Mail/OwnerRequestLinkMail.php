<?php

namespace App\Mail;

use App\Models\OwnerAccountRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Plain-text e-pošta sa jednokratnim potpisanim linkom za potvrdu zahtjeva vlasnika. Link nikad
 * ne ide u log (AGENTS.md pravilo 7); poruka ne sadrži nikakve podatke o životinji.
 */
class OwnerRequestLinkMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $kind, public string $url, public ?string $date = null) {}

    public function build(): static
    {
        $key = match ($this->kind) {
            OwnerAccountRequest::KIND_DELETE => 'delete',
            OwnerAccountRequest::KIND_EXPORT => 'export',
            default => 'cancel',
        };

        return $this->subject(__('privacy.mail_subject_'.$key))
            ->text('mail.plain', ['body' => __('privacy.mail_body_'.$key, [
                'url' => $this->url,
                'hours' => config('privacy.request_link_ttl_hours'),
                'days' => config('privacy.deletion_grace_days'),
                'date' => $this->date,
            ])]);
    }
}
