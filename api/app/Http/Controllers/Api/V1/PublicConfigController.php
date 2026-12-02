<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\PlatformContentService;
use App\Services\PlatformSettingsService;
use App\Support\FeatureFlags;
use App\Support\PlatformConfigCache;
use Illuminate\Http\Request;

class PublicConfigController extends Controller
{
    private const CONTENT_KEYS = [
        'home_hero',
        'booking_intro',
        'booking_steps',
        'clinic_info',
        'queue_instructions',
    ];

    public function __invoke(Request $request)
    {
        $requestedLocale = $request->query('locale');
        $locale = in_array($requestedLocale, ['ar', 'en'], true) ? $requestedLocale : 'en';

        $config = PlatformConfigCache::remember(function () use ($locale): array {
            $settings = PlatformSettingsService::all();
            $get = fn (string $key, mixed $default = null): mixed => array_key_exists($key, $settings) ? $settings[$key] : $default;

            $content = [];
            foreach (self::CONTENT_KEYS as $key) {
                $published = PlatformContentService::published($key, $locale);
                if ($published !== null) {
                    $content[$key] = $published;
                }
            }

            return [
                'platform_name' => $get('general.platform_name', 'Eye Clinic Platform'),
                'clinic_name' => $get('general.clinic_name', 'Eye Clinic'),
                'logo_path' => $get('branding.logo_path'),
                'favicon_path' => $get('branding.favicon_path'),
                'colors' => [
                    'primary' => $get('branding.primary_color', '#0b6e69'),
                    'accent' => $get('branding.accent_color', '#1f7a8c'),
                ],
                'theme' => $get('branding.theme', 'light'),
                'default_locale' => $get('localization.default_locale', 'en'),
                'enabled_locales' => $get('localization.enabled_locales', ['ar', 'en']),
                'contact' => [
                    'phone' => $get('contact.phone', ''),
                    'email' => $get('contact.email', ''),
                    'address' => $get('contact.address', ''),
                ],
                'footer' => [
                    'copyright_text' => $get('footer.copyright_text', ''),
                    'links' => $get('footer.links', []),
                ],
                'queue_display' => [
                    'instructions' => $get('queue_display.instructions', ''),
                    'refresh_seconds' => $get('queue_display.refresh_seconds', 15),
                ],
                'features' => [
                    'public_booking' => FeatureFlags::enabled('public_booking'),
                    'queue_display' => FeatureFlags::enabled('queue_display'),
                ],
                'content' => $content,
            ];
        });

        return response()->json($config);
    }
}
