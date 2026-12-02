<?php

namespace App\Support;

use App\Models\FeatureFlag;

class FeatureFlags
{
    public const IMMUTABLE = [
        'authentication',
        'security',
        'audit_logging',
    ];

    public static function enabled(string $key): bool
    {
        if (in_array($key, self::IMMUTABLE, true)) {
            return false;
        }

        return FeatureFlag::query()
            ->where('key', $key)
            ->where('enabled', true)
            ->exists();
    }
}
