<?php

namespace App\Services\Otp;

interface OtpDeliveryProvider
{
    public function isConfigured(): bool;
    public function send(string $channel, string $destination, string $code): void;
}