<?php

namespace App\Services;

use App\Models\PlatformContent;
use App\Models\User;
use App\Support\PlatformConfigCache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PlatformContentService
{
    private const KEYS = [
        'home_hero',
        'booking_intro',
        'booking_steps',
        'clinic_info',
        'queue_instructions',
    ];

    private const LOCALES = ['ar', 'en'];

    private const FIELDS = ['title', 'body', 'image_path', 'cta_label', 'cta_url'];

    public static function published(string $key, string $locale): ?array
    {
        self::assertKeyAndLocale($key, $locale);

        return PlatformContent::query()
            ->where('key', $key)
            ->where('locale', $locale)
            ->first()?->published;
    }

    public static function draft(string $key, string $locale): ?array
    {
        self::assertKeyAndLocale($key, $locale);

        return PlatformContent::query()
            ->where('key', $key)
            ->where('locale', $locale)
            ->first()?->draft;
    }

    public static function saveDraft(string $key, string $locale, array $payload, User $actor): void
    {
        self::assertKeyAndLocale($key, $locale);

        Validator::make($payload, [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'image_path' => ['nullable', 'string', 'max:512'],
            'cta_label' => ['nullable', 'string', 'max:255'],
            'cta_url' => ['nullable', 'string', 'max:512'],
        ])->validate();

        $data = array_intersect_key($payload, array_flip(self::FIELDS));

        PlatformContent::query()->updateOrCreate(
            ['key' => $key, 'locale' => $locale],
            [
                'draft' => $data,
                'status' => 'draft',
                'updated_by' => $actor->id,
            ]
        );

        PlatformConfigCache::invalidate();
    }

    public static function publish(string $key, string $locale, User $actor): void
    {
        self::assertKeyAndLocale($key, $locale);

        $content = PlatformContent::query()
            ->where('key', $key)
            ->where('locale', $locale)
            ->first();

        if ($content === null || $content->draft === null) {
            throw ValidationException::withMessages(['content' => 'No draft is available to publish.']);
        }

        $content->update([
            'published' => $content->draft,
            'status' => 'published',
            'updated_by' => $actor->id,
        ]);

        PlatformConfigCache::invalidate();
    }

    private static function assertKeyAndLocale(string $key, string $locale): void
    {
        if (! in_array($key, self::KEYS, true) || ! in_array($locale, self::LOCALES, true)) {
            throw ValidationException::withMessages(['key' => "Unsupported content key or locale [{$key}:{$locale}]."]);
        }
    }
}
