<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditService
{
    private const REDACTED_KEYS = [
        'password','password_confirmation','token','access_token','remember_token',
        'national_id','address','phone','email','emergency_contact_name','emergency_contact_phone',
        'allergies','medical_history','notes','diagnosis','assessment','plan','chief_complaint',
        'instructions','items','visual_acuity_od','visual_acuity_os',
        'refraction_od_sphere','refraction_od_cylinder','refraction_od_axis','refraction_od_add',
        'refraction_os_sphere','refraction_os_cylinder','refraction_os_axis','refraction_os_add',
        'iop_od','iop_os','anterior_segment_od','anterior_segment_os','posterior_segment_od','posterior_segment_os',
    ];

    public static function log(?Request $request, string $action, ?Model $model = null, array $old = [], array $new = []): void
    {
        AuditLog::create([
            'user_id' => $request?->user()?->id,
            'action' => $action,
            'auditable_type' => $model ? $model::class : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => $old ? self::clean($old) : null,
            'new_values' => $new ? self::clean($new) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) $request?->userAgent(), 0, 500),
        ]);
    }

    private static function clean(mixed $value): mixed
    {
        if (!is_array($value)) return $value;
        $out = [];
        foreach ($value as $k => $v) {
            $key = strtolower((string) $k);
            if (in_array($key, self::REDACTED_KEYS, true)) {
                $out[$k] = '[redacted]';
                continue;
            }
            $out[$k] = self::clean($v);
        }
        return $out;
    }
}