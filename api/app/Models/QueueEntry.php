<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueEntry extends Model
{
    use HasFactory;
    protected $fillable = ['appointment_id','patient_id','queue_date','queue_number','status','priority','source','checked_in_at','called_at','started_at','completed_at','skipped_at','notes','created_by'];
    protected function casts(): array { return ['queue_date'=>'date','checked_in_at'=>'datetime','called_at'=>'datetime','started_at'=>'datetime','completed_at'=>'datetime','skipped_at'=>'datetime']; }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}