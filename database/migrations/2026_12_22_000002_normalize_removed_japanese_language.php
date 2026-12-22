<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_settings') || !Schema::hasColumn('user_settings', 'language')) {
            return;
        }

        DB::table('user_settings')
            ->whereNotIn('language', ['id', 'en', 'su'])
            ->update(['language' => 'id']);
    }

    public function down(): void
    {
        // Japanese preferences were removed intentionally; no data to restore.
    }
};
