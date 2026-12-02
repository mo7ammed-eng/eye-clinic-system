<?php

namespace Tests\Feature;

use App\Models\BookingVerification;
use App\Models\FeatureFlag;
use App\Models\Patient;
use App\Services\BookingTokenService;
use App\Services\Otp\OtpDeliveryProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingOtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FeatureFlag::create(['key' => 'public_booking', 'name' => 'Public Booking', 'enabled' => true]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'channel' => 'phone',
            'full_name' => 'Test User',
            'phone' => '09120000000',
            'email' => null,
            'date_of_birth' => '2000-01-01',
            'gender' => 'male',
        ], $overrides);
    }

    private function bindProvider(OtpDeliveryProvider $provider): void
    {
        $this->app->instance(OtpDeliveryProvider::class, $provider);
    }

    private function requestOtp(array $payload): TestResponse
    {
        return $this->postJson('/api/v1/public/booking/request-otp', $payload);
    }

    public function test_request_otp_does_not_leak_code_or_existence(): void
    {
        $provider = new class implements OtpDeliveryProvider
        {
            public bool $sent = false;

            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $c, string $d, string $code): void
            {
                $this->sent = true;
            }
        };
        $this->bindProvider($provider);
        Log::spy();

        $res = $this->requestOtp($this->payload());
        $res->assertOk();
        $res->assertJsonMissingPath('code');
        $res->assertJsonMissingPath('otp');
        $this->assertStringNotContainsString('123456', $res->getContent());
        $this->assertSame('If the details are valid, a verification code will be sent.', $res->json('message'));

        $v = BookingVerification::firstOrFail();
        $this->assertNotSame('123456', $v->code_hash);
        $this->assertTrue(strlen($v->code_hash) > 20);
        $this->assertDatabaseMissing('booking_verifications', ['code_hash' => '123456']);

        Log::shouldNotHaveReceived('info', fn ($m, $ctx = []) => str_contains(json_encode([$m, $ctx]), '123456'));
    }

    public function test_null_provider_does_not_create_usable_verification(): void
    {
        config(['services.booking_otp.provider' => 'null']);
        $res = $this->requestOtp($this->payload());
        $res->assertOk()->assertJson(['message' => 'If the details are valid, a verification code will be sent.']);
        $this->assertDatabaseCount('booking_verifications', 0);

        $verify = $this->postJson('/api/v1/public/booking/verify-otp', $this->payload() + ['code' => '123456']);
        $verify->assertStatus(422);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_failed_delivery_invalidates_verification_and_returns_generic(): void
    {
        $provider = new class implements OtpDeliveryProvider
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $c, string $d, string $code): void
            {
                throw new \RuntimeException('boom '.$code);
            }
        };
        $this->bindProvider($provider);

        $res = $this->requestOtp($this->payload());
        $res->assertOk()->assertJson(['message' => 'If the details are valid, a verification code will be sent.']);
        $res->assertJsonMissingPath('error');
        $this->assertStringNotContainsString('boom', $res->getContent());

        $v = BookingVerification::firstOrFail();
        $this->assertNotNull($v->used_at);
        $this->assertTrue($v->expires_at->isPast() || $v->expires_at->equalTo(now()));

        $verify = $this->postJson('/api/v1/public/booking/verify-otp', $this->payload() + ['code' => '000000']);
        $verify->assertStatus(422);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_expired_otp_cannot_be_verified(): void
    {
        $destHash = hash('sha256', 'phone|09120000000|'.config('app.key'));
        $payload = $this->payload();
        BookingVerification::create([
            'channel' => 'phone', 'destination_hash' => $destHash, 'code_hash' => Hash::make('123456'),
            'payload_hash' => hash('sha256', json_encode(['channel' => 'phone', 'full_name' => 'test user', 'phone' => '09120000000', 'email' => null, 'date_of_birth' => '2000-01-01', 'gender' => 'male'], JSON_UNESCAPED_UNICODE)),
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->subMinute(), 'last_sent_at' => now()->subMinutes(2),
        ]);
        $res = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '123456']);
        $res->assertStatus(422)->assertJson(['message' => 'Invalid or expired verification code']);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_otp_cannot_be_reused(): void
    {
        $destHash = hash('sha256', 'phone|09120000000|'.config('app.key'));
        $payload = $this->payload();
        BookingVerification::create([
            'channel' => 'phone', 'destination_hash' => $destHash, 'code_hash' => Hash::make('123456'),
            'payload_hash' => hash('sha256', json_encode(['channel' => 'phone', 'full_name' => 'test user', 'phone' => '09120000000', 'email' => null, 'date_of_birth' => '2000-01-01', 'gender' => 'male'], JSON_UNESCAPED_UNICODE)),
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->addMinutes(10), 'last_sent_at' => now(),
        ]);
        $ok = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '123456']);
        $ok->assertCreated()->assertJsonStructure(['booking_token', 'expires_in_minutes']);
        $second = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '123456']);
        $second->assertStatus(422);
        $this->assertDatabaseCount('patients', 1);
    }

    public function test_attempt_limit_is_enforced_and_invalidates(): void
    {
        $destHash = hash('sha256', 'phone|09120000000|'.config('app.key'));
        $payload = $this->payload();
        $v = BookingVerification::create([
            'channel' => 'phone', 'destination_hash' => $destHash, 'code_hash' => Hash::make('123456'),
            'payload_hash' => hash('sha256', json_encode(['channel' => 'phone', 'full_name' => 'test user', 'phone' => '09120000000', 'email' => null, 'date_of_birth' => '2000-01-01', 'gender' => 'male'], JSON_UNESCAPED_UNICODE)),
            'attempts' => 4, 'max_attempts' => 5, 'expires_at' => now()->addMinutes(10), 'last_sent_at' => now(),
        ]);
        $bad = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '000000']);
        $bad->assertStatus(422);
        $v->refresh();
        $this->assertEquals(5, $v->attempts);
        $this->assertNotNull($v->used_at);

        $again = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '123456']);
        $again->assertStatus(422);
    }

    public function test_payload_binding_prevents_token_issuance_for_different_identity(): void
    {
        $destHash = hash('sha256', 'phone|09120000000|'.config('app.key'));
        $payload = $this->payload();
        BookingVerification::create([
            'channel' => 'phone', 'destination_hash' => $destHash, 'code_hash' => Hash::make('123456'),
            'payload_hash' => hash('sha256', json_encode(['channel' => 'phone', 'full_name' => 'test user', 'phone' => '09120000000', 'email' => null, 'date_of_birth' => '2000-01-01', 'gender' => 'male'], JSON_UNESCAPED_UNICODE)),
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->addMinutes(10), 'last_sent_at' => now(),
        ]);
        $badPayload = $payload;
        $badPayload['date_of_birth'] = '2000-01-02';
        $res = $this->postJson('/api/v1/public/booking/verify-otp', $badPayload + ['code' => '123456']);
        $res->assertStatus(422)->assertJson(['message' => 'Invalid or expired verification code']);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_booking_token_cannot_be_replayed_for_different_phone_or_patient(): void
    {
        $patient = Patient::create(['medical_record_number' => 'MRN-000001', 'full_name' => 'A', 'phone' => '09120000000', 'date_of_birth' => '2000-01-01']);
        $token = BookingTokenService::issue($patient->id, $patient->phone);
        $this->assertNull(BookingTokenService::verifyWithoutPatient($token, '09999999999'));
        $this->assertFalse(BookingTokenService::verify($token, $patient->id, '09999999999'));
        $this->assertFalse(BookingTokenService::verify($token, $patient->id + 1, $patient->phone));
    }

    public function test_resend_cooldown_returns_generic_without_creating_new_verification(): void
    {
        $provider = new class implements OtpDeliveryProvider
        {
            public int $sent = 0;

            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $c, string $d, string $code): void
            {
                $this->sent++;
            }
        };
        $this->bindProvider($provider);
        $payload = $this->payload();
        $first = $this->requestOtp($payload);
        $first->assertOk();
        $this->assertDatabaseCount('booking_verifications', 1);
        $second = $this->requestOtp($payload);
        $second->assertOk()->assertJson(['message' => 'If the details are valid, a verification code will be sent.']);
        $this->assertDatabaseCount('booking_verifications', 1);
    }
}
