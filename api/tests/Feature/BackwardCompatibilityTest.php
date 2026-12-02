<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackwardCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_baseline_routes_still_exist(): void
    {
        $registeredRoutes = collect(app('router')->getRoutes());

        foreach ($this->baselineRoutes() as $baselineRoute) {
            if ($baselineRoute['uri'] === '_boost/browser-logs' && app()->runningUnitTests()) {
                continue;
            }

            $exists = $registeredRoutes->contains(function ($route) use ($baselineRoute): bool {
                $sameUri = trim($route->uri(), '/') === $baselineRoute['uri'];
                $matchingMethods = array_intersect($baselineRoute['methods'], array_map('strtoupper', $route->methods()));

                return $sameUri && $matchingMethods !== [];
            });

            $this->assertTrue(
                $exists,
                'Missing baseline route: '.implode('|', $baselineRoute['methods']).' /'.$baselineRoute['uri']
            );
        }
    }

    public function test_api_allows_localhost_ip_frontend_origin(): void
    {
        $this->getJson('/api/v1/public/platform', ['Origin' => 'http://127.0.0.1:3000'])
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:3000');
    }

    public function test_authenticated_responses_keep_baseline_top_level_keys(): void
    {
        $this->seed();
        $doctor = User::where('email', 'doctor@clinic.test')->firstOrFail();

        $patients = $this->actingAs($doctor)->getJson('/api/v1/patients')->assertOk()->json();
        foreach (['current_page', 'data', 'per_page', 'total'] as $key) {
            $this->assertArrayHasKey($key, $patients);
        }

        $appointments = $this->getJson('/api/v1/appointments')->assertOk()->json();
        foreach (['current_page', 'data', 'per_page', 'total'] as $key) {
            $this->assertArrayHasKey($key, $appointments);
        }

        $queue = $this->getJson('/api/v1/queue')->assertOk()->json();
        $this->assertArrayHasKey('date', $queue);
        $this->assertArrayHasKey('entries', $queue);

        $schedules = $this->getJson('/api/v1/settings/schedules')->assertOk()->json();
        $this->assertIsArray($schedules);
    }

    /**
     * @return array<int, array{methods: array<int, string>, uri: string}>
     */
    private function baselineRoutes(): array
    {
        $contents = file_get_contents(base_path('../docs/baseline-routes.txt'));
        $lines = preg_split('/\R/', $contents === false ? '' : $contents) ?: [];
        $routes = [];

        foreach ($lines as $line) {
            if (preg_match('/^\s*([A-Z|]+)\s+(\S+)/', $line, $matches) !== 1) {
                continue;
            }

            $routes[] = [
                'methods' => array_map('strtoupper', explode('|', $matches[1])),
                'uri' => trim($matches[2], '/'),
            ];
        }

        return $routes;
    }
}
