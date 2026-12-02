<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class ClinicSchedule extends Model
{
    use HasFactory;
    protected $fillable = ['day_of_week','start_time','end_time','slot_duration_minutes','capacity_per_slot','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
}
