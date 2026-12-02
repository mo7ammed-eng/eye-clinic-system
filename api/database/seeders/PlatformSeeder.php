<?php

namespace Database\Seeders;

use App\Models\FeatureFlag;
use App\Models\PlatformContent;
use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedFlags();
        $this->seedSettings();
        $this->seedContent();
    }

    private function seedFlags(): void
    {
        $flags = [
            ['key' => 'public_booking', 'name' => 'Public Booking'],
            ['key' => 'queue_display', 'name' => 'Queue Display'],
            ['key' => 'appointments', 'name' => 'Appointments'],
            ['key' => 'queue_management', 'name' => 'Queue Management'],
            ['key' => 'encounters', 'name' => 'Encounters'],
            ['key' => 'prescriptions', 'name' => 'Prescriptions'],
            ['key' => 'reports', 'name' => 'Reports'],
            ['key' => 'notifications', 'name' => 'Notifications'],
        ];

        foreach ($flags as $flag) {
            FeatureFlag::firstOrCreate(
                ['key' => $flag['key']],
                ['name' => $flag['name'], 'enabled' => true]
            );
        }
    }

    private function seedSettings(): void
    {
        $settings = [
            ['key' => 'general.platform_name', 'group' => 'general', 'value' => 'Eye Clinic Platform'],
            ['key' => 'general.clinic_name', 'group' => 'general', 'value' => 'Eye Clinic'],
            ['key' => 'branding.logo_path', 'group' => 'branding', 'value' => null],
            ['key' => 'branding.favicon_path', 'group' => 'branding', 'value' => null],
            ['key' => 'branding.primary_color', 'group' => 'branding', 'value' => '#0b6e69'],
            ['key' => 'branding.accent_color', 'group' => 'branding', 'value' => '#1f7a8c'],
            ['key' => 'branding.theme', 'group' => 'branding', 'value' => 'light'],
            ['key' => 'localization.default_locale', 'group' => 'localization', 'value' => 'en'],
            ['key' => 'localization.enabled_locales', 'group' => 'localization', 'value' => ['ar', 'en']],
            ['key' => 'contact.phone', 'group' => 'contact', 'value' => ''],
            ['key' => 'contact.email', 'group' => 'contact', 'value' => ''],
            ['key' => 'contact.address', 'group' => 'contact', 'value' => ''],
            ['key' => 'footer.copyright_text', 'group' => 'footer', 'value' => '© Eye Clinic'],
            ['key' => 'footer.links', 'group' => 'footer', 'value' => []],
            ['key' => 'queue_display.instructions', 'group' => 'queue_display', 'value' => 'Please wait until your queue number is displayed.'],
            ['key' => 'queue_display.refresh_seconds', 'group' => 'queue_display', 'value' => 15],
        ];

        foreach ($settings as $setting) {
            PlatformSetting::firstOrCreate(
                ['key' => $setting['key']],
                ['group' => $setting['group'], 'value' => $setting['value']]
            );
        }
    }

    private function seedContent(): void
    {
        $content = [
            'home_hero' => [
                'en' => ['title' => 'Clear vision, careful care', 'body' => 'Book a clinic appointment and track your place in the queue.', 'cta_label' => 'Book an appointment', 'cta_url' => '/booking'],
                'ar' => ['title' => 'رؤية واضحة ورعاية دقيقة', 'body' => 'احجز موعداً في العيادة وتابع رقمك في قائمة الانتظار.', 'cta_label' => 'احجز موعداً', 'cta_url' => '/booking'],
            ],
            'booking_intro' => [
                'en' => ['title' => 'Request an appointment', 'body' => 'Verify your phone number to request a clinic appointment.'],
                'ar' => ['title' => 'طلب موعد', 'body' => 'تحقق من رقم هاتفك لطلب موعد في العيادة.'],
            ],
            'booking_steps' => [
                'en' => ['title' => 'How booking works', 'body' => 'Enter your phone number, verify the code, then review your request.'],
                'ar' => ['title' => 'كيف يعمل الحجز', 'body' => 'أدخل رقم هاتفك، تحقق من الرمز، ثم راجع طلبك.'],
            ],
            'clinic_info' => [
                'en' => ['title' => 'About the clinic', 'body' => 'A single-doctor eye clinic providing appointment-based care.'],
                'ar' => ['title' => 'عن العيادة', 'body' => 'عيادة عيون لطبيب واحد تقدم الرعاية بنظام المواعيد.'],
            ],
            'queue_instructions' => [
                'en' => ['title' => 'Queue display', 'body' => 'Please wait until your queue number is displayed on this screen.'],
                'ar' => ['title' => 'شاشة الانتظار', 'body' => 'يرجى الانتظار حتى يظهر رقمك على هذه الشاشة.'],
            ],
        ];

        foreach ($content as $key => $locales) {
            foreach ($locales as $locale => $payload) {
                PlatformContent::firstOrCreate(
                    ['key' => $key, 'locale' => $locale],
                    ['draft' => $payload, 'published' => $payload, 'status' => 'published']
                );
            }
        }
    }
}
