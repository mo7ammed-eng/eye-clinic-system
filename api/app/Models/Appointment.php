<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;
    protected $fillable = ['patient_id','doctor_id','created_by','appointment_date','appointment_time','duration_minutes','status','source','reason','notes','cancellation_reason','cancelled_at','cancelled_by','confirmation_token'];
    protected function casts(): array { return ['appointment_date'=>'date','cancelled_at'=>'datetime']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function doctor(): BelongsTo { return $this->belongsTo(User::class, 'doctor_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function canceller(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by'); }
    public function queueEntry(): HasOne { return $this->hasOne(QueueEntry::class); }
    public function encounter(): HasOne { return $this->hasOne(Encounter::class); }
}