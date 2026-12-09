<?php

namespace App\Services\Sms;

interface SmsGateway
{
    /**
     * Deliver a text message to the given E.164 phone number.
     */
    public function send(string $to, string $message): void;
}
