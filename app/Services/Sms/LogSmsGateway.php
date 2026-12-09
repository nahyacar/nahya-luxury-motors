<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): void
    {
        Log::info('SMS message (log driver)', [
            'to' => $to,
            'message' => $message,
        ]);
    }
}
