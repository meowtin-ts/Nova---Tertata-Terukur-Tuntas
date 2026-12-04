<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_settings')) {
            Schema::create('user_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('theme', 20)->default('light');
                $table->string('language', 10)->default('id');
                $table->boolean('notifications_enabled')->default(true);
                $table->boolean('email_notifications')->default(true);
                $table->boolean('music_enabled')->default(false);
                $table->decimal('music_volume', 3, 2)->default(0.45);
                $table->boolean('sidebar_collapsed')->default(false);
                $table->string('timezone', 64)->default('Asia/Jakarta');
                $table->string('date_format', 32)->default('D MMM YYYY');
                $table->unsignedSmallInteger('items_per_page')->default(10);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('setting_key')->unique();
                $table->string('setting_label');
                $table->text('setting_value')->nullable();
                $table->string('setting_group', 50)->default('general')->index();
                $table->text('description')->nullable();
                $table->boolean('is_system')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('minutes_of_meetings') && !Schema::hasColumn('minutes_of_meetings', 'category')) {
            Schema::table('minutes_of_meetings', function (Blueprint $table) {
                $table->string('category', 50)->default('notulensi')->after('topic')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('minutes_of_meetings') && Schema::hasColumn('minutes_of_meetings', 'category')) {
            Schema::table('minutes_of_meetings', function (Blueprint $table) {
                $table->dropIndex(['category']);
                $table->dropColumn('category');
            });
        }

        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('user_settings');
    }
};
