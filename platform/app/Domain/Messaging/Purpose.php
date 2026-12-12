<?php

namespace App\Domain\Messaging;

/** What a message is for. Decides which channels may carry it and which consent applies. */
enum Purpose: string
{
    case Otp = 'otp';
    case Reminder = 'reminder';
}
