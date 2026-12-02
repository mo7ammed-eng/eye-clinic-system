<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('eye_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('encounter_id')->constrained()->cascadeOnDelete();
            $table->string('visual_acuity_od', 50)->nullable();
            $table->string('visual_acuity_os', 50)->nullable();
            $table->string('refraction_od_sphere', 20)->nullable();
            $table->string('refraction_od_cylinder', 20)->nullable();
            $table->string('refraction_od_axis', 20)->nullable();
            $table->string('refraction_od_add', 20)->nullable();
            $table->string('refraction_os_sphere', 20)->nullable();
            $table->string('refraction_os_cylinder', 20)->nullable();
            $table->string('refraction_os_axis', 20)->nullable();
            $table->string('refraction_os_add', 20)->nullable();
            $table->decimal('iop_od', 5, 2)->nullable();
            $table->decimal('iop_os', 5, 2)->nullable();
            $table->text('anterior_segment_od')->nullable();
            $table->text('anterior_segment_os')->nullable();
            $table->text('posterior_segment_od')->nullable();
            $table->text('posterior_segment_os')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eye_examinations');
    }
};
