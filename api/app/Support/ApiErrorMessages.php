<?php

namespace App\Support;

use Illuminate\Http\Request;

class ApiErrorMessages
{
    private const MESSAGES = [
        'en' => [
            'validation_error' => 'The given data was invalid.',
            'not_found' => 'The requested resource was not found.',
            'unauthorized' => 'Authentication is required.',
            'forbidden' => 'You do not have access to this resource.',
            'method_not_allowed' => 'This method is not allowed for this resource.',
            'rate_limited' => 'Too many requests. Please try again later.',
            'http_error' => 'The request could not be completed.',
            'server_error' => 'The server could not complete the request.',
        ],
        'ar' => [
            'validation_error' => 'البيانات المقدمة غير صالحة.',
            'not_found' => 'المورد المطلوب غير موجود.',
            'unauthorized' => 'مطلوب تسجيل الدخول.',
            'forbidden' => 'لا تملك صلاحية الوصول إلى هذا المورد.',
            'method_not_allowed' => 'هذه الطريقة غير مسموح بها لهذا المورد.',
            'rate_limited' => 'طلبات كثيرة جداً. يُرجى المحاولة لاحقاً.',
            'http_error' => 'تعذر إكمال الطلب.',
            'server_error' => 'تعذر على الخادم إكمال الطلب.',
        ],
    ];

    private const TRANSLATIONS = [
        'ar' => [
            'The email field is required.' => 'حقل البريد الإلكتروني مطلوب.',
            'The password field is required.' => 'حقل كلمة المرور مطلوب.',
            'The phone field is required.' => 'حقل رقم الهاتف مطلوب.',
            'The code field is required.' => 'حقل الرمز مطلوب.',
            'The name field is required.' => 'حقل الاسم مطلوب.',
            'The email field must be a valid email address.' => 'حقل البريد الإلكتروني يجب أن يكون بريداً إلكترونياً صالحاً.',
            'Invalid or expired verification code.' => 'رمز التحقق غير صالح أو منتهي الصلاحية.',
            'Invalid credentials.' => 'بيانات الدخول غير صحيحة.',
        ],
    ];

    public static function locale(Request $request): string
    {
        $header = strtolower(trim((string) $request->header('Accept-Language', '')));

        return str_starts_with($header, 'ar') ? 'ar' : 'en';
    }

    public static function for(Request $request, string $key): string
    {
        $locale = self::locale($request);

        return self::MESSAGES[$locale][$key] ?? self::MESSAGES['en'][$key] ?? $key;
    }

    public static function translate(string $message, Request|string $locale): string
    {
        $locale = $locale instanceof Request ? self::locale($locale) : $locale;

        if ($locale === 'en') {
            return $message;
        }

        return self::TRANSLATIONS[$locale][$message] ?? $message;
    }

    public static function translateErrors(array $errors, string $locale): array
    {
        $translated = [];

        foreach ($errors as $field => $messages) {
            $translated[$field] = array_map(
                fn (string $message): string => self::translate($message, $locale),
                array_values((array) $messages)
            );
        }

        return $translated;
    }
}
