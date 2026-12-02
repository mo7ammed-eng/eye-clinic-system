<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    use HasFactory;
    protected $fillable = ['patient_id','appointment_id','channel','type','status','message','sent_at','meta'];
    protected function casts(): array { return ['sent_at'=>'datetime','meta'=>'array']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
}
