<?php

namespace App\Providers;

use App\Services\Otp\NullOtpDeliveryProvider;
use App\Services\Otp\OtpDeliveryProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OtpDeliveryProvider::class, function () {
            $provider = config('services.booking_otp.provider', 'null');
            return match ($provider) {
                default => new NullOtpDeliveryProvider(),
            };
        });
    }

    public function boot(): void
    {
    }
}