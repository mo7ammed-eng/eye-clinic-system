<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['name'=>'doctor','label'=>'Doctor'],['name'=>'receptionist','label'=>'Receptionist']] as $r) {
            Role::firstOrCreate(['name'=>$r['name']], $r);
        }
    }
}
