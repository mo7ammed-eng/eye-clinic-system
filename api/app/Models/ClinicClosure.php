<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class ClinicClosure extends Model
{
    use HasFactory;
    protected $fillable = ['date','start_time','end_time','reason'];
    protected function casts(): array { return ['date'=>'date']; }
}
