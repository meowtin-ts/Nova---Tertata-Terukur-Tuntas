<?php

namespace App\Observers;

use App\Models\AppSetting;
use App\Models\AudioTrack;
use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\ActivityLogger;
use App\Services\StorageCleanupService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActivityLogObserver
{
    public function created(Model $model): void
    {
        // UserSetting is auto-initialized on GET requests; only log explicit updates/changes.
        if ($model instanceof UserSetting) {
            return;
        }

        if ($model instanceof ProjectDocument) {
            $filename = basename((string) $model->file_path);
            ActivityLogger::record(
                action: 'upload',
                subject: $model,
                description: 'Mengunggah dokumen: ' . $filename,
                newValues: [
                    'name' => $model->name,
                    'file_path' => $filename,
                    'uploaded_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ],
            );
            return;
        }

        if ($model instanceof AudioTrack) {
            $filename = basename((string) ($model->filename ?: $model->path));
            ActivityLogger::record(
                action: 'upload',
                subject: $model,
                description: 'Mengunggah lagu: ' . $filename,
                newValues: [
                    'title' => $model->title,
                    'filename' => $filename,
                    'uploaded_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ],
            );
            return;
        }

        if ($model instanceof AppSetting) {
            ActivityLogger::record(
                action: 'setting_change',
                subject: $model,
                description: 'Menambahkan pengaturan: ' . ($model->setting_label ?: $model->setting_key),
                newValues: ActivityLogger::filterChangedAttributes($model->getAttributes()),
            );
            return;
        }

        $attributes = ActivityLogger::filterChangedAttributes($model->getAttributes());
        $description = 'Menambahkan ' . $this->moduleLabel($model) . ': ' . (ActivityLogger::resolveSubjectLabel($model) ?? '-');

        if ($model instanceof MinutesOfMeeting && !empty($model->attachments)) {
            $files = array_map('basename', StorageCleanupService::decodeFileList($model->attachments));
            $description .= ' (' . implode(', ', $files) . ')';
        } elseif ($model instanceof User && !empty($model->photo)) {
            $description .= ' (foto: ' . basename((string) $model->photo) . ')';
        }

        ActivityLogger::record(
            action: 'create',
            subject: $model,
            description: $description,
            newValues: $attributes,
        );
    }

    public function updated(Model $model): void
    {
        $changes = ActivityLogger::filterChangedAttributes($model->getChanges());

        // SoftDeletes sets deleted_at and triggers the deleted event separately.
        if ($changes === []) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $model->getOriginal($key);
        }

        if ($model instanceof AppSetting || $model instanceof UserSetting) {
            $label = ActivityLogger::resolveSubjectLabel($model) ?? 'Pengaturan';
            ActivityLogger::record(
                action: 'setting_change',
                subject: $model,
                description: 'Mengubah pengaturan: ' . $label,
                oldValues: $oldValues,
                newValues: $changes,
            );
            return;
        }

        if ($model instanceof ProjectDocument && array_key_exists('file_path', $changes)) {
            $oldName = $oldValues['file_path'] ? basename((string) $oldValues['file_path']) : null;
            $newName = $changes['file_path'] ? basename((string) $changes['file_path']) : null;
            $action = $oldName ? ($newName ? 'replace_file' : 'delete_file') : 'upload';

            ActivityLogger::record(
                action: $action,
                subject: $model,
                description: $this->fileChangeDescription('dokumen', $oldName, $newName),
                oldValues: array_merge($oldValues, ['file_name' => $oldName]),
                newValues: array_merge($changes, [
                    'file_name' => $newName,
                    'changed_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ]),
            );
            return;
        }

        if ($model instanceof AudioTrack && (array_key_exists('path', $changes) || array_key_exists('filename', $changes))) {
            $oldName = basename((string) ($oldValues['filename'] ?? $oldValues['path'] ?? $model->getOriginal('filename') ?? ''));
            $newName = basename((string) ($changes['filename'] ?? $changes['path'] ?? $model->filename ?? ''));

            ActivityLogger::record(
                action: 'replace_file',
                subject: $model,
                description: $this->fileChangeDescription('lagu', $oldName ?: null, $newName ?: null),
                oldValues: $oldValues,
                newValues: array_merge($changes, [
                    'changed_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ]),
            );
            return;
        }

        if ($model instanceof User && (array_key_exists('photo', $changes) || array_key_exists('banner', $changes))) {
            $field = array_key_exists('photo', $changes) ? 'photo' : 'banner';
            $oldFile = !empty($oldValues[$field]) ? basename((string) $oldValues[$field]) : null;
            $newFile = !empty($changes[$field]) ? basename((string) $changes[$field]) : null;

            $action = match (true) {
                $oldFile === null && $newFile !== null => 'upload',
                $oldFile !== null && $newFile === null => 'delete_file',
                default => 'replace_file',
            };

            $label = $field === 'photo' ? 'foto profil' : 'banner profil';
            ActivityLogger::record(
                action: $action,
                subject: $model,
                description: $this->fileChangeDescription($label, $oldFile, $newFile),
                oldValues: $oldValues,
                newValues: array_merge($changes, [
                    'changed_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ]),
            );
            return;
        }

        if ($model instanceof MinutesOfMeeting && array_key_exists('attachments', $changes)) {
            $oldFiles = array_map('basename', StorageCleanupService::decodeFileList($oldValues['attachments'] ?? []));
            $newFiles = array_map('basename', StorageCleanupService::decodeFileList($changes['attachments'] ?? []));

            $added = array_values(array_diff($newFiles, $oldFiles));
            $removed = array_values(array_diff($oldFiles, $newFiles));

            if ($added !== [] || $removed !== []) {
                $action = match (true) {
                    $added !== [] && $removed === [] => 'upload',
                    $added === [] && $removed !== [] => 'delete_file',
                    default => 'replace_file',
                };

                ActivityLogger::record(
                    action: $action,
                    subject: $model,
                    description: 'Memperbarui lampiran MoM (' . ($added !== [] ? '+' . implode(', ', $added) : '-' . implode(', ', $removed)) . ')',
                    oldValues: array_merge($oldValues, ['attachments' => $oldFiles]),
                    newValues: array_merge($changes, [
                        'attachments' => $newFiles,
                        'changed_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                    ]),
                );
                return;
            }
        }

        ActivityLogger::record(
            action: 'update',
            subject: $model,
            description: 'Memperbarui ' . $this->moduleLabel($model) . ': ' . (ActivityLogger::resolveSubjectLabel($model) ?? '-'),
            oldValues: $oldValues,
            newValues: $changes,
        );
    }

    public function deleted(Model $model): void
    {
        if (in_array(SoftDeletes::class, class_uses_recursive($model), true) && method_exists($model, 'isForceDeleting') && $model->isForceDeleting()) {
            // Handled in forceDeleted when permanently deleting an already active model.
            return;
        }

        $this->recordDeletion($model);
    }

    public function forceDeleted(Model $model): void
    {
        $this->recordDeletion($model);
    }

    private function recordDeletion(Model $model): void
    {
        $attributes = ActivityLogger::filterChangedAttributes($model->getAttributes());

        if ($model instanceof ProjectDocument) {
            $filename = basename((string) $model->file_path);
            ActivityLogger::record(
                action: 'delete_file',
                subject: $model,
                description: 'Menghapus dokumen: ' . $filename,
                oldValues: array_merge($attributes, [
                    'file_name' => $filename,
                    'deleted_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ]),
            );
            return;
        }

        if ($model instanceof AudioTrack) {
            $filename = basename((string) ($model->filename ?: $model->path));
            ActivityLogger::record(
                action: 'delete_file',
                subject: $model,
                description: 'Menghapus lagu: ' . $filename,
                oldValues: array_merge($attributes, [
                    'filename' => $filename,
                    'deleted_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                ]),
            );
            return;
        }

        if ($model instanceof AppSetting) {
            ActivityLogger::record(
                action: 'setting_change',
                subject: $model,
                description: 'Menghapus pengaturan: ' . ($model->setting_label ?: $model->setting_key),
                oldValues: $attributes,
            );
            return;
        }

        if ($model instanceof UserSetting) {
            return;
        }

        ActivityLogger::record(
            action: 'delete',
            subject: $model,
            description: 'Menghapus ' . $this->moduleLabel($model) . ': ' . (ActivityLogger::resolveSubjectLabel($model) ?? '-'),
            oldValues: $attributes,
        );
    }

    private function moduleLabel(Model $model): string
    {
        return match (true) {
            $model instanceof Project => 'project',
            $model instanceof Client => 'client',
            $model instanceof MinutesOfMeeting => 'Minutes of Meeting',
            $model instanceof ProjectTask => 'tugas project',
            $model instanceof ProjectDocument => 'dokumen project',
            $model instanceof User => 'pengguna',
            $model instanceof AudioTrack => 'lagu',
            $model instanceof AppSetting,
            $model instanceof UserSetting => 'pengaturan',
            default => 'data',
        };
    }

    private function fileChangeDescription(string $label, ?string $oldName, ?string $newName): string
    {
        if ($oldName === null && $newName !== null) {
            return "Mengunggah {$label}: {$newName}";
        }

        if ($oldName !== null && $newName === null) {
            return "Menghapus {$label}: {$oldName}";
        }

        return "Mengganti {$label}: {$oldName} → {$newName}";
    }
}
