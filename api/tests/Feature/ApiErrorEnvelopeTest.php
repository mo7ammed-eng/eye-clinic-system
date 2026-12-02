<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiErrorEnvelopeTest extends TestCase
{
    public function test_validation_errors_use_stable_envelope(): void
    {
        $response = $this->withHeader('Accept-Language', 'en')->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['error_code', 'message', 'errors' => ['email', 'password']]);

        $this->assertSame('validation_error', $response->json('error_code'));
    }

    public function test_validation_errors_translate_arabic(): void
    {
        $response = $this->withHeader('Accept-Language', 'ar')->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422);

        $this->assertSame('البيانات المقدمة غير صالحة.', $response->json('message'));
        $this->assertStringContainsString('مطلوب', json_encode($response->json('errors'), JSON_UNESCAPED_UNICODE));
    }

    public function test_http_errors_use_stable_envelope(): void
    {
        $response = $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/does-not-exist');

        $response->assertStatus(404)
            ->assertJson(['error_code' => 'not_found']);
    }
}
