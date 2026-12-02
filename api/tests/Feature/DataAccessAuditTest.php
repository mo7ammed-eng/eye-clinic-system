<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DataAccessAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function seedRoles(): void
    {
        Role::firstOrCreate(['name'=>'doctor'], ['label'=>'Doctor']);
        Role::firstOrCreate(['name'=>'receptionist'], ['label'=>'Receptionist']);
    }

    protected function makeUser(string $role, string $email): User
    {
        $this->seedRoles();
        $u = User::create(['name'=>ucfirst($role),'email'=>$email,'password'=>Hash::make('password'),'is_active'=>true]);
        $u->roles()->attach(Role::where('name',$role)->first());
        return $u;
    }

    public function test_receptionist_patient_responses_do_not_include_medical_fields(): void
    {
        $doctor = $this->makeUser('doctor','d@test.com');
        $reception = $this->makeUser('receptionist','r@test.com');
        $patient = Patient::create(['medical_record_number'=>'MRN-1','full_name'=>'P1','phone'=>'1','allergies'=>'Penicillin','medical_history'=>'Glaucoma','notes'=>'Sensitive','national_id'=>'NID1','address'=>'Addr']);

        $list = $this->actingAs($reception)->getJson('/api/v1/patients')->assertOk()->json('data.0');
        $this->assertArrayNotHasKey('allergies', $list);
        $this->assertArrayNotHasKey('medical_history', $list);
        $this->assertArrayNotHasKey('notes', $list);
        $this->assertArrayNotHasKey('national_id', $list);
        $this->assertArrayNotHasKey('address', $list);

        $show = $this->actingAs($reception)->getJson('/api/v1/patients/'.$patient->id)->assertOk()->json();
        $this->assertArrayNotHasKey('allergies', $show);
        $this->assertArrayNotHasKey('medical_history', $show);
        $this->assertArrayNotHasKey('encounters', $show);

        $doctorShow = $this->actingAs($doctor)->getJson('/api/v1/patients/'.$patient->id)->assertOk()->json();
        $this->assertSame('Penicillin', $doctorShow['allergies']);
    }

    public function test_receptionist_cannot_write_medical_patient_fields(): void
    {
        $reception = $this->makeUser('receptionist','r2@test.com');
        $res = $this->actingAs($reception)->postJson('/api/v1/patients', [
            'full_name'=>'P2','phone'=>'2','allergies'=>'Penicillin','medical_history'=>'Hx'
        ])->assertCreated();
        $patient = Patient::find($res->json('id'));
        $this->assertNull($patient->allergies);
        $this->assertNull($patient->medical_history);
    }

    public function test_receptionist_appointment_show_does_not_include_encounter(): void
    {
        $doctor = $this->makeUser('doctor','d3@test.com');
        $reception = $this->makeUser('receptionist','r3@test.com');
        $p = Patient::create(['medical_record_number'=>'MRN-1','full_name'=>'P1','phone'=>'1']);
        $appt = Appointment::create(['patient_id'=>$p->id,'appointment_date'=>now()->toDateString(),'appointment_time'=>'09:00:00','duration_minutes'=>20,'status'=>'confirmed','source'=>'reception']);
        Encounter::create(['patient_id'=>$p->id,'appointment_id'=>$appt->id,'doctor_id'=>$doctor->id,'visited_at'=>now(),'diagnosis'=>'Secret']);

        $res = $this->actingAs($reception)->getJson('/api/v1/appointments/'.$appt->id)->assertOk()->json();
        $this->assertArrayNotHasKey('encounter', $res);
        $doctorRes = $this->actingAs($doctor)->getJson('/api/v1/appointments/'.$appt->id)->assertOk()->json();
        $this->assertSame('Secret', data_get($doctorRes, 'encounter.diagnosis'));
    }

    public function test_audit_log_endpoint_does_not_expose_old_new_values_and_sensitive_data_is_not_stored(): void
    {
        $doctor = $this->makeUser('doctor','d4@test.com');
        $p = Patient::create(['medical_record_number'=>'MRN-1','full_name'=>'P1','phone'=>'1','allergies'=>'Penicillin','national_id'=>'NID','medical_history'=>'Hx']);
        $this->actingAs($doctor)->putJson('/api/v1/patients/'.$p->id, ['full_name'=>'P1b','allergies'=>'None','medical_history'=>'NewHx'])->assertOk();

        $log = AuditLog::where('action','patient.updated')->latest()->first();
        $this->assertNotNull($log);
        $this->assertArrayNotHasKey('allergies', $log->new_values ?? []);
        $this->assertArrayNotHasKey('medical_history', $log->new_values ?? []);
        $this->assertArrayNotHasKey('national_id', $log->new_values ?? []);

        $res = $this->actingAs($doctor)->getJson('/api/v1/settings/audit-logs')->assertOk()->json('data.0');
        $this->assertArrayNotHasKey('old_values', $res);
        $this->assertArrayNotHasKey('new_values', $res);
        $this->assertArrayNotHasKey('ip_address', $res);
        $this->assertArrayNotHasKey('user_agent', $res);
    }
}