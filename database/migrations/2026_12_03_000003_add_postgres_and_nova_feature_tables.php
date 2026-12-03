<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('minutes_of_meetings', 'created_by')) {
            Schema::table('minutes_of_meetings', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 80)->index();
                $table->string('title_key')->nullable();
                $table->string('body_key')->nullable();
                $table->json('params')->nullable();
                $table->string('title');
                $table->text('body')->nullable();
                $table->string('url')->nullable();
                $table->string('notifiable_type')->nullable();
                $table->unsignedBigInteger('notifiable_id')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'read_at']);
                $table->index(['notifiable_type', 'notifiable_id']);
            });
        }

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
        Schema::dropIfExists('audio_tracks');
        Schema::dropIfExists('notifications');

        if (Schema::hasColumn('minutes_of_meetings', 'created_by')) {
            Schema::table('minutes_of_meetings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }
};
