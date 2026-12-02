<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformContent extends Model
{
    protected $fillable = [
        'key',
        'locale',
        'draft',
        'published',
        'status',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'draft' => 'array',
            'published' => 'array',
        ];
    }
}
