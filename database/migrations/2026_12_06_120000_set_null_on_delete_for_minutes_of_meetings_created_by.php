<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('minutes_of_meetings') || !Schema::hasColumn('minutes_of_meetings', 'created_by')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE minutes_of_meetings ALTER COLUMN created_by DROP NOT NULL');
            DB::statement('ALTER TABLE minutes_of_meetings DROP CONSTRAINT IF EXISTS minutes_of_meetings_created_by_fkey');
            DB::statement('ALTER TABLE minutes_of_meetings DROP CONSTRAINT IF EXISTS minutes_of_meetings_created_by_foreign');
            DB::statement('ALTER TABLE minutes_of_meetings ADD CONSTRAINT minutes_of_meetings_created_by_fkey FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL');
            return;
        }

        Schema::table('minutes_of_meetings', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->foreign('created_by')
                ->references('id')->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('minutes_of_meetings') || !Schema::hasColumn('minutes_of_meetings', 'created_by')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE minutes_of_meetings DROP CONSTRAINT IF EXISTS minutes_of_meetings_created_by_fkey');
            DB::statement('ALTER TABLE minutes_of_meetings ADD CONSTRAINT minutes_of_meetings_created_by_fkey FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE');
            return;
        }

        Schema::table('minutes_of_meetings', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->foreign('created_by')
                ->references('id')->on('users')
                ->cascadeOnDelete();
        });
    }
};
