<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clinic_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week'); // 0=Sun
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_duration_minutes')->default(20);
            $table->unsignedSmallInteger('capacity_per_slot')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['day_of_week','start_time','end_time'], 'clinic_schedule_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_schedules');
    }
};
