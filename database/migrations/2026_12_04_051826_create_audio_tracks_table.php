<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('audio_tracks')) {
            Schema::create('audio_tracks', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('filename');
                $table->string('path');
                $table->string('disk', 32)->default('public');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Managed by 2026_12_03_000003_add_postgres_and_nova_feature_tables
    }
};
