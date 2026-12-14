<?php

namespace App\Mail;

use App\Support\MailRotation\Concerns\HasMailPriority;
use App\Support\MailRotation\MessagePriority;
use Illuminate\Mail\Mailable;

/**
 * Plain-text marketinška poruka ambulante (čestitka, poziv na kontrolu). Nikad klinički sadržaj:
 * samo ime ljubimca, ime ambulante i link za odjavu (AGENTS.md pravilo 7).
 */
class MarketingMail extends Mailable
{
    use HasMailPriority;

    public function __construct(public string $subjectLine, public string $body, public string $unsubscribeUrl) {}

    public function build(): static
    {
        $this->mailPriority(MessagePriority::Bulk);

        return $this->subject($this->subjectLine)
            ->withSymfonyMessage(function ($message) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$this->unsubscribeUrl.'>');
            })
            ->text('mail.plain', ['body' => $this->body]);
    }
}
