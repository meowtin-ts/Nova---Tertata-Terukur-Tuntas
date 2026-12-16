<?php

namespace App\Services;

use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Handles User Management creation, updates, and safe cascading deletion.
 */
class UserManagementService
{
    public function createUser(array $validated, ?UploadedFile $photo): array
    {
        if ($photo) {
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $photo->getClientOriginalName());
            if (!MediaStorage::storeUploaded($photo, 'users', $filename)) {
                return [
                    'ok' => false,
                    'error' => MediaStorage::uploadFailureMessage('Foto user gagal diunggah ke storage, jadi user tidak disimpan'),
                ];
            }
            $validated['photo'] = $filename;
        }

        $validated['manager_id'] = $validated['role'] === 'staff' ? ($validated['manager_id'] ?? null) : null;
        $validated['password'] = Hash::make($validated['password']);
        $validated['pic_user'] = $validated['pic_user'] ?? strtoupper(substr(preg_replace('/\s+/', '', $validated['name']), 0, 6));

        return [
            'ok' => true,
            'user' => User::create($validated),
        ];
    }

    public function updateUser(User $target, array $validated, ?UploadedFile $photo): array
    {
        if ($photo) {
            $stored = MediaStorage::storeUploaded($photo, 'users');
            if (!$stored) {
                return [
                    'ok' => false,
                    'error' => MediaStorage::uploadFailureMessage('Foto user gagal diunggah ke storage, jadi perubahan tidak disimpan'),
                ];
            }
            $validated['photo'] = basename($stored);
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if ($validated['role'] !== 'staff') {
            $validated['manager_id'] = null;
        }

        $target->update($validated);

        return [
            'ok' => true,
            'user' => $target->fresh(),
        ];
    }

    public function deleteUser(User $user): void
    {
        DB::transaction(function () use ($user) {
            $userId = $user->id;

            $nullableRefs = [
                ['users', 'manager_id'],
                ['minutes_of_meetings', 'created_by'],
                ['projects', 'created_by'],
                ['projects', 'updated_by'],
                ['project_tasks', 'updated_by'],
                ['notifications', 'actor_id'],
                ['audio_tracks', 'uploaded_by'],
                ['app_settings', 'updated_by'],
            ];

            foreach ($nullableRefs as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $userId)->update([$column => null]);
                }
            }

            $ownedRows = [
                ['project_tasks', 'user_id'],
                ['notifications', 'user_id'],
                ['user_settings', 'user_id'],
                ['chatbot_messages', 'user_id'],
                ['chatbot_conversations', 'user_id'],
                ['sessions', 'user_id'],
            ];

            foreach ($ownedRows as [$table, $column]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $userId)->delete();
                }
            }

            $user->delete();
        });
    }
}
