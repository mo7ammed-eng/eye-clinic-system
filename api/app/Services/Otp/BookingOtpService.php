<?php

namespace App\Services\Otp;

use App\Models\BookingVerification;
use App\Models\Patient;
use App\Services\BookingTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class BookingOtpService
{
    public function __construct(private OtpDeliveryProvider $provider) {}

    public function request(Request $request, array $data): array
    {
        $channel = $data['channel'];
        $destination = $this->normalizeDestination($channel, $data[$channel] ?? $data['phone']);
        $destHash = $this->hashDestination($channel, $destination);
        $ip = (string) $request->ip();
        $generic = $this->genericResponse();

        $rateKey = "booking-otp:req:{$channel}:{$destHash}:{$ip}";
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return $generic;
        }
        RateLimiter::hit($rateKey, 600);

        $recent = BookingVerification::where('channel', $channel)
            ->where('destination_hash', $destHash)
            ->whereNull('used_at')
            ->latest('id')
            ->first();
        if ($recent && $recent->last_sent_at && $recent->last_sent_at->gt(now()->subSeconds(60))) {
            return $generic;
        }

        // Never create a usable verification when no real delivery provider is configured.
        if (!$this->provider->isConfigured()) {
            \Log::warning('Booking OTP requested but delivery provider is not configured', ['channel' => $channel]);
            return $generic;
        }

        $code = (string) random_int(100000, 999999);

        $verification = BookingVerification::create([
            'channel' => $channel,
            'destination_hash' => $destHash,
            'code_hash' => Hash::make($code),
            'payload_hash' => $this->payloadHash($data),
            'attempts' => 0,
            'max_attempts' => 5,
            'expires_at' => now()->addMinutes(10),
            'last_sent_at' => now(),
            'ip_address' => $ip,
        ]);

        try {
            $this->provider->send($channel, $destination, $code);
        } catch (\Throwable) {
            // Failed delivery must not leave a usable verification state.
            $verification->forceFill(['used_at' => now(), 'expires_at' => now()])->save();
            \Log::warning('Booking OTP delivery failed; verification invalidated', [
                'channel' => $channel,
                'verification_id' => $verification->id,
            ]);
            return $generic;
        }

        return $generic;
    }

    public function verify(Request $request, array $data): array
    {
        $channel = $data['channel'];
        $destination = $this->normalizeDestination($channel, $data[$channel] ?? $data['phone']);
        $destHash = $this->hashDestination($channel, $destination);
        $payloadHash = $this->payloadHash($data);
        $genericError = ['message' => 'Invalid or expired verification code'];

        $result = \DB::transaction(function () use ($channel, $destHash, $payloadHash, $data, $genericError) {
            $verification = BookingVerification::where('channel', $channel)
                ->where('destination_hash', $destHash)
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$verification) {
                return response()->json($genericError, 422);
            }
            if ($verification->attempts >= $verification->max_attempts) {
                $verification->forceFill(['used_at' => now()])->save();
                return response()->json($genericError, 422);
            }
            if (!hash_equals($verification->payload_hash, $payloadHash)) {
                $verification->increment('attempts');
                if ($verification->attempts >= $verification->max_attempts) {
                    $verification->forceFill(['used_at' => now()])->save();
                }
                return response()->json($genericError, 422);
            }

            if (!Hash::check($data['code'], $verification->code_hash)) {
                $verification->increment('attempts');
                if ($verification->attempts >= $verification->max_attempts) {
                    $verification->forceFill(['used_at' => now()])->save();
                }
                return response()->json($genericError, 422);
            }

            $verification->forceFill(['verified_at' => now(), 'used_at' => now()])->save();

            $patient = Patient::query()
                ->where('phone', preg_replace('/\s+/', '', $data['phone']))
                ->whereRaw('LOWER(full_name) = ?', [mb_strtolower(trim($data['full_name']))])
                ->whereDate('date_of_birth', $data['date_of_birth'])
                ->first();
            if (!$patient) {
                $patient = Patient::create([
                    'full_name' => trim($data['full_name']),
                    'phone' => preg_replace('/\s+/', '', $data['phone']),
                    'email' => $data['email'] ?? null,
                    'date_of_birth' => $data['date_of_birth'],
                    'gender' => $data['gender'] ?? null,
                    'medical_record_number' => $this->nextMrn(),
                ]);
            }

            $bookingToken = BookingTokenService::issue($patient->id, $patient->phone);
            return ['booking_token' => $bookingToken, 'expires_in_minutes' => 30];
        }, 3);

        if ($result instanceof \Illuminate\Http\JsonResponse) {
            abort($result);
        }
        return $result;
    }

    private function genericResponse(): array
    {
        return ['message'=>'If the details are valid, a verification code will be sent.', 'expires_in_minutes'=>10];
    }

    private function normalizeDestination(string $channel, string $value): string
    {
        return $channel === 'email' ? mb_strtolower(trim($value)) : preg_replace('/\s+/', '', $value);
    }

    private function hashDestination(string $channel, string $destination): string
    {
        return hash('sha256', $channel.'|'.$destination.'|'.config('app.key'));
    }

    private function payloadHash(array $data): string
    {
        $payload = [
            'channel' => $data['channel'],
            'full_name' => mb_strtolower(trim($data['full_name'])),
            'phone' => preg_replace('/\s+/', '', $data['phone']),
            'email' => isset($data['email']) && $data['email'] !== '' ? mb_strtolower(trim((string) $data['email'])) : null,
            'date_of_birth' => $data['date_of_birth'],
            'gender' => $data['gender'] ?? null,
        ];
        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function nextMrn(): string
    {
        $last = (int) (Patient::withTrashed()->max('id') ?? 0);
        return 'MRN-' . str_pad((string) ($last + 1), 6, '0', STR_PAD_LEFT);
    }
}