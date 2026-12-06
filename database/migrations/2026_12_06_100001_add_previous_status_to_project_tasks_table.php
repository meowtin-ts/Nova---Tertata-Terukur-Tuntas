<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_tasks') && !Schema::hasColumn('project_tasks', 'previous_status')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->string('previous_status', 50)->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_tasks') && Schema::hasColumn('project_tasks', 'previous_status')) {
            Schema::table('project_tasks', function (Blueprint $table) {
                $table->dropColumn('previous_status');
            });
        }
    }
};
