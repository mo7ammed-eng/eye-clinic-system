<?php

namespace App\Services\Otp;

use RuntimeException;

class NullOtpDeliveryProvider implements OtpDeliveryProvider
{
    public function isConfigured(): bool { return false; }

    public function send(string $channel, string $destination, string $code): void
    {
        throw new RuntimeException('OTP delivery provider is not configured.');
    }
}