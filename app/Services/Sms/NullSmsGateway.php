<?php

namespace App\Services\Sms;

class NullSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): void
    {
        // SMS delivery is disabled.
    }
}
