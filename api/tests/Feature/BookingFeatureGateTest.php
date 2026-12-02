<?php

namespace Tests\Feature;

use App\Models\BookingVerification;
use App\Models\ClinicSchedule;
use App\Models\FeatureFlag;
use App\Services\Otp\OtpDeliveryProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BookingFeatureGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_endpoints_are_disabled_when_public_booking_flag_is_off(): void
    {
        $responses = [
            $this->getJson('/api/v1/appointments/availability?date='.now()->toDateString()),
            $this->postJson('/api/v1/public/booking/request-otp', $this->otpPayload()),
            $this->postJson('/api/v1/public/booking/verify-otp', $this->otpPayload() + ['code' => '123456']),
            $this->postJson('/api/v1/appointments/public', ['booking_token' => 'missing']),
        ];

        foreach ($responses as $response) {
            $response->assertStatus(403)->assertJsonPath('error_code', 'feature_disabled');
        }
    }

    public function test_booking_endpoints_keep_original_statuses_when_flag_is_on(): void
    {
        FeatureFlag::create(['key' => 'public_booking', 'name' => 'Public Booking', 'enabled' => true]);
        $this->createSchedule();
        $this->app->instance(OtpDeliveryProvider::class, new class implements OtpDeliveryProvider
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $channel, string $destination, string $code): void {}
        });

        $this->getJson('/api/v1/appointments/availability?date='.now()->toDateString())->assertOk();
        $this->postJson('/api/v1/public/booking/request-otp', $this->otpPayload())->assertOk();

        BookingVerification::latest()->firstOrFail()->update([
            'code_hash' => Hash::make('123456'),
        ]);

        $verification = $this->postJson('/api/v1/public/booking/verify-otp', $this->otpPayload() + ['code' => '123456'])
            ->assertCreated()
            ->json();

        $this->postJson('/api/v1/appointments/public', [
            'booking_token' => $verification['booking_token'],
            'phone' => '09120000000',
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '09:00',
            'reason' => 'Feature gate verification',
        ])->assertCreated();
    }

    private function otpPayload(): array
    {
        return [
            'channel' => 'phone',
            'full_name' => 'Booking Gate User',
            'phone' => '09120000000',
            'email' => null,
            'date_of_birth' => '2000-01-01',
            'gender' => 'male',
        ];
    }

    private function createSchedule(): void
    {
        ClinicSchedule::create([
            'day_of_week' => now()->dayOfWeek,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'slot_duration_minutes' => 20,
            'capacity_per_slot' => 1,
            'is_active' => true,
        ]);
    }
}
