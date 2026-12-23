<?php

use App\Services\PermissionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mom_leaves')) {
            Schema::create('mom_leaves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('minutes_of_meeting_id')->nullable()->constrained('minutes_of_meetings')->nullOnDelete();
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->date('meeting_date')->nullable();
                $table->text('reason');
                $table->string('status', 20)->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('review_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index('status');
            });
        }

        if (! Schema::hasTable('tickets')) {
            Schema::create('tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_code', 40)->unique();
                $table->string('title', 160);
                $table->text('description');
                $table->string('type', 20)->default('issue');
                $table->string('priority', 20)->default('medium');
                $table->string('status', 20)->default('open');
                $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_note')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'priority']);
                $table->index('created_by');
            });
        }

        if (! Schema::hasTable('project_members')) {
            Schema::create('project_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 30)->default('developer');
                $table->timestamps();

                $table->unique(['project_id', 'user_id']);
            });
        }

        $this->seedNewPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('mom_leaves');

        $newKeys = [
            'view_mom_leave', 'manage_mom_leave',
            'view_tickets', 'manage_tickets',
            'manage_project_members',
        ];

        if (Schema::hasTable('user_permissions')) {
            DB::table('user_permissions')->whereIn('permission_key', $newKeys)->delete();
        }
        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')->whereIn('permission_key', $newKeys)->delete();
        }
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->whereIn('key', $newKeys)->delete();
        }
    }

    private function seedNewPermissions(): void
    {
        $newKeys = [
            'view_mom_leave', 'manage_mom_leave',
            'view_tickets', 'manage_tickets',
            'manage_project_members',
        ];
        $now = now();

        if (Schema::hasTable('permissions')) {
            $sort = (int) (DB::table('permissions')->max('sort_order') ?? 0) + 1;
            $rows = [];
            foreach (PermissionService::catalog() as $groupKey => $group) {
                foreach ($group['permissions'] as $key => $label) {
                    if (! in_array($key, $newKeys, true)) {
                        continue;
                    }
                    $rows[] = [
                        'key' => $key,
                        'group' => $groupKey,
                        'label' => $label,
                        'sort_order' => $sort++,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if ($rows !== []) {
                DB::table('permissions')->insertOrIgnore($rows);
            }
        }

        $defaults = PermissionService::defaults();

        if (Schema::hasTable('role_permissions')) {
            $roleRows = [];
            foreach ($defaults as $role => $keys) {
                foreach (array_intersect($keys, $newKeys) as $key) {
                    $roleRows[] = [
                        'role' => $role,
                        'permission_key' => $key,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if ($roleRows !== []) {
                DB::table('role_permissions')->insertOrIgnore($roleRows);
            }
        }

        if (Schema::hasTable('user_permissions')) {
            $userRows = [];
            DB::table('users')->select('id', 'role')->orderBy('id')->each(function ($user) use (&$userRows, $defaults, $newKeys, $now) {
                $keys = array_intersect($defaults[$user->role] ?? [], $newKeys);
                foreach ($keys as $key) {
                    $userRows[] = [
                        'user_id' => $user->id,
                        'permission_key' => $key,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            });
            if ($userRows !== []) {
                DB::table('user_permissions')->insertOrIgnore($userRows);
            }
        }
    }
};
