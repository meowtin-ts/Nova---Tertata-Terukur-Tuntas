<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permissions belong to a single user now, so the admin picks a user first
     * and then ticks the allowed features. Existing users inherit the default
     * permissions of their role.
     */
    public function up(): void
    {
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission_key');
            $table->timestamps();
            $table->unique(['user_id', 'permission_key']);
        });

        $now = now();
        $rows = [];

        DB::table('users')->select('id', 'role')->orderBy('id')->each(function ($user) use (&$rows, $now) {
            $keys = DB::table('role_permissions')
                ->where('role', $user->role)
                ->pluck('permission_key')
                ->all();

            foreach ($keys as $key) {
                $rows[] = [
                    'user_id' => $user->id,
                    'permission_key' => $key,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        });

        if ($rows !== []) {
            DB::table('user_permissions')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
    }
};
