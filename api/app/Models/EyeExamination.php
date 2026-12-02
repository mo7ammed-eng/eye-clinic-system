<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EyeExamination extends Model
{
    use HasFactory;
    protected $fillable = ['encounter_id','visual_acuity_od','visual_acuity_os','refraction_od_sphere','refraction_od_cylinder','refraction_od_axis','refraction_od_add','refraction_os_sphere','refraction_os_cylinder','refraction_os_axis','refraction_os_add','iop_od','iop_os','anterior_segment_od','anterior_segment_os','posterior_segment_od','posterior_segment_os','notes'];
    protected function casts(): array { return ['iop_od'=>'decimal:2','iop_os'=>'decimal:2']; }
    public function encounter(): BelongsTo { return $this->belongsTo(Encounter::class); }
}
