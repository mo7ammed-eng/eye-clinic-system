<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class PlatformConfigCache
{
    private const VERSION_KEY = 'platform_config_version';

    private const CONFIG_KEY = 'platform_config';

    public static function remember(callable $loader): array
    {
        $version = (int) Cache::get(self::VERSION_KEY, 1);
        $value = Cache::remember(self::CONFIG_KEY.':v'.$version, now()->addSeconds(60), $loader);

        return is_array($value) ? $value : [];
    }

    public static function invalidate(): void
    {
        $version = (int) Cache::get(self::VERSION_KEY, 1);
        Cache::forever(self::VERSION_KEY, $version + 1);
    }
}
