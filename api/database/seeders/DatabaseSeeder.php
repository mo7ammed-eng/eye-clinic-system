<?php

namespace Database\Seeders;

use App\Models\ClinicSchedule;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $doctor = User::firstOrCreate(['email'=>'doctor@clinic.test'], [
            'name'=>'Dr. Eye Clinic',
            'phone'=>'01000000001',
            'password'=>Hash::make('password'),
            'is_active'=>true,
        ]);
        $reception = User::firstOrCreate(['email'=>'reception@clinic.test'], [
            'name'=>'Reception',
            'phone'=>'01000000002',
            'password'=>Hash::make('password'),
            'is_active'=>true,
        ]);
        $doctor->roles()->syncWithoutDetaching([Role::where('name','doctor')->value('id')]);
        $reception->roles()->syncWithoutDetaching([Role::where('name','receptionist')->value('id')]);

        foreach ([0,1,2,3,4,6] as $day) { // Sun-Thu, Sat
            ClinicSchedule::firstOrCreate(['day_of_week'=>$day,'start_time'=>'09:00:00','end_time'=>'17:00:00'], [
                'slot_duration_minutes'=>20,'capacity_per_slot'=>1,'is_active'=>true
            ]);
        }
    }
}
