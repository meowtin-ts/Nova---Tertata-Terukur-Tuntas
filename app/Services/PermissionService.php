<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user access control: the manager picks a user, then ticks the features
 * that user may use. Roles only supply the default permission set of a new
 * user; the granted rows live in `user_permissions`.
 */
class PermissionService
{
    public const ROLES = ['manager', 'staff'];

    public const PROTECTED_MANAGER_PERMISSIONS = ['manage_permissions'];

    /**
     * Permission catalog grouped by feature area.
     *
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function catalog(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'permissions' => [
                    'view_dashboard' => 'Lihat dashboard',
                ],
            ],
            'projects' => [
                'label' => 'Project',
                'permissions' => [
                    'view_projects' => 'Lihat project',
                    'manage_projects' => 'Tambah, ubah, hapus project',
                ],
            ],
            'clients' => [
                'label' => 'Client',
                'permissions' => [
                    'view_clients' => 'Lihat client',
                    'manage_clients' => 'Tambah, ubah, hapus client',
                ],
            ],
            'mom' => [
                'label' => 'Minutes of Meeting',
                'permissions' => [
                    'view_mom' => 'Lihat Minutes of Meeting',
                    'manage_mom' => 'Buat, ubah, hapus Minutes of Meeting',
                ],
            ],
            'tasks' => [
                'label' => 'Tugas',
                'permissions' => [
                    'manage_tasks' => 'Ubah status dan progres tugas',
                ],
            ],
            'mom_leaves' => [
                'label' => 'Izin Tidak Mengikuti MoM',
                'permissions' => [
                    'view_mom_leave' => 'Ajukan & lihat izin tidak mengikuti MoM',
                    'manage_mom_leave' => 'Setujui / tolak izin tidak mengikuti MoM',
                ],
            ],
            'tickets' => [
                'label' => 'Ticketing',
                'permissions' => [
                    'view_tickets' => 'Lihat & buat tiket',
                    'manage_tickets' => 'Tangani dan ubah status tiket',
                ],
            ],
            'project_members' => [
                'label' => 'Anggota Project',
                'permissions' => [
                    'manage_project_members' => 'Tambah, ubah, hapus anggota project',
                ],
            ],
            'reports' => [
                'label' => 'Manager Report',
                'permissions' => [
                    'view_manager_report' => 'Lihat Manager Report',
                    'send_manager_report' => 'Kirim Manager Report',
                ],
            ],
            'activity_logs' => [
                'label' => 'Activity Log',
                'permissions' => [
                    'view_activity_logs' => 'Lihat Activity Log',
                ],
            ],
            'users' => [
                'label' => 'User Management',
                'permissions' => [
                    'view_users' => 'Lihat daftar user',
                    'manage_users' => 'Tambah, ubah, hapus user',
                ],
            ],
            'settings' => [
                'label' => 'Pengaturan',
                'permissions' => [
                    'manage_settings' => 'Kelola pengaturan aplikasi',
                ],
            ],
            'access_control' => [
                'label' => 'Hak Akses',
                'permissions' => [
                    'manage_permissions' => 'Kelola hak akses user',
                ],
            ],
        ];
    }

    /**
     * Flat list of every permission key.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        $keys = [];

        foreach (self::catalog() as $group) {
            foreach (array_keys($group['permissions']) as $key) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Default permissions per role.
     *
     * @return array<string, array<int, string>>
     */
    public static function defaults(): array
    {
        return [
            'manager' => self::keys(),
            'staff' => [
                'view_dashboard',
                'view_projects',
                'view_clients',
                'view_mom',
                'manage_mom',
                'manage_tasks',
                'view_mom_leave',
                'view_tickets',
            ],
        ];
    }

    /**
     * Permission keys currently assigned to a role.
     *
     * @return array<int, string>
     */
    public function permissionsForRole(string $role): array
    {
        if (! in_array($role, self::ROLES, true)) {
            return [];
        }

        return DB::table('role_permissions')
            ->where('role', $role)
            ->orderBy('permission_key')
            ->pluck('permission_key')
            ->all();
    }

    /**
     * Permission keys granted to one user.
     *
     * @return array<int, string>
     */
    public function permissionsForUser(User|int $user): array
    {
        $userId = $user instanceof User ? $user->id : $user;

        if (! Schema::hasTable('user_permissions')) {
            return [];
        }

        return DB::table('user_permissions')
            ->where('user_id', $userId)
            ->orderBy('permission_key')
            ->pluck('permission_key')
            ->all();
    }

    /**
     * Replace the permission set of one user.
     *
     * @param  array<int, string>  $keys
     */
    public function syncUser(int $userId, array $keys): void
    {
        $validKeys = self::keys();

        $keys = array_values(array_unique(array_intersect(
            array_map('strval', $keys),
            $validKeys
        )));

        $user = User::find($userId);

        // A manager must keep access control, otherwise nobody can undo a mistake.
        if ($user && $user->role === 'manager') {
            $keys = array_values(array_unique(array_merge(
                $keys,
                self::PROTECTED_MANAGER_PERMISSIONS
            )));
        }

        DB::transaction(function () use ($userId, $keys) {
            DB::table('user_permissions')->where('user_id', $userId)->delete();

            $rows = array_map(fn (string $key) => [
                'user_id' => $userId,
                'permission_key' => $key,
                'created_at' => now(),
                'updated_at' => now(),
            ], $keys);

            if ($rows !== []) {
                DB::table('user_permissions')->insert($rows);
            }
        });
    }

    /**
     * Replace a user's permissions with the defaults of the given role.
     */
    public function resetForRole(User $user, string $role): void
    {
        $keys = $this->permissionsForRole($role);

        if ($keys === []) {
            $keys = self::defaults()[$role] ?? [];
        }

        $this->syncUser((int) $user->id, $keys);
    }

    /**
     * Give a brand new user the default permissions of their role.
     */
    public function seedDefaultsFor(User $user): void
    {
        if (! Schema::hasTable('user_permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }

        if (DB::table('user_permissions')->where('user_id', $user->id)->exists()) {
            return;
        }

        $keys = $this->permissionsForRole((string) $user->role);

        if ($keys === []) {
            $keys = self::defaults()[$user->role] ?? [];
        }

        $now = now();

        $rows = array_map(fn (string $key) => [
            'user_id' => $user->id,
            'permission_key' => $key,
            'created_at' => $now,
            'updated_at' => $now,
        ], $keys);

        if ($rows !== []) {
            DB::table('user_permissions')->insert($rows);
        }
    }
}
