<?php

namespace App\Support\Sms;

class SmsNotConfiguredException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('SMS provider is not configured; message not sent.');
    }
}
