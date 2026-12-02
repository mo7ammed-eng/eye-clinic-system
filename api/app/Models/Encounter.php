<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Encounter extends Model
{
    use HasFactory;
    protected $fillable = ['patient_id','appointment_id','doctor_id','visited_at','chief_complaint','diagnosis','assessment','plan','notes'];
    protected function casts(): array { return ['visited_at'=>'datetime']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(User::class, 'doctor_id'); }
    public function eyeExamination(): HasOne { return $this->hasOne(EyeExamination::class); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class); }
}