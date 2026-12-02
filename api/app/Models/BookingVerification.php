<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingVerification extends Model
{
    protected $fillable = [
        'channel','destination_hash','code_hash','payload_hash','attempts','max_attempts','expires_at','verified_at','used_at','last_sent_at','ip_address'
    ];

    protected $hidden = ['code_hash','payload_hash','destination_hash'];

    protected function casts(): array
    {
        return [
            'expires_at'=>'datetime',
            'verified_at'=>'datetime',
            'used_at'=>'datetime',
            'last_sent_at'=>'datetime',
        ];
    }
}