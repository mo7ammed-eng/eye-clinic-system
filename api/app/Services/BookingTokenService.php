<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;

class BookingTokenService
{
    private const TTL_MINUTES = 30;

    public static function issue(int $patientId, string $phone): string
    {
        $payload = [
            'pid' => $patientId,
            'ph' => self::phoneHash($phone),
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(self::TTL_MINUTES)->timestamp,
        ];

        return Crypt::encryptString(json_encode($payload));
    }

    public static function verify(string $token, int $patientId, string $phone): bool
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return false;
        }

        if (($payload['pid'] ?? null) !== $patientId) return false;
        if (($payload['ph'] ?? null) !== self::phoneHash($phone)) return false;

        $exp = $payload['exp'] ?? null;
        return is_int($exp) && Carbon::createFromTimestamp($exp)->isFuture();
    }

    public static function verifyWithoutPatient(string $token, string $phone): ?int
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 16, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }
        if (($payload['ph'] ?? null) !== self::phoneHash($phone)) return null;
        $exp = $payload['exp'] ?? null;
        if (!is_int($exp) || !Carbon::createFromTimestamp($exp)->isFuture()) return null;
        $pid = $payload['pid'] ?? null;
        return is_int($pid) ? $pid : null;
    }

    private static function phoneHash(string $phone): string
    {
        $normalized = preg_replace('/\s+/', '', $phone);
        return hash_hmac('sha256', $normalized, config('app.key'));
    }
}