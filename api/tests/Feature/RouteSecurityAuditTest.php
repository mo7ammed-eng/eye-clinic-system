<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\BookingVerification;
use App\Models\ClinicSchedule;
use App\Models\FeatureFlag;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\Otp\OtpDeliveryProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RouteSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        FeatureFlag::create(['key' => 'public_booking', 'name' => 'Public Booking', 'enabled' => true]);
    }

    protected function seedRoles(): void
    {
        Role::firstOrCreate(['name' => 'doctor'], ['label' => 'Doctor']);
        Role::firstOrCreate(['name' => 'receptionist'], ['label' => 'Receptionist']);
    }

    protected function makeUser(string $role, string $email): User
    {
        $this->seedRoles();
        $u = User::create(['name' => ucfirst($role), 'email' => $email, 'password' => Hash::make('password'), 'is_active' => true]);
        $u->roles()->attach(Role::where('name', $role)->first());

        return $u;
    }

    protected function schedule(): void
    {
        ClinicSchedule::create(['day_of_week' => now()->dayOfWeek, 'start_time' => '09:00', 'end_time' => '12:00', 'slot_duration_minutes' => 20, 'capacity_per_slot' => 1, 'is_active' => true]);
    }

    public function test_public_endpoints_have_rate_limiting_middleware(): void
    {
        $routes = app('router')->getRoutes();
        $has = fn ($uri, $method, $needle) => collect($routes)->contains(fn ($r) => str_contains($r->uri(), $uri) && in_array($method, $r->methods()) && collect($r->gatherMiddleware())->contains(fn ($m) => str_contains($m, $needle)));
        $this->assertTrue($has('api/v1/auth/login', 'POST', 'throttle:10,1'));
        $this->assertTrue($has('api/v1/appointments/public', 'POST', 'throttle:20,1'));
        $this->assertTrue($has('api/v1/public/booking/request-otp', 'POST', 'throttle:5,1'));
        $this->assertTrue($has('api/v1/public/booking/verify-otp', 'POST', 'throttle:10,1'));
        $this->assertTrue($has('api/v1/appointments/availability', 'GET', 'throttle:60,1'));
    }

    public function test_public_appointment_creation_forces_pending_online_and_ignores_status(): void
    {
        $this->schedule();
        $payload = ['channel' => 'phone', 'full_name' => 'P1', 'phone' => '0501', 'date_of_birth' => '1990-01-01'];
        $this->app->instance(OtpDeliveryProvider::class, new class implements OtpDeliveryProvider
        {
            public function isConfigured(): bool
            {
                return true;
            }

            public function send(string $c, string $d, string $code): void {}
        });
        $this->postJson('/api/v1/public/booking/request-otp', $payload)->assertOk();
        $v = BookingVerification::latest()->first();
        $v->update(['code_hash' => Hash::make('123456')]);
        $booking = $this->postJson('/api/v1/public/booking/verify-otp', $payload + ['code' => '123456'])->assertCreated()->json();
        $res = $this->postJson('/api/v1/appointments/public', [
            'booking_token' => $booking['booking_token'],
            'phone' => '0501',
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '09:00',
            'status' => 'confirmed',
            'source' => 'reception',
            'reason' => 'test',
        ])->assertCreated();
        $this->assertSame('pending', $res->json('status'));
        $this->assertSame('online', $res->json('source'));
        $this->assertDatabaseHas('appointments', ['status' => 'pending', 'source' => 'online']);
    }

    public function test_encounter_creation_rejects_appointment_patient_mismatch(): void
    {
        $doctor = $this->makeUser('doctor', 'd@test.com');
        $p1 = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $p2 = Patient::create(['medical_record_number' => 'MRN-2', 'full_name' => 'P2', 'phone' => '2']);
        $appt = Appointment::create(['patient_id' => $p1->id, 'appointment_date' => now()->toDateString(), 'appointment_time' => '09:00:00', 'duration_minutes' => 20, 'status' => 'confirmed', 'source' => 'reception']);
        $this->actingAs($doctor)->postJson('/api/v1/encounters', [
            'patient_id' => $p2->id,
            'appointment_id' => $appt->id,
            'visited_at' => now()->toDateTimeString(),
            'diagnosis' => 'dx',
        ])->assertStatus(422);
    }

    public function test_queue_checkin_rejects_appointment_patient_mismatch(): void
    {
        $reception = $this->makeUser('receptionist', 'r@test.com');
        $p1 = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $p2 = Patient::create(['medical_record_number' => 'MRN-2', 'full_name' => 'P2', 'phone' => '2']);
        $appt = Appointment::create(['patient_id' => $p1->id, 'appointment_date' => now()->toDateString(), 'appointment_time' => '09:00:00', 'duration_minutes' => 20, 'status' => 'confirmed', 'source' => 'reception']);
        $this->actingAs($reception)->postJson('/api/v1/queue/check-in', [
            'patient_id' => $p2->id,
            'appointment_id' => $appt->id,
        ])->assertStatus(422);
    }

    public function test_sensitive_audit_fields_are_redacted_recursively(): void
    {
        $doctor = $this->makeUser('doctor', 'd2@test.com');
        $request = Request::create('/test', 'POST');
        $request->setUserResolver(fn () => $doctor);
        AuditService::log($request, 'test.action', null, ['password' => 'old'], [
            'password' => 'new', 'token' => 'abc', 'diagnosis' => 'SecretDx', 'patient' => ['phone' => '050', 'allergies' => 'Penicillin'],
        ]);
        $log = AuditLog::where('action', 'test.action')->latest()->first();
        $this->assertNotNull($log);
        $this->assertSame('[redacted]', data_get($log->old_values, 'password'));
        $this->assertSame('[redacted]', data_get($log->new_values, 'password'));
        $this->assertSame('[redacted]', data_get($log->new_values, 'token'));
        $this->assertSame('[redacted]', data_get($log->new_values, 'diagnosis'));
        $this->assertSame('[redacted]', data_get($log->new_values, 'patient.phone'));
        $this->assertSame('[redacted]', data_get($log->new_values, 'patient.allergies'));
    }

    public function test_settings_schedule_rejects_invalid_time_range(): void
    {
        $doctor = $this->makeUser('doctor', 'd3@test.com');
        $this->actingAs($doctor)->putJson('/api/v1/settings/schedules', [
            'schedules' => [[
                'day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '09:00', 'slot_duration_minutes' => 20, 'capacity_per_slot' => 1, 'is_active' => true,
            ]],
        ])->assertStatus(422);
    }

    public function test_dashboard_hides_diagnosis_for_receptionist(): void
    {
        $doctor = $this->makeUser('doctor', 'd4@test.com');
        $reception = $this->makeUser('receptionist', 'r4@test.com');
        $p = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $this->actingAs($doctor)->postJson('/api/v1/encounters', ['patient_id' => $p->id, 'visited_at' => now()->toDateTimeString(), 'diagnosis' => 'SensitiveDx'])->assertCreated();
        $res = $this->actingAs($reception)->getJson('/api/v1/dashboard/summary')->assertOk()->json();
        $this->assertNotEmpty($res['recent_encounters']);
        $this->assertArrayNotHasKey('diagnosis', $res['recent_encounters'][0]);
    }
}
