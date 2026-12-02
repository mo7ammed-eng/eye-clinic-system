<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_contents', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100);
            $table->string('locale', 2);
            $table->json('draft');
            $table->json('published')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['key', 'locale']);
            $table->index(['key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_contents');
    }
};
