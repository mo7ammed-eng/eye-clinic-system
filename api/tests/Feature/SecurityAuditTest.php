<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\QueueEntry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function seedRoles(): void
    {
        Role::firstOrCreate(['name'=>'doctor'], ['label'=>'Doctor']);
        Role::firstOrCreate(['name'=>'receptionist'], ['label'=>'Receptionist']);
    }

    protected function makeUser(string $role, ?string $email=null): User
    {
        $this->seedRoles();
        $email = $email ?? $role.'@test.com';
        $u = User::create(['name'=>ucfirst($role),'email'=>$email,'password'=>Hash::make('password'),'is_active'=>true]);
        $u->roles()->attach(Role::where('name',$role)->first());
        return $u;
    }

    public function test_receptionist_cannot_access_doctor_only_endpoints(): void
    {
        $reception = $this->makeUser('receptionist');
        $token = $reception->createToken('t')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/settings/schedules')->assertStatus(403);
        $this->withToken($token)->putJson('/api/v1/settings/schedules', ['schedules'=>[]])->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/settings/closures')->assertStatus(403);
        $this->withToken($token)->postJson('/api/v1/settings/closures', ['date'=>now()->addDay()->toDateString()])->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/settings/audit-logs')->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/encounters')->assertStatus(403);
        $this->withToken($token)->postJson('/api/v1/encounters', [])->assertStatus(403);
    }

    public function test_receptionist_cannot_view_encounter_details_by_id(): void
    {
        $doctor = $this->makeUser('doctor');
        $reception = $this->makeUser('receptionist','r2@test.com');
        $patient = Patient::create(['medical_record_number'=>'MRN-1','full_name'=>'P1','phone'=>'1']);
        $enc = $this->actingAs($doctor)->postJson('/api/v1/encounters', ['patient_id'=>$patient->id,'visited_at'=>now()->toDateTimeString(),'diagnosis'=>'Dx'])->assertCreated()->json();
        $this->actingAs($reception)->getJson('/api/v1/encounters/'.$enc['id'])->assertStatus(403);
        $this->actingAs($reception)->putJson('/api/v1/encounters/'.$enc['id'], ['diagnosis'=>'x'])->assertStatus(403);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/patients')->assertStatus(401);
        $this->getJson('/api/v1/appointments')->assertStatus(401);
        $this->getJson('/api/v1/queue')->assertStatus(401);
        $this->getJson('/api/v1/dashboard/summary')->assertStatus(401);
    }

    public function test_queue_start_rejects_invalid_forced_transition(): void
    {
        $user = $this->makeUser('receptionist');
        $token = $user->createToken('t')->plainTextToken;
        $p = Patient::create(['medical_record_number'=>'MRN-1','full_name'=>'P1','phone'=>'1']);
        $q = $this->withToken($token)->postJson('/api/v1/queue/check-in', ['patient_id'=>$p->id])->assertCreated()->json();
        $this->withToken($token)->postJson('/api/v1/queue/'.$q['id'].'/start')->assertStatus(422);
    }
}