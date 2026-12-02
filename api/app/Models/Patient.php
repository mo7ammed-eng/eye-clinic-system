<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['medical_record_number','full_name','date_of_birth','gender','phone','email','address','allergies','medical_history','notes','created_by'];
    protected function casts(): array { return ['date_of_birth'=>'date']; }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class); }
    public function queueEntries(): HasMany { return $this->hasMany(QueueEntry::class); }
    public function prescriptions(): HasMany { return $this->hasMany(Prescription::class); }
}