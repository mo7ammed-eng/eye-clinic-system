<?php

namespace Tests\Feature;

use App\Models\BookingVerification;
use App\Models\ClinicSchedule;
use App\Models\FeatureFlag;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\Otp\OtpDeliveryProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClinicApiTest extends TestCase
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

    protected function makeUser(string $role): User
    {
        $this->seedRoles();
        $u = User::create(['name' => ucfirst($role), 'email' => $role.'@test.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $u->roles()->attach(Role::where('name', $role)->first());

        return $u;
    }

    public function test_login_and_me_and_logout(): void
    {
        $this->makeUser('doctor');
        $res = $this->postJson('/api/v1/auth/login', ['email' => 'doctor@test.com', 'password' => 'password']);
        $res->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'name', 'roles']]);
        $token = $res->json('token');
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.email', 'doctor@test.com');
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/auth/logout')->assertOk();
    }

    public function test_reception_can_create_patient_and_appointment(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('test')->plainTextToken;
        $p = $this->withToken($token)->postJson('/api/v1/patients', ['full_name' => 'Test Patient', 'phone' => '0101'])->assertCreated()->json();
        $date = now()->addDay()->toDateString();
        $this->withToken($token)->postJson('/api/v1/appointments', [
            'patient_id' => $p['id'], 'appointment_date' => $date, 'appointment_time' => '10:00', 'duration_minutes' => 20,
        ])->assertCreated()->assertJsonPath('status', 'confirmed');
    }

    public function test_reception_cannot_access_doctor_routes(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/settings/schedules')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/encounters')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/settings/audit-logs')->assertStatus(403);
    }

    public function test_public_availability_and_booking(): void
    {
        $this->seedRoles();
        $date = now()->addDay()->toDateString();
        ClinicSchedule::create(['day_of_week' => now()->addDay()->dayOfWeek, 'start_time' => '09:00:00', 'end_time' => '11:00:00', 'slot_duration_minutes' => 20, 'capacity_per_slot' => 1, 'is_active' => true]);
        $this->getJson('/api/v1/appointments/availability?date='.$date)->assertOk()->assertJsonStructure(['date', 'slots']);

        $payload = ['channel' => 'phone', 'full_name' => 'Public P', 'phone' => '0555', 'date_of_birth' => '1990-01-01'];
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
        $this->postJson('/api/v1/appointments/public', ['booking_token' => $booking['booking_token'], 'phone' => '0555', 'appointment_date' => $date, 'appointment_time' => '09:00', 'reason' => 'Check'])->assertCreated()->assertJsonPath('status', 'pending');
    }

    public function test_prevent_double_booking_same_slot(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('test')->plainTextToken;
        $p1 = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $p2 = Patient::create(['medical_record_number' => 'MRN-2', 'full_name' => 'P2', 'phone' => '2']);
        $date = now()->addDay()->toDateString();
        $payload = ['appointment_date' => $date, 'appointment_time' => '10:00', 'duration_minutes' => 20, 'status' => 'confirmed', 'source' => 'reception'];
        $this->withToken($token)->postJson('/api/v1/appointments', $payload + ['patient_id' => $p1->id])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/appointments', $payload + ['patient_id' => $p2->id])->assertStatus(422);
    }

    public function test_queue_prevents_duplicate_active_entry_and_call_next_conflict(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('test')->plainTextToken;
        $p = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $p2 = Patient::create(['medical_record_number' => 'MRN-2', 'full_name' => 'P2', 'phone' => '2']);
        $this->withToken($token)->postJson('/api/v1/queue/check-in', ['patient_id' => $p->id])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/queue/check-in', ['patient_id' => $p->id])->assertStatus(422);
        $this->withToken($token)->postJson('/api/v1/queue/check-in', ['patient_id' => $p2->id])->assertCreated();
        $this->withToken($token)->postJson('/api/v1/queue/call-next')->assertOk();
        $this->withToken($token)->postJson('/api/v1/queue/call-next')->assertStatus(422);
    }

    public function test_queue_start_requires_called_status_and_prevents_invalid_transitions(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('test')->plainTextToken;
        $p1 = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $p2 = Patient::create(['medical_record_number' => 'MRN-2', 'full_name' => 'P2', 'phone' => '2']);
        $q1 = $this->withToken($token)->postJson('/api/v1/queue/check-in', ['patient_id' => $p1->id])->assertCreated()->json();
        $q2 = $this->withToken($token)->postJson('/api/v1/queue/check-in', ['patient_id' => $p2->id])->assertCreated()->json();

        $this->withToken($token)->postJson('/api/v1/queue/'.$q1['id'].'/start')->assertStatus(422);
        $this->withToken($token)->postJson('/api/v1/queue/call-next')->assertOk();
        $this->withToken($token)->postJson('/api/v1/queue/'.$q1['id'].'/start')->assertOk()->assertJsonPath('status', 'in_consultation');
        $this->withToken($token)->postJson('/api/v1/queue/'.$q2['id'].'/start')->assertStatus(422);
        $this->withToken($token)->postJson('/api/v1/queue/'.$q1['id'].'/complete')->assertOk()->assertJsonPath('status', 'completed');
        $this->withToken($token)->postJson('/api/v1/queue/'.$q1['id'].'/start')->assertStatus(422);
    }

    public function test_audit_log_created_for_sensitive_action(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/v1/patients', ['full_name' => 'Audit P', 'phone' => '0101'])->assertCreated();
        $this->assertDatabaseHas('audit_logs', ['action' => 'patient.created']);
    }

    public function test_reception_cannot_read_encounter_details(): void
    {
        $doctor = $this->makeUser('doctor');
        $reception = User::create(['name' => 'R', 'email' => 'r@test.com', 'password' => Hash::make('password'), 'is_active' => true]);
        $reception->roles()->attach(Role::where('name', 'receptionist')->first());
        $patient = Patient::create(['medical_record_number' => 'MRN-1', 'full_name' => 'P1', 'phone' => '1']);
        $enc = $this->actingAs($doctor)->postJson('/api/v1/encounters', ['patient_id' => $patient->id, 'visited_at' => now()->toDateTimeString(), 'diagnosis' => 'Test'])->assertCreated()->json();
        $this->actingAs($reception)->getJson('/api/v1/encounters/'.$enc['id'])->assertStatus(403);
    }
}
