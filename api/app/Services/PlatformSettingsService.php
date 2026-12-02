<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Support\PlatformConfigCache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PlatformSettingsService
{
    private const ALLOWED = [
        'general' => ['platform_name', 'clinic_name'],
        'branding' => ['logo_path', 'favicon_path', 'primary_color', 'accent_color', 'theme'],
        'localization' => ['default_locale', 'enabled_locales'],
        'contact' => ['phone', 'email', 'address'],
        'footer' => ['copyright_text', 'links'],
        'queue_display' => ['instructions', 'refresh_seconds'],
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = PlatformSetting::query()->where('key', $key)->value('value');

        return $value ?? $default;
    }

    public static function set(string $key, mixed $value, ?User $actor = null): void
    {
        $segments = explode('.', $key, 2);
        $group = $segments[0];
        $name = $segments[1] ?? null;

        if ($name === null || ! isset(self::ALLOWED[$group]) || ! in_array($name, self::ALLOWED[$group], true)) {
            throw ValidationException::withMessages(['key' => "Unsupported setting key [{$key}]."]);
        }

        $rule = match ($key) {
            'localization.enabled_locales', 'footer.links' => ['array'],
            'queue_display.refresh_seconds' => ['integer', 'min:1'],
            default => ['nullable'],
        };

        Validator::make(['value' => $value], ['value' => $rule])->validate();

        PlatformSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $value,
                'updated_by' => $actor?->id,
            ]
        );

        PlatformConfigCache::invalidate();
    }

    public static function all(): array
    {
        return PlatformSetting::query()->pluck('value', 'key')->all();
    }
}
