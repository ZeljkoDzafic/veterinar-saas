<?php

namespace App\Domain\Messaging;

/** What a message is for. Decides which channels may carry it and which consent applies. */
enum Purpose: string
{
    case Otp = 'otp';
    case Reminder = 'reminder';
    /** Appointment confirmation (C-14): a service message, same consent rules as a reminder. */
    case Confirmation = 'confirmation';
    /** Waiting list offer of a freed slot (C-14): a service message, same consent rules as a reminder. */
    case Waitlist = 'waitlist';
}
