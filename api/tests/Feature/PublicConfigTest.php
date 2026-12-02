<?php

namespace Tests\Feature;

use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_public_config_exposes_only_public_data(): void
    {
        $this->seed(PlatformSeeder::class);

        $json = $this->getJson('/api/v1/public/platform?locale=ar')->assertOk()->json();

        $this->assertSame('Eye Clinic Platform', $json['platform_name']);
        $this->assertSame('رؤية واضحة ورعاية دقيقة', $json['content']['home_hero']['title']);
        $this->assertSame(['public_booking' => true, 'queue_display' => true], $json['features']);

        $keys = $this->collectKeys($json);
        foreach (['doctor', 'receptionist', 'patients', 'users', 'draft'] as $forbidden) {
            $this->assertNotContains($forbidden, $keys);
        }
    }

    public function test_invalid_locale_falls_back_to_english(): void
    {
        $this->seed(PlatformSeeder::class);

        $json = $this->getJson('/api/v1/public/platform?locale=zz')->assertOk()->json();

        $this->assertSame('Clear vision, careful care', $json['content']['home_hero']['title']);
    }

    private function collectKeys(array $data): array
    {
        $keys = [];

        foreach ($data as $key => $value) {
            $keys[] = (string) $key;

            if (is_array($value)) {
                $keys = array_merge($keys, $this->collectKeys($value));
            }
        }

        return $keys;
    }
}
