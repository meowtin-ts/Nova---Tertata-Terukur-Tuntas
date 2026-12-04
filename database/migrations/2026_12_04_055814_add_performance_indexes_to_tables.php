<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Projects table indexes
        Schema::table('projects', function (Blueprint $table) {
            $table->index('client_id');
            $table->index('created_by');
            $table->index('status');
            $table->index('created_at');
            $table->index('deleted_at'); // for soft deletes
        });

        // Project tasks table indexes
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->index('project_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('deadline');
        });

        // Minutes of meetings table indexes
        Schema::table('minutes_of_meetings', function (Blueprint $table) {
            $table->index('project_id');
            $table->index('meeting_date');
            $table->index('created_at');
        });

        // Notifications table indexes (if exists)
        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->index('user_id');
                $table->index('read_at');
                $table->index('created_at');
            });
        }

        // Project documents table indexes
        Schema::table('project_documents', function (Blueprint $table) {
            $table->index('project_id');
        });

        // Users table indexes
        Schema::table('users', function (Blueprint $table) {
            $table->index('role');
            $table->index('manager_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex(['client_id']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['status']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['deleted_at']);
        });

        Schema::table('project_tasks', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['deadline']);
        });

        Schema::table('minutes_of_meetings', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropIndex(['meeting_date']);
            $table->dropIndex(['created_at']);
        });

        if (Schema::hasTable('notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropIndex(['user_id']);
                $table->dropIndex(['read_at']);
                $table->dropIndex(['created_at']);
            });
        }

        Schema::table('project_documents', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['manager_id']);
        });
    }
};
