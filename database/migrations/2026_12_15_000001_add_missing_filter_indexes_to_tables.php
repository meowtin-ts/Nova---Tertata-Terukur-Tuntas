<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $targets = [
            'clients' => ['status', 'client_type', 'created_at'],
            'projects' => ['phase'],
            'minutes_of_meetings' => ['created_by'],
        ];

        foreach ($targets as $tableName => $columns) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            foreach ($columns as $column) {
                if (Schema::hasColumn($tableName, $column) && !Schema::hasIndex($tableName, [$column])) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->index($column));
                }
            }
        }
    }

    public function down(): void
    {
        $targets = [
            'clients' => ['status', 'client_type', 'created_at'],
            'projects' => ['phase'],
            'minutes_of_meetings' => ['created_by'],
        ];

        foreach ($targets as $tableName => $columns) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            foreach ($columns as $column) {
                if (Schema::hasIndex($tableName, [$column])) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropIndex([$column]));
                }
            }
        }
    }
};
