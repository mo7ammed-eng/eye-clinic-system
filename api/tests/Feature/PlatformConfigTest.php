<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PlatformContentService;
use App\Services\PlatformSettingsService;
use App\Support\PlatformConfigCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PlatformConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_settings_round_trip(): void
    {
        PlatformSettingsService::set('general.clinic_name', 'New Clinic');

        $this->assertSame('New Clinic', PlatformSettingsService::get('general.clinic_name'));
    }

    public function test_unknown_setting_key_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        PlatformSettingsService::set('general.unknown', 'value');
    }

    public function test_content_draft_and_publish_are_isolated(): void
    {
        $actor = User::create([
            'name' => 'Platform Owner',
            'email' => 'owner@clinic.test',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->assertNull(PlatformContentService::published('home_hero', 'en'));

        PlatformContentService::saveDraft('home_hero', 'en', ['title' => 'Draft title', 'body' => 'Draft body'], $actor);
        $this->assertNull(PlatformContentService::published('home_hero', 'en'));

        PlatformContentService::publish('home_hero', 'en', $actor);
        $this->assertSame('Draft title', PlatformContentService::published('home_hero', 'en')['title']);

        PlatformContentService::saveDraft('home_hero', 'en', ['title' => 'Edited title', 'body' => 'Draft body'], $actor);
        $this->assertSame('Draft title', PlatformContentService::published('home_hero', 'en')['title']);
        $this->assertSame('Edited title', PlatformContentService::draft('home_hero', 'en')['title']);
    }

    public function test_cache_invalidation_reruns_loader(): void
    {
        $calls = 0;

        PlatformConfigCache::remember(function () use (&$calls): array {
            $calls++;

            return ['version' => 1];
        });

        PlatformConfigCache::remember(function () use (&$calls): array {
            $calls++;

            return ['version' => 2];
        });

        $this->assertSame(1, $calls);

        PlatformConfigCache::invalidate();

        $result = PlatformConfigCache::remember(function () use (&$calls): array {
            $calls++;

            return ['version' => 2];
        });

        $this->assertSame(2, $calls);
        $this->assertSame(['version' => 2], $result);
    }
}
