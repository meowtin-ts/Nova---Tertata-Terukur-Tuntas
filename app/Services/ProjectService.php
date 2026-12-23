<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handles Project creation, updates, document uploads, and task synchronization.
 */
class ProjectService
{
    public function getIndexStats(): array
    {
        $statusCounts = Project::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $planing = (int) ($statusCounts['planning'] ?? 0);
        $progress = (int) ($statusCounts['running'] ?? 0);
        $done = (int) ($statusCounts['completed'] ?? 0);
        $cancelled = (int) ($statusCounts['cancelled'] ?? 0);

        return [
            'planing' => $planing,
            'stats' => [
                'planing' => $planing,
                'running' => $progress,
                'completed' => $done,
                'cancelled' => $cancelled,
            ],
            'clients' => Client::orderBy('client_name')->get(['id', 'client_name']),
        ];
    }

    public function createProject(Request $request, User $actor): Project
    {
        return DB::transaction(function () use ($request, $actor) {
            $projectCode = $this->resolveProjectCode($request);
            $client = Client::findOrFail($request->client_id);

            $project = Project::create([
                'project_code' => $projectCode,
                'project_name' => $request->project_name,
                'client_id' => $request->client_id,
                'description' => $request->description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'project_type' => $request->project_type,
                'priority' => $request->priority ?? 'medium',
                'status' => $request->input('status', 'planning'),
                'phase' => $request->input('phase', 'pra'),
                'progress' => max(0, min(100, (int) $request->input('progress', 0))),
                'created_by' => $actor->id,
                'pic_client' => $client->pic_name,
                'pic_internal' => $actor->pic_user,
            ]);

            $this->syncTasksOnCreate($project, $request->input('client_tasks', []), $actor);
            $this->storeDocumentsOnCreate($project, $request);

            NotificationService::notifyProjectCreated($project, $actor->id);

            return $project;
        });
    }

    public function updateProject(Request $request, Project $project, User $actor): Project
    {
        return DB::transaction(function () use ($request, $project, $actor) {
            $updateData = $request->only([
                'project_name',
                'client_id',
                'project_type',
                'priority',
                'status',
                'phase',
                'progress',
                'start_date',
                'end_date',
                'description',
            ]);

            if (array_key_exists('progress', $updateData)) {
                if ($updateData['progress'] === null || $updateData['progress'] === '') {
                    unset($updateData['progress']);
                } else {
                    $updateData['progress'] = max(0, min(100, (int) $updateData['progress']));
                }
            }
            $updateData['updated_by'] = $actor->id;

            $project->update($updateData);

            $this->syncDocumentsOnUpdate($project, $request);
            $this->syncTasksOnUpdate($project, $request->input('client_tasks', []), $actor);

            NotificationService::notifyProjectUpdated($project, $actor->id);

            return $project;
        });
    }

    /**
     * Nama file unduhan untuk sebuah dokumen project (nama asli + ekstensi dari path).
     */
    public function documentDownloadName(ProjectDocument $document): string
    {
        $extension = pathinfo((string) $document->file_path, PATHINFO_EXTENSION);

        return $document->name . ($extension ? '.' . $extension : '');
    }

    /**
     * Kirim file dokumen project ke browser/klien. Null kalau file fisik tidak ada.
     */
    public function downloadDocument(ProjectDocument $document): ?Response
    {
        return MediaStorage::serveFile(
            (string) $document->file_path,
            'documents',
            $this->documentDownloadName($document),
            0
        );
    }

    /**
     * Hapus dokumen project (baris DB permanen + file fisik dijadwalkan dihapus
     * lewat MediaAwareEloquentBuilder/StorageCleanupService).
     */
    public function deleteDocument(ProjectDocument $document): void
    {
        $document->delete();
    }

    private function resolveProjectCode(Request $request): string
    {
        if ($request->filled('project_code')) {
            return (string) $request->input('project_code');
        }

        $year = date('Y');
        $last = Project::withTrashed()
            ->whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $lastNum = $last && preg_match('/(\d+)$/', (string) $last->project_code, $m) ? (int) $m[1] : 0;

        return 'PRJ-' . $year . '-' . str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
    }

    private function resolveTaskAssigneeIds(array $item, ?ProjectTask $existingTask, User $actor): array
    {
        $rawIds = [];
        if (isset($item['user_ids']) && is_array($item['user_ids'])) {
            $rawIds = $item['user_ids'];
        } elseif (!empty($item['user_id'])) {
            $rawIds = is_array($item['user_id']) ? $item['user_id'] : [$item['user_id']];
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), fn (int $id) => $id > 0)));
        if ($ids !== []) {
            return $ids;
        }

        if ($existingTask) {
            $existingIds = $existingTask->assigneeIds();
            if ($existingIds !== []) {
                return $existingIds;
            }
        }

        return [(int) $actor->id];
    }

    private function syncTasksOnCreate(Project $project, mixed $rawTasks, User $actor): void
    {
        if (!is_array($rawTasks)) {
            return;
        }

        foreach ($rawTasks as $item) {
            if (!empty($item['nama']) || !empty($item['note'])) {
                $assigneeIds = $this->resolveTaskAssigneeIds($item, null, $actor);
                $task = ProjectTask::create([
                    'project_id' => $project->id,
                    'note' => $item['note'] ?: ($item['nama'] ?? '-'),
                    'deadline' => !empty($item['deadline']) ? $item['deadline'] : now(),
                    'status' => 'planning',
                    'nama' => $item['nama'] ?: ($item['note'] ?? '-'),
                    'updated_by' => $actor->id,
                    'user_id' => $assigneeIds[0],
                ]);
                $task->assignees()->sync($assigneeIds);

                NotificationService::notifyTaskAssigned($task, $actor->id, $assigneeIds);
            }
        }
    }

    private function storeDocumentsOnCreate(Project $project, Request $request): void
    {
        if (!$request->has('client_documents')) {
            return;
        }

        $storedDocuments = [];
        foreach ($request->client_documents as $index => $item) {
            $file = $request->file("client_documents.$index.project_file");
            if (!$file) {
                continue;
            }

            $docName = trim((string) ($item['document_name'] ?? ''));
            $displayName = $docName !== '' ? $docName : $file->getClientOriginalName();
            $path = MediaStorage::storeUploaded($file, 'documents');

            if (!$path) {
                foreach ($storedDocuments as $storedDocument) {
                    MediaStorage::deleteStored($storedDocument, 'documents');
                }

                throw ValidationException::withMessages([
                    "client_documents.{$index}.project_file" => MediaStorage::uploadFailureMessage(
                        "Dokumen \"{$displayName}\" gagal diunggah ke storage, jadi project tidak disimpan"
                    ) . ' Periksa format/ukuran berkas dan konfigurasi bucket, lalu coba lagi.',
                ]);
            }

            $storedDocuments[] = $path;

            ProjectDocument::create([
                'project_id' => $project->id,
                'name' => $displayName,
                'description' => $item['document_description'] ?? null,
                'file_path' => $path,
            ]);
        }
    }

    private function syncDocumentsOnUpdate(Project $project, Request $request): void
    {
        if (!$request->has('client_document')) {
            return;
        }

        $storedDocuments = [];
        foreach ($request->client_document as $index => $item) {
            $docName = trim((string) ($item['document_name'] ?? ''));
            $data = [
                'project_id' => $project->id,
                'description' => $item['description_document'] ?? null,
                'name' => $docName,
            ];

            if (isset($item['project_file']) && $item['project_file'] instanceof UploadedFile) {
                $file = $item['project_file'];
                if ($data['name'] === '') {
                    $data['name'] = $file->getClientOriginalName();
                }

                $path = MediaStorage::storeUploaded($file, 'documents');
                if (!$path) {
                    foreach ($storedDocuments as $storedDocument) {
                        MediaStorage::deleteStored($storedDocument, 'documents');
                    }

                    throw ValidationException::withMessages([
                        "client_document.{$index}.project_file" => MediaStorage::uploadFailureMessage(
                            "Dokumen \"{$data['name']}\" gagal diunggah ke storage, jadi perubahan project tidak disimpan"
                        ) . ' Periksa format/ukuran berkas dan konfigurasi bucket, lalu coba lagi.',
                    ]);
                }

                $storedDocuments[] = $path;
                $data['file_path'] = $path;
            }

            if (!empty($item['id'])) {
                if ($data['name'] === '') {
                    unset($data['name']);
                }
                $document = ProjectDocument::where('project_id', $project->id)->find($item['id']);
                $document?->update($data);
            } elseif (!empty($data['file_path'])) {
                ProjectDocument::create($data);
            }
        }
    }

    private function syncTasksOnUpdate(Project $project, mixed $rawTasks, User $actor): void
    {
        if (!is_array($rawTasks)) {
            return;
        }

        foreach ($rawTasks as $taskItem) {
            if (empty($taskItem['id']) && empty($taskItem['nama']) && empty($taskItem['note'])) {
                continue;
            }

            $existingTask = !empty($taskItem['id'])
                ? ProjectTask::with('assignees:id')->where('project_id', $project->id)->find($taskItem['id'])
                : null;

            // Jangan mengubah task milik project lain lewat id yang dikirim dari form.
            if (!empty($taskItem['id']) && !$existingTask) {
                continue;
            }

            $nextTaskStatus = $taskItem['status'] ?? ($existingTask->status ?? 'planning');
            $prevTaskStatus = null;

            if ($nextTaskStatus === 'completed') {
                $prevTaskStatus = ($existingTask && in_array($existingTask->status, ['planning', 'running'], true))
                    ? $existingTask->status
                    : (in_array($existingTask?->previous_status, ['planning', 'running'], true) ? $existingTask->previous_status : 'running');
            }

            $assigneeIds = $this->resolveTaskAssigneeIds($taskItem, $existingTask, $actor);

            $taskPayload = [
                'project_id' => $project->id,
                'note' => !empty($taskItem['note']) ? $taskItem['note'] : ($taskItem['nama'] ?? ($existingTask->note ?? '-')),
                'deadline' => !empty($taskItem['deadline']) ? $taskItem['deadline'] : ($existingTask->deadline ?? now()),
                'status' => $nextTaskStatus,
                'previous_status' => $prevTaskStatus,
                'nama' => !empty($taskItem['nama']) ? $taskItem['nama'] : ($taskItem['note'] ?? ($existingTask->nama ?? '-')),
                'updated_by' => $actor->id,
                'user_id' => $assigneeIds[0],
            ];

            if ($existingTask) {
                $oldIds = $existingTask->assigneeIds();
                $existingTask->update($taskPayload);
                $task = $existingTask;
                $task->assignees()->sync($assigneeIds);

                $addedIds = array_values(array_diff($assigneeIds, $oldIds));
                if ($addedIds !== []) {
                    NotificationService::notifyTaskAssigned($task, $actor->id, $addedIds);
                }
            } else {
                $task = ProjectTask::create($taskPayload);
                $task->assignees()->sync($assigneeIds);
                NotificationService::notifyTaskAssigned($task, $actor->id, $assigneeIds);
            }
        }
    }
}
