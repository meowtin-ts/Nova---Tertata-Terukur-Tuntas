<?php

use App\Services\PermissionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Existing admin accounts become managers before the role list shrinks.
        DB::table('users')->where('role', 'admin')->update(['role' => 'manager']);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'staff'");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('manager', 'staff'))");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['manager', 'staff'])->default('staff')->change();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('category', ['frontend', 'backend', 'fullstack'])->nullable();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('group');
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->string('permission_key');
            $table->timestamps();
            $table->unique(['role', 'permission_key']);
        });

        $this->seedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('category');
        });

        DB::table('users')->where('role', 'manager')->update(['role' => 'admin']);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'staff'");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'manager', 'staff'))");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'manager', 'staff'])->default('staff')->change();
            });
        }
    }

    private function seedPermissions(): void
    {
        $now = now();
        $sort = 0;
        $permissionRows = [];

        foreach (PermissionService::catalog() as $groupKey => $group) {
            foreach ($group['permissions'] as $key => $label) {
                $permissionRows[] = [
                    'key' => $key,
                    'group' => $groupKey,
                    'label' => $label,
                    'sort_order' => $sort++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('permissions')->insert($permissionRows);

        $roleRows = [];

        foreach (PermissionService::defaults() as $role => $keys) {
            foreach ($keys as $key) {
                $roleRows[] = [
                    'role' => $role,
                    'permission_key' => $key,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('role_permissions')->insert($roleRows);
    }
};
