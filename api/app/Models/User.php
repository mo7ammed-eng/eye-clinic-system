<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name','email','phone','password','is_active','last_login_at'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean','last_login_at'=>'datetime'];
    }

    public function roles(): BelongsToMany { return $this->belongsToMany(Role::class); }
    public function hasRole(string $role): bool { return $this->roles->contains('name', $role); }
    public function hasAnyRole(array $roles): bool { return $this->roles->whereIn('name', $roles)->isNotEmpty(); }
    public function createdAppointments(): HasMany { return $this->hasMany(Appointment::class, 'created_by'); }
}
