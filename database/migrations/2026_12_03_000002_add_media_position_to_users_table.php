<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'photo_pos_x')) {
                $table->decimal('photo_pos_x', 5, 2)->default(50)->after('photo');
            }
            if (!Schema::hasColumn('users', 'photo_pos_y')) {
                $table->decimal('photo_pos_y', 5, 2)->default(50)->after('photo_pos_x');
            }
            if (!Schema::hasColumn('users', 'photo_zoom')) {
                $table->decimal('photo_zoom', 4, 2)->default(1.00)->after('photo_pos_y');
            }
            if (!Schema::hasColumn('users', 'banner_pos_x')) {
                $table->decimal('banner_pos_x', 5, 2)->default(50)->after('banner');
            }
            if (!Schema::hasColumn('users', 'banner_pos_y')) {
                $table->decimal('banner_pos_y', 5, 2)->default(50)->after('banner_pos_x');
            }
            if (!Schema::hasColumn('users', 'banner_zoom')) {
                $table->decimal('banner_zoom', 4, 2)->default(1.00)->after('banner_pos_y');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = ['photo_pos_x', 'photo_pos_y', 'photo_zoom', 'banner_pos_x', 'banner_pos_y', 'banner_zoom'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
