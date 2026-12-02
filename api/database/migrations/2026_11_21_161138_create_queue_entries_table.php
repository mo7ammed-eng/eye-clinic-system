<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->date('queue_date')->index();
            $table->unsignedInteger('queue_number');
            $table->enum('status', ['waiting','called','in_consultation','completed','skipped','cancelled','no_show'])->default('waiting')->index();
            $table->enum('priority', ['normal','urgent'])->default('normal');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('skip_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['queue_date','queue_number']);
            $table->index(['queue_date','status']);
            $table->index(['appointment_id','queue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};
