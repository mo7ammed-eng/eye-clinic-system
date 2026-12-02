<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_platform_traffic_does_not_consume_login_rate_limit(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->getJson('/api/v1/public/platform')->assertOk();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'doctor@clinic.test',
            'password' => 'wrong',
        ])->assertStatus(422);
    }

    public function test_login_attempts_are_limited_independently(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'doctor@clinic.test',
                'password' => 'wrong',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'doctor@clinic.test',
            'password' => 'wrong',
        ])->assertStatus(429);

        $this->getJson('/api/v1/public/platform')->assertOk();
    }
}
