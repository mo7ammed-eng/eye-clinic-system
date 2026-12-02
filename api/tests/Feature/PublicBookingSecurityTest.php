<?php

namespace Tests\Feature;

use App\Models\BookingVerification;
use App\Models\FeatureFlag;
use App\Models\Patient;
use App\Services\BookingTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicBookingSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FeatureFlag::create(['key' => 'public_booking', 'name' => 'Public Booking', 'enabled' => true]);
    }

    public function test_legacy_public_patient_endpoint_is_not_available(): void
    {
        $res = $this->postJson('/api/v1/public/patients', [
            'full_name' => 'A B', 'phone' => '123', 'date_of_birth' => '2000-01-01',
        ]);
        $res->assertStatus(404);
    }

    public function test_request_otp_returns_generic_message_without_provider_and_creates_no_usable_verification(): void
    {
        $res = $this->postJson('/api/v1/public/booking/request-otp', [
            'channel' => 'phone', 'full_name' => 'Test User', 'phone' => '09120000000', 'date_of_birth' => '2000-01-01',
        ]);
        $res->assertOk()->assertJson(['message' => 'If the details are valid, a verification code will be sent.']);
        $res->assertJsonMissingPath('code');
        $res->assertJsonMissingPath('booking_token');
        $this->assertDatabaseCount('booking_verifications', 0);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_verify_otp_requires_matching_payload_and_creates_booking_token(): void
    {
        $payload = ['channel' => 'phone', 'full_name' => 'Test User', 'phone' => '09120000000', 'date_of_birth' => '2000-01-01', 'gender' => 'male'];
        $destHash = hash('sha256', 'phone|09120000000|'.config('app.key'));
        $payloadHash = hash('sha256', json_encode([
            'channel' => 'phone', 'full_name' => 'test user', 'phone' => '09120000000', 'email' => null, 'date_of_birth' => '2000-01-01', 'gender' => 'male',
        ]));
        BookingVerification::create([
            'channel' => 'phone', 'destination_hash' => $destHash, 'code_hash' => Hash::make('123456'), 'payload_hash' => $payloadHash,
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->addMinutes(10), 'last_sent_at' => now(),
        ]);

        $bad = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '000000']);
        $bad->assertStatus(422);

        $destHash2 = hash('sha256', 'phone|09120000001|'.config('app.key'));
        $payload2 = ['channel' => 'phone', 'full_name' => 'Test User 2', 'phone' => '09120000001', 'date_of_birth' => '2000-01-01', 'gender' => 'male'];
        $payloadHash2 = hash('sha256', json_encode([
            'channel' => 'phone', 'full_name' => 'test user 2', 'phone' => '09120000001', 'email' => null, 'date_of_birth' => '2000-01-01', 'gender' => 'male',
        ]));
        BookingVerification::create([
            'channel' => 'phone', 'destination_hash' => $destHash2, 'code_hash' => Hash::make('654321'), 'payload_hash' => $payloadHash2,
            'attempts' => 0, 'max_attempts' => 5, 'expires_at' => now()->addMinutes(10), 'last_sent_at' => now(),
        ]);
        $ok = $this->postJson('/api/v1/public/booking/verify-otp', $payload2 + ['code' => '654321']);
        $ok->assertCreated()->assertJsonStructure(['booking_token', 'expires_in_minutes']);
        $patient = Patient::where('phone', '09120000001')->firstOrFail();
        $this->assertTrue(BookingTokenService::verify($ok->json('booking_token'), $patient->id, '09120000001'));
    }

    public function test_booking_otp_request_responses_are_identical_for_registered_and_unregistered_phones(): void
    {
        Patient::create([
            'medical_record_number' => 'MRN-SEC-001',
            'full_name' => 'Sensitive Name',
            'date_of_birth' => '1990-01-01',
            'phone' => '09120000030',
        ]);

        $registered = $this->postJson('/api/v1/public/booking/request-otp', [
            'channel' => 'phone', 'full_name' => 'Sensitive Name', 'phone' => '09120000030', 'date_of_birth' => '1990-01-01',
        ]);
        $unregistered = $this->postJson('/api/v1/public/booking/request-otp', [
            'channel' => 'phone', 'full_name' => 'Other Person', 'phone' => '09120000031', 'date_of_birth' => '1990-01-01',
        ]);

        $expected = ['message' => 'If the details are valid, a verification code will be sent.', 'expires_in_minutes' => 10];
        $registered->assertOk()->assertExactJson($expected);
        $unregistered->assertOk()->assertExactJson($expected);
        $this->assertSame($registered->json(), $unregistered->json());
    }

    public function test_public_appointment_rejects_patient_id(): void
    {
        $patient = Patient::create([
            'medical_record_number' => 'MRN-SEC-002',
            'full_name' => 'Sensitive Name',
            'date_of_birth' => '1990-01-01',
            'phone' => '09120000032',
        ]);

        $response = $this->postJson('/api/v1/appointments/public', [
            'appointment_date' => now()->addDays(2)->toDateString(),
            'appointment_time' => '09:00',
            'phone' => $patient->phone,
            'booking_token' => BookingTokenService::issue($patient->id, $patient->phone),
            'patient_id' => $patient->id,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('patient_id');
    }

    public function test_public_appointment_receipt_omits_patient_identity_and_reason(): void
    {
        $patient = Patient::create([
            'medical_record_number' => 'MRN-SEC-003',
            'full_name' => 'Sensitive Name',
            'date_of_birth' => '1990-01-01',
            'phone' => '09120000033',
        ]);

        $response = $this->postJson('/api/v1/appointments/public', [
            'appointment_date' => now()->addDays(2)->toDateString(),
            'appointment_time' => '09:00',
            'phone' => $patient->phone,
            'booking_token' => BookingTokenService::issue($patient->id, $patient->phone),
            'reason' => 'Secret diagnosis',
        ]);

        $response->assertCreated()->assertJsonStructure(['id', 'appointment_date', 'appointment_time']);
        $response->assertJsonMissingPath('patient');
        $response->assertJsonMissingPath('reason');
        $response->assertJsonMissingPath('patient_id');
        $response->assertJsonMissingPath('booking_token');
        $this->assertStringNotContainsString('Sensitive Name', json_encode($response->json()));
        $this->assertStringNotContainsString('Secret diagnosis', json_encode($response->json()));
    }
}
