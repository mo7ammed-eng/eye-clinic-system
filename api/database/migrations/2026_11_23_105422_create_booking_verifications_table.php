<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_verifications', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20); // phone|email
            $table->string('destination_hash', 64)->index();
            $table->string('code_hash');
            $table->string('payload_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['channel', 'destination_hash', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_verifications');
    }
};