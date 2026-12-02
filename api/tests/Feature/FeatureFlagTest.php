<?php

namespace Tests\Feature;

use App\Models\FeatureFlag;
use App\Support\FeatureFlags;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_flag_row_disables_endpoint(): void
    {
        $this->getJson('/api/v1/queue/display')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'feature_disabled');

        FeatureFlag::create(['key' => 'queue_display', 'name' => 'Queue Display', 'enabled' => true]);

        $this->getJson('/api/v1/queue/display')->assertOk();
    }

    public function test_immutable_flags_are_never_stored(): void
    {
        $this->assertDatabaseMissing('feature_flags', ['key' => 'authentication']);
        $this->assertFalse(FeatureFlags::enabled('authentication'));
    }
}
