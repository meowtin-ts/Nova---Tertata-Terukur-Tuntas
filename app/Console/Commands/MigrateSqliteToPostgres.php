<?php

namespace App\Console\Commands;

use App\Support\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MigrateSqliteToPostgres extends Command
{
    protected $signature = 'nova:migrate-sqlite
                            {--dry-run : Simulasi migrasi tanpa mengubah database PostgreSQL atau S3}
                            {--sync-passwords : Timpa password hash user yang sudah ada dengan hash dari SQLite}';

    protected $description = 'Salin data lama dari database/database.sqlite (koneksi sqlite_lama) ke PostgreSQL secara idempoten, sinkronkan sequence, dan transfer media lokal.';

    private array $missingFiles = [];
    private array $uploadedFiles = [];
    private array $localOnlyFiles = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $syncPasswords = (bool) $this->option('sync-passwords');

        $sqlitePath = config('database.connections.sqlite_lama.database');
        if (!$sqlitePath || !is_file($sqlitePath)) {
            $this->error("File SQLite tidak ditemukan: {$sqlitePath}");
            return self::FAILURE;
        }

        $pgConn = DB::connection('pgsql');
        $sqliteConn = DB::connection('sqlite_lama');

        $tablesToReport = [
            'users',
            'clients',
            'projects',
            'minutes_of_meetings',
            'project_tasks',
            'project_documents',
            'notifications',
            'audio_tracks',
        ];

        $beforeCounts = $this->collectPgCounts($pgConn, $tablesToReport);

        $sqliteUsersTable = Schema::connection('sqlite_lama')->hasTable('users') ? 'users' : 'Users';

        $this->info($dryRun ? '[DRY RUN] Memulai simulasi migrasi SQLite -> PostgreSQL...' : 'Memulai migrasi data SQLite -> PostgreSQL...');

        $userMap = [];
        $clientMap = [];
        $projectMap = [];
        $stats = [
            'users_inserted' => 0,
            'users_matched' => 0,
            'clients_inserted' => 0,
            'clients_matched' => 0,
            'projects_inserted' => 0,
            'projects_matched' => 0,
            'moms_inserted' => 0,
            'moms_matched' => 0,
            'tasks_inserted' => 0,
            'tasks_matched' => 0,
            'docs_inserted' => 0,
            'docs_matched' => 0,
        ];

        $runMigration = function () use (
            $pgConn,
            $sqliteConn,
            $sqliteUsersTable,
            $dryRun,
            $syncPasswords,
            &$userMap,
            &$clientMap,
            &$projectMap,
            &$stats
        ) {
            // 1. USERS (match by email, carry password hash as-is on insert, remap manager_id in pass 2)
            $oldUsers = $sqliteConn->table($sqliteUsersTable)->orderBy('id')->get();
            foreach ($oldUsers as $oldUser) {
                $email = strtolower(trim((string) $oldUser->email));
                $existing = $pgConn->table('users')->whereRaw('LOWER(email) = ?', [$email])->first();

                $photoPath = $this->transferMediaReference($oldUser->photo ?? null, 'users', $dryRun, keepBasename: true);
                $bannerPath = $this->transferMediaReference($oldUser->banner ?? null, 'banners', $dryRun, keepBasename: true);

                if ($existing) {
                    $userMap[(int) $oldUser->id] = (int) $existing->id;
                    $stats['users_matched']++;

                    if (!$dryRun) {
                        $updates = [];
                        if (empty($existing->photo) && $photoPath) {
                            $updates['photo'] = $photoPath;
                        }
                        if (empty($existing->banner) && $bannerPath) {
                            $updates['banner'] = $bannerPath;
                        }
                        if (empty($existing->pic_user) && !empty($oldUser->pic_user)) {
                            $updates['pic_user'] = $oldUser->pic_user;
                        }
                        if (empty($existing->email_verified_at) && !empty($oldUser->email_verified_at)) {
                            $updates['email_verified_at'] = $oldUser->email_verified_at;
                        }
                        if ($syncPasswords && !empty($oldUser->password)) {
                            $updates['password'] = $oldUser->password;
                        }
                        if (!empty($updates)) {
                            $updates['updated_at'] = now();
                            $pgConn->table('users')->where('id', $existing->id)->update($updates);
                        }
                    }
                } else {
                    $stats['users_inserted']++;
                    if ($dryRun) {
                        $userMap[(int) $oldUser->id] = (int) $oldUser->id;
                    } else {
                        $newId = $pgConn->table('users')->insertGetId([
                            'name' => $oldUser->name,
                            'email' => $oldUser->email,
                            'email_verified_at' => $oldUser->email_verified_at ?? null,
                            'password' => $oldUser->password,
                            'remember_token' => $oldUser->remember_token ?? null,
                            'role' => $oldUser->role ?? 'staff',
                            'manager_id' => null,
                            'pic_user' => $oldUser->pic_user ?? null,
                            'photo' => $photoPath,
                            'photo_pos_x' => $oldUser->photo_pos_x ?? 50,
                            'photo_pos_y' => $oldUser->photo_pos_y ?? 50,
                            'photo_zoom' => $oldUser->photo_zoom ?? 1,
                            'banner' => $bannerPath,
                            'banner_pos_x' => $oldUser->banner_pos_x ?? 50,
                            'banner_pos_y' => $oldUser->banner_pos_y ?? 50,
                            'banner_zoom' => $oldUser->banner_zoom ?? 1,
                            'created_at' => $oldUser->created_at ?? now(),
                            'updated_at' => $oldUser->updated_at ?? now(),
                        ]);
                        $userMap[(int) $oldUser->id] = (int) $newId;
                    }
                }
            }

            // Pass 2: Remap manager_id for users
            if (!$dryRun) {
                foreach ($oldUsers as $oldUser) {
                    if (!empty($oldUser->manager_id) && isset($userMap[(int) $oldUser->id], $userMap[(int) $oldUser->manager_id])) {
                        $targetId = $userMap[(int) $oldUser->id];
                        $targetManagerId = $userMap[(int) $oldUser->manager_id];
                        $current = $pgConn->table('users')->where('id', $targetId)->value('manager_id');
                        if ($current === null && $targetId !== $targetManagerId) {
                            $pgConn->table('users')->where('id', $targetId)->update(['manager_id' => $targetManagerId]);
                        }
                    }
                }
            }

            // 2. CLIENTS
            if (Schema::connection('sqlite_lama')->hasTable('clients')) {
                $oldClients = $sqliteConn->table('clients')->orderBy('id')->get();
                foreach ($oldClients as $oldClient) {
                    $existing = $pgConn->table('clients')
                        ->where('client_code', $oldClient->client_code)
                        ->first();

                    if ($existing) {
                        $clientMap[(int) $oldClient->id] = (int) $existing->id;
                        $stats['clients_matched']++;
                    } else {
                        $stats['clients_inserted']++;
                        if ($dryRun) {
                            $clientMap[(int) $oldClient->id] = (int) $oldClient->id;
                        } else {
                            $newId = $pgConn->table('clients')->insertGetId([
                                'client_code' => $oldClient->client_code,
                                'client_name' => $oldClient->client_name,
                                'client_type' => $oldClient->client_type ?? null,
                                'pic_name' => $oldClient->pic_name ?? null,
                                'email' => $oldClient->email ?? null,
                                'phone' => $oldClient->phone ?? null,
                                'address' => $oldClient->address ?? null,
                                'status' => $oldClient->status ?? 'active',
                                'created_at' => $oldClient->created_at ?? now(),
                                'updated_at' => $oldClient->updated_at ?? now(),
                            ]);
                            $clientMap[(int) $oldClient->id] = (int) $newId;
                        }
                    }
                }
            }

            // 3. PROJECTS
            if (Schema::connection('sqlite_lama')->hasTable('projects')) {
                $oldProjects = $sqliteConn->table('projects')->orderBy('id')->get();
                foreach ($oldProjects as $oldProj) {
                    $existing = $pgConn->table('projects')
                        ->where('project_code', $oldProj->project_code)
                        ->first();

                    if ($existing) {
                        $projectMap[(int) $oldProj->id] = (int) $existing->id;
                        $stats['projects_matched']++;
                    } else {
                        $stats['projects_inserted']++;
                        if ($dryRun) {
                            $projectMap[(int) $oldProj->id] = (int) $oldProj->id;
                        } else {
                            $mappedClientId = $clientMap[(int) $oldProj->client_id] ?? null;
                            if ($mappedClientId === null) {
                                continue;
                            }
                            $mappedCreatedBy = $oldProj->created_by ? ($userMap[(int) $oldProj->created_by] ?? null) : null;
                            $mappedUpdatedBy = $oldProj->updated_by ? ($userMap[(int) $oldProj->updated_by] ?? null) : null;

                            $newId = $pgConn->table('projects')->insertGetId([
                                'project_code' => $oldProj->project_code,
                                'project_name' => $oldProj->project_name,
                                'client_id' => $mappedClientId,
                                'description' => $oldProj->description ?? null,
                                'start_date' => $this->normalizeDate($oldProj->start_date ?? null),
                                'end_date' => $this->normalizeDate($oldProj->end_date ?? null),
                                'status' => $oldProj->status ?? 'planning',
                                'phase' => $oldProj->phase ?? 'pra',
                                'project_type' => $oldProj->project_type ?? null,
                                'priority' => $oldProj->priority ?? 'medium',
                                'progress' => (int) ($oldProj->progress ?? 0),
                                'contract_number' => $oldProj->contract_number ?? null,
                                'contract_value' => $oldProj->contract_value ?? null,
                                'wbs_code' => $oldProj->wbs_code ?? null,
                                'pic_internal' => $oldProj->pic_internal ?? null,
                                'pic_client' => $oldProj->pic_client ?? null,
                                'risk_level' => $oldProj->risk_level ?? 'low',
                                'is_active' => (bool) ($oldProj->is_active ?? true),
                                'created_by' => $mappedCreatedBy,
                                'updated_by' => $mappedUpdatedBy,
                                'created_at' => $oldProj->created_at ?? now(),
                                'updated_at' => $oldProj->updated_at ?? now(),
                                'deleted_at' => $oldProj->deleted_at ?? null,
                            ]);
                            $projectMap[(int) $oldProj->id] = (int) $newId;
                        }
                    }
                }
            }

            // 4. MINUTES OF MEETINGS
            if (Schema::connection('sqlite_lama')->hasTable('minutes_of_meetings')) {
                $oldMoms = $sqliteConn->table('minutes_of_meetings')->orderBy('id')->get();
                foreach ($oldMoms as $oldMom) {
                    $mappedProjectId = $projectMap[(int) $oldMom->project_id] ?? null;
                    if ($mappedProjectId === null) {
                        continue;
                    }

                    $meetingDate = $this->normalizeDate($oldMom->meeting_date ?? null);
                    $existing = $pgConn->table('minutes_of_meetings')
                        ->where('project_id', $mappedProjectId)
                        ->where('meeting_date', $meetingDate)
                        ->where('meeting_time', $oldMom->meeting_time)
                        ->where('topic', $oldMom->topic)
                        ->first();

                    $attachments = $this->normalizeMomAttachments($oldMom->attachments ?? null, $dryRun);

                    if ($existing) {
                        $stats['moms_matched']++;
                    } else {
                        $stats['moms_inserted']++;
                        if (!$dryRun) {
                            $mappedCreatedBy = isset($oldMom->created_by) && $oldMom->created_by
                                ? ($userMap[(int) $oldMom->created_by] ?? null)
                                : null;

                            $pgConn->table('minutes_of_meetings')->insert([
                                'project_id' => $mappedProjectId,
                                'meeting_date' => $meetingDate,
                                'meeting_time' => $oldMom->meeting_time,
                                'location' => $oldMom->location ?? null,
                                'topic' => $oldMom->topic,
                                'participants' => $this->unwrapJsonString($oldMom->participants ?? ''),
                                'discussion_result' => $this->unwrapJsonString($oldMom->discussion_result ?? ''),
                                'developer_tasks' => $this->normalizeJsonField($oldMom->developer_tasks ?? null),
                                'client_tasks' => $this->normalizeJsonField($oldMom->client_tasks ?? null),
                                'attachments' => json_encode($attachments),
                                'note' => $this->unwrapJsonString($oldMom->note ?? null),
                                'created_by' => $mappedCreatedBy,
                                'created_at' => $oldMom->created_at ?? now(),
                                'updated_at' => $oldMom->updated_at ?? now(),
                            ]);
                        }
                    }
                }
            }

            // 5. PROJECT TASKS
            if (Schema::connection('sqlite_lama')->hasTable('project_tasks')) {
                $oldTasks = $sqliteConn->table('project_tasks')->orderBy('id')->get();
                foreach ($oldTasks as $oldTask) {
                    $mappedProjectId = $projectMap[(int) $oldTask->project_id] ?? null;
                    if ($mappedProjectId === null) {
                        continue;
                    }

                    $deadline = $this->normalizeDate($oldTask->deadline ?? null) ?? now()->toDateString();
                    $existing = $pgConn->table('project_tasks')
                        ->where('project_id', $mappedProjectId)
                        ->where('nama', $oldTask->nama ?? '')
                        ->where('deadline', $deadline)
                        ->first();

                    if ($existing) {
                        $stats['tasks_matched']++;
                    } else {
                        $stats['tasks_inserted']++;
                        if (!$dryRun) {
                            $mappedUserId = isset($oldTask->user_id) && $oldTask->user_id
                                ? ($userMap[(int) $oldTask->user_id] ?? null)
                                : null;
                            $mappedUpdatedBy = isset($oldTask->updated_by) && $oldTask->updated_by
                                ? ($userMap[(int) $oldTask->updated_by] ?? null)
                                : null;

                            $pgConn->table('project_tasks')->insert([
                                'project_id' => $mappedProjectId,
                                'note' => $oldTask->note ?? '-',
                                'deadline' => $deadline,
                                'status' => $oldTask->status ?? 'planning',
                                'phase' => $oldTask->phase ?? 'pra',
                                'nama' => $oldTask->nama ?? '-',
                                'updated_by' => $mappedUpdatedBy,
                                'user_id' => $mappedUserId,
                                'created_at' => $oldTask->created_at ?? now(),
                                'updated_at' => $oldTask->updated_at ?? now(),
                            ]);
                        }
                    }
                }
            }

            // 6. PROJECT DOCUMENTS
            if (Schema::connection('sqlite_lama')->hasTable('project_documents')) {
                $oldDocs = $sqliteConn->table('project_documents')->orderBy('id')->get();
                foreach ($oldDocs as $oldDoc) {
                    $mappedProjectId = $projectMap[(int) $oldDoc->project_id] ?? null;
                    if ($mappedProjectId === null) {
                        continue;
                    }

                    $normalizedPath = $this->transferMediaReference($oldDoc->file_path ?? null, 'documents', $dryRun, keepBasename: false);

                    $existing = $pgConn->table('project_documents')
                        ->where('project_id', $mappedProjectId)
                        ->where(function ($q) use ($oldDoc, $normalizedPath) {
                            $q->where('file_path', $normalizedPath ?? $oldDoc->file_path)
                                ->orWhere('name', $oldDoc->name);
                        })
                        ->first();

                    if ($existing) {
                        $stats['docs_matched']++;
                    } else {
                        $stats['docs_inserted']++;
                        if (!$dryRun) {
                            $pgConn->table('project_documents')->insert([
                                'project_id' => $mappedProjectId,
                                'name' => $oldDoc->name,
                                'file_path' => $normalizedPath ?? $oldDoc->file_path,
                                'description' => $oldDoc->description ?? null,
                                'created_at' => $oldDoc->created_at ?? now(),
                                'updated_at' => $oldDoc->updated_at ?? now(),
                            ]);
                        }
                    }
                }
            }
        };

        if ($dryRun) {
            $runMigration();
        } else {
            $pgConn->transaction($runMigration);
            $this->resetPostgresSequences($pgConn, $tablesToReport);
        }

        $afterCounts = $this->collectPgCounts($pgConn, $tablesToReport);

        $this->newLine();
        $this->info('Ringkasan Perubahan Baris PostgreSQL:');
        $rows = [];
        foreach ($tablesToReport as $tbl) {
            $rows[] = [$tbl, $beforeCounts[$tbl], $afterCounts[$tbl], $afterCounts[$tbl] - $beforeCounts[$tbl]];
        }
        $this->table(['Tabel', 'Sebelum', 'Sesudah', 'Selisih'], $rows);

        $this->info('Statistik Impor: ' . json_encode($stats));
        $this->info('Media diupload ke S3: ' . count($this->uploadedFiles));
        $this->info('Media lokal tersedia (S3 belum aktif/terkonfigurasi): ' . count($this->localOnlyFiles));

        if (!empty($this->missingFiles)) {
            $this->warn('File direferensikan di database namun tidak ditemukan di storage lokal:');
            foreach ($this->missingFiles as $missing) {
                $this->line('  - ' . $missing);
            }
        } else {
            $this->info('Semua file yang direferensikan ditemukan di storage lokal.');
        }

        return self::SUCCESS;
    }

    private function collectPgCounts($pgConn, array $tables): array
    {
        $counts = [];
        foreach ($tables as $tbl) {
            $counts[$tbl] = Schema::connection('pgsql')->hasTable($tbl)
                ? (int) $pgConn->table($tbl)->count()
                : 0;
        }
        return $counts;
    }

    private function resetPostgresSequences($pgConn, array $tables): void
    {
        foreach ($tables as $tbl) {
            if (!Schema::connection('pgsql')->hasTable($tbl)) {
                continue;
            }
            $seq = $pgConn->selectOne("SELECT pg_get_serial_sequence(?, 'id') AS seq", [$tbl]);
            if ($seq && !empty($seq->seq)) {
                $maxId = (int) ($pgConn->table($tbl)->max('id') ?? 0);
                if ($maxId > 0) {
                    $pgConn->statement("SELECT setval(?, ?, true)", [$seq->seq, $maxId]);
                } else {
                    $pgConn->statement("SELECT setval(?, 1, false)", [$seq->seq]);
                }
            }
        }
    }

    private function transferMediaReference(?string $rawPath, string $folder, bool $dryRun, bool $keepBasename = false): ?string
    {
        $rawPath = trim((string) $rawPath);
        if ($rawPath === '') {
            return null;
        }

        $basename = basename($rawPath);
        $folder = trim($folder, '/');
        $normalizedCloudPath = $folder . '/' . $basename;

        $publicDisk = Storage::disk('public');
        $localCandidates = array_values(array_unique([
            ltrim($rawPath, '/'),
            $normalizedCloudPath,
        ]));

        $foundLocalPath = null;
        foreach ($localCandidates as $candidate) {
            if ($publicDisk->exists($candidate)) {
                $foundLocalPath = $candidate;
                break;
            }
        }

        if (!$foundLocalPath) {
            $this->missingFiles[] = "{$folder}: {$rawPath}";
        } else {
            $cloudDiskName = MediaStorage::diskName();
            $cloudReady = !empty(config("filesystems.disks.{$cloudDiskName}.key"))
                && !empty(config("filesystems.disks.{$cloudDiskName}.secret"))
                && !empty(config("filesystems.disks.{$cloudDiskName}.bucket"))
                && !empty(config("filesystems.disks.{$cloudDiskName}.endpoint"));

            if ($cloudReady && MediaStorage::isCloud()) {
                if (!$dryRun) {
                    $cloudDisk = Storage::disk($cloudDiskName);
                    if (!$cloudDisk->exists($normalizedCloudPath)) {
                        $cloudDisk->put($normalizedCloudPath, $publicDisk->get($foundLocalPath), ['visibility' => 'public']);
                    }
                }
                $this->uploadedFiles[] = $normalizedCloudPath;
            } else {
                $this->localOnlyFiles[] = $foundLocalPath;
            }
        }

        return $keepBasename ? $basename : $normalizedCloudPath;
    }

    private function normalizeMomAttachments(?string $rawAttachments, bool $dryRun): array
    {
        $decoded = $this->decodePossiblyDoubleJson($rawAttachments);
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $fileRef) {
            $name = $this->transferMediaReference((string) $fileRef, 'minutes-of-meeting', $dryRun, keepBasename: true);
            if ($name) {
                $result[] = $name;
            }
        }
        return $result;
    }

    private function normalizeJsonField(?string $raw): string
    {
        $decoded = $this->decodePossiblyDoubleJson($raw);
        if (is_array($decoded)) {
            return json_encode($decoded, JSON_UNESCAPED_UNICODE);
        }
        return json_encode([]);
    }

    private function unwrapJsonString(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_string($decoded)) {
            return $decoded;
        }
        return $raw;
    }

    private function decodePossiblyDoubleJson(?string $raw): mixed
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $first = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_string($first)) {
            $second = json_decode($first, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $second;
            }
        }
        return json_last_error() === JSON_ERROR_NONE ? $first : [];
    }

    private function normalizeDate(?string $val): ?string
    {
        if (!$val) {
            return null;
        }
        try {
            return date('Y-m-d', strtotime($val));
        } catch (\Throwable $e) {
            return null;
        }
    }
}
