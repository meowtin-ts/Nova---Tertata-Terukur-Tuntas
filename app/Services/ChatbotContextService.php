<?php

namespace App\Services;

use App\Models\Client;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Builds role-aware workspace context, active-page context, and document excerpts
 * for the Nova AI chatbot. All data is scoped with the same visibleTo() rules
 * used by the rest of the application.
 */
class ChatbotContextService
{
    public function __construct(private DocumentTextExtractor $extractor)
    {
    }

    /**
     * Only accept an internal application path (used for "from page" context).
     */
    public function sanitizeFromPath(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }

        $path = parse_url($raw, PHP_URL_PATH);
        if (!is_string($path) || $path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
            return '';
        }

        $path = '/' . trim($path, '/');
        if ($path === '/support/chatbot' || str_starts_with($path, '/support/chatbot/')) {
            return '';
        }

        return Str::limit($path, 190, '');
    }

    /**
     * Lightweight page info stored in the initial chatbot payload.
     */
    public function previewPageContext(?User $user, string $fromPath): array
    {
        $path = $this->sanitizeFromPath($fromPath);
        if ($path === '') {
            return [
                'label' => 'Chatbot',
                'module' => 'chatbot',
                'path' => '',
                'entity_type' => null,
                'entity_id' => null,
            ];
        }

        $info = $this->parsePath($path);

        return [
            'label' => $info['label'],
            'module' => $info['module'],
            'path' => $path,
            'entity_type' => $info['entity_type'],
            'entity_id' => $info['entity_id'],
        ];
    }

    /**
     * Full context for an AI request: workspace counts/lists, active page details,
     * page-linked documents, and optional uploaded documents.
     */
    public function buildContext(User $user, array $pageInput = [], UploadedFile|array|null $attachment = null): array
    {
        $page = $this->resolvePageContext($user, $pageInput);
        $documents = $page['documents'];
        $documentErrors = $page['document_errors'];

        $uploads = $attachment instanceof UploadedFile
            ? [$attachment]
            : (is_array($attachment) ? $attachment : []);

        foreach (array_slice($uploads, 0, 5) as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            $result = $this->extractor->extractUploadedFile($file);
            if ($result['ok']) {
                $documents[] = [
                    'name' => $result['name'],
                    'text' => $result['text'],
                    'chars' => $result['chars'],
                    'source' => 'upload',
                ];
            } else {
                $documentErrors[] = ['name' => $result['name'], 'error' => $result['error']];
            }
        }

        return $this->buildUserContext($user, $page, $documents, $documentErrors);
    }

    /**
     * Resolve the active page (module, label, entity summary) and allowed attached documents.
     */
    public function resolvePageContext(?User $user, array $input = []): array
    {
        $path = $this->sanitizeFromPath((string) ($input['path'] ?? ''));
        $info = $path !== ''
            ? $this->parsePath($path)
            : [
                'module' => 'chatbot',
                'label' => 'Chatbot',
                'route' => 'chatbot.index',
                'entity_type' => null,
                'entity_id' => null,
                'is_detail' => false,
            ];

        $page = [
            'module' => $info['module'],
            'label' => $info['label'],
            'path' => $path,
            'route' => $info['route'],
            'is_detail' => (bool) $info['is_detail'],
            'summary' => '',
            'documents' => [],
            'document_errors' => [],
        ];

        if ($user && $info['entity_type'] !== null && $info['entity_id'] !== null) {
            return $this->describeEntity($user, $info['entity_type'], (int) $info['entity_id'], $page);
        }

        return $page;
    }

    private function parsePath(string $path): array
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/')), fn ($s) => $s !== ''));
        $first = $segments[0] ?? '';
        $second = $segments[1] ?? '';
        $third = $segments[2] ?? '';

        $modules = [
            '' => ['module' => 'dashboard', 'label' => 'Dashboard', 'route' => 'dashboard'],
            'project' => ['module' => 'project', 'label' => 'Project', 'route' => 'project.index', 'entity_type' => 'project'],
            'client' => ['module' => 'client', 'label' => 'Client', 'route' => 'client', 'entity_type' => 'client'],
            'minutes-of-meeting' => ['module' => 'minutes-of-meeting', 'label' => 'Minutes of Meeting', 'route' => 'minutes-of-meeting.index', 'entity_type' => 'mom'],
            'manager-report' => ['module' => 'manager-report', 'label' => 'Manager Report', 'route' => 'manager-report'],
            'activity-logs' => ['module' => 'activity-log', 'label' => 'Activity Log', 'route' => 'activity-logs.index', 'entity_type' => 'activity_log'],
            'user-management' => ['module' => 'user-management', 'label' => 'User Management', 'route' => 'user-management', 'entity_type' => 'user'],
            'profile' => ['module' => 'profile', 'label' => 'Profile', 'route' => 'profile.index', 'entity_type' => 'profile'],
            'settings' => ['module' => 'settings', 'label' => 'Settings', 'route' => 'settings.index'],
            'support' => ['module' => 'chatbot', 'label' => 'Chatbot', 'route' => 'chatbot.index'],
        ];

        $entry = $modules[$first] ?? [
            'module' => $first !== '' ? $first : 'dashboard',
            'label' => Str::headline($first !== '' ? $first : 'Dashboard'),
            'route' => null,
        ];

        $label = $entry['label'];
        $entityType = null;
        $entityId = null;
        $isDetail = false;

        if (ctype_digit($second) && !empty($entry['entity_type'])) {
            $entityType = $entry['entity_type'];
            $entityId = (int) $second;
            $isDetail = $third === '' || $third === 'edit';
            if ($third === 'edit') {
                $label .= ' (Edit)';
            } elseif ($first === 'minutes-of-meeting' && $third === '') {
                $label = 'Detail Minutes of Meeting';
            } elseif ($first === 'project' && $third === '') {
                $label = 'Detail Project';
            } elseif ($first === 'client' && $third === '') {
                $label = 'Detail Client';
            }
        } elseif ($second === 'create') {
            $label = 'Buat ' . $label . ' Baru';
        }

        return [
            'module' => $entry['module'],
            'label' => $label,
            'route' => $entry['route'] ?? null,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'is_detail' => $isDetail,
        ];
    }

    private function describeEntity(User $user, string $type, int $id, array $page): array
    {
        $teamIds = $user->teamMemberIdsWithSelf();

        if ($type === 'project') {
            $project = Project::query()->visibleTo($user, $teamIds)->with('client')->find($id);
            if (!$project) {
                $page['summary'] = 'Data project tidak ditemukan atau tidak dapat diakses oleh peran Anda.';
                return $page;
            }

            $tasks = ProjectTask::where('project_id', $project->id);
            $doneCount = (clone $tasks)->where('status', 'completed')->count();
            $openCount = (clone $tasks)->where('status', '!=', 'completed')->count();

            $lines = [
                'Nama project: ' . $project->project_name . ($project->project_code ? " (kode {$project->project_code})" : ''),
                'Klien: ' . ($project->client->client_name ?? '-'),
                'Status: ' . ($project->status ?: '-') . '; fase: ' . ($project->phase ?: '-') . '; progres: ' . (int) $project->progress . '%',
                'Prioritas: ' . ($project->priority ?: '-') . '; level risiko: ' . ($project->risk_level ?: '-'),
            ];

            if ($project->start_date || $project->end_date) {
                $lines[] = 'Periode: ' . ($project->start_date?->format('d M Y') ?? '-') . ' s/d ' . ($project->end_date?->format('d M Y') ?? '-');
            }
            if (!empty($project->description)) {
                $lines[] = 'Deskripsi: ' . Str::limit(trim(strip_tags((string) $project->description)), 600);
            }
            $lines[] = "Tugas: {$doneCount} selesai, {$openCount} belum selesai";

            $openTasks = (clone $tasks)->where('status', '!=', 'completed')
                ->orderBy('deadline')
                ->limit(6)
                ->get(['nama', 'status', 'deadline'])
                ->map(fn ($t) => '- ' . $t->nama . ' (' . ($t->status ?: '-') . ($t->deadline ? ', tenggat ' . $t->deadline->format('d M Y') : '') . ')')
                ->all();
            if ($openTasks !== []) {
                $lines[] = "Tugas belum selesai di project ini:\n" . implode("\n", $openTasks);
            }

            $documents = ProjectDocument::where('project_id', $project->id)
                ->orderByDesc('id')
                ->limit(10)
                ->get(['name', 'file_path', 'description']);

            if ($documents->isNotEmpty()) {
                $lines[] = 'Dokumen terlampir di project: ' . $documents->pluck('name')->filter()->implode(', ');
            }
            $page['summary'] = implode("\n", $lines);
            $page['is_detail'] = true;

            $maxDocs = max(0, (int) config('services.ai.max_page_documents', 2));
            foreach ($documents->take($maxDocs) as $doc) {
                $result = $this->extractor->extractFromDisk($doc->file_path, 'documents', $doc->name ?: basename((string) $doc->file_path));
                if ($result['ok']) {
                    $page['documents'][] = [
                        'name' => $result['name'],
                        'text' => $result['text'],
                        'chars' => $result['chars'],
                        'source' => 'page-attachment',
                    ];
                } else {
                    $page['document_errors'][] = ['name' => $result['name'], 'error' => $result['error']];
                }
            }

            return $page;
        }

        if ($type === 'mom') {
            $mom = MinutesOfMeeting::visibleTo($user, $teamIds)->with('project')->find($id);
            if (!$mom) {
                $page['summary'] = 'Data Minutes of Meeting tidak ditemukan atau tidak dapat diakses oleh peran Anda.';
                return $page;
            }

            $lines = [
                'Topik: ' . ($mom->topic ?: '-'),
                'Project: ' . ($mom->project->project_name ?? '-'),
                'Tanggal meeting: ' . ($mom->meeting_date?->format('d M Y') ?? '-') . ($mom->meeting_time ? " pukul {$mom->meeting_time}" : ''),
                'Kategori: ' . ($mom->category ?: '-') . '; lokasi: ' . ($mom->location ?: '-'),
            ];

            $participants = is_array($mom->participants) ? implode(', ', array_filter($mom->participants, 'is_scalar')) : (string) ($mom->participants ?? '');
            if ($participants !== '') {
                $lines[] = 'Peserta: ' . Str::limit($participants, 400);
            }

            $noteText = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], (string) ($mom->note ?? ''))));
            if ($noteText !== '') {
                $lines[] = 'Catatan/notulen: ' . Str::limit($noteText, 1000);
            }

            $devTasks = $this->stringifyItems($mom->developer_tasks);
            if ($devTasks !== '') {
                $lines[] = "Developer tasks:\n" . $devTasks;
            }
            $clientTasks = $this->stringifyItems($mom->client_tasks);
            if ($clientTasks !== '') {
                $lines[] = "Client tasks:\n" . $clientTasks;
            }

            $attachments = array_values(array_filter($mom->attachments, fn ($a) => is_string($a) && trim($a) !== ''));
            if ($attachments !== []) {
                $lines[] = 'Lampiran meeting: ' . implode(', ', array_map('basename', $attachments));
            }

            $page['summary'] = implode("\n", $lines);
            $page['is_detail'] = true;

            $maxDocs = max(0, (int) config('services.ai.max_page_documents', 2));
            foreach (array_slice($attachments, 0, $maxDocs) as $attachmentPath) {
                $result = $this->extractor->extractFromDisk($attachmentPath, 'minutes-of-meeting', basename($attachmentPath));
                if ($result['ok']) {
                    $page['documents'][] = [
                        'name' => $result['name'],
                        'text' => $result['text'],
                        'chars' => $result['chars'],
                        'source' => 'page-attachment',
                    ];
                } else {
                    $page['document_errors'][] = ['name' => $result['name'], 'error' => $result['error']];
                }
            }

            return $page;
        }

        if ($type === 'client') {
            $client = Client::find($id);
            if (!$client) {
                $page['summary'] = 'Data client tidak ditemukan.';
                return $page;
            }
            $page['summary'] = implode("\n", array_filter([
                'Nama client: ' . ($client->client_name ?: '-') . ($client->client_code ? " (kode {$client->client_code})" : ''),
                'Tipe: ' . ($client->client_type ?: '-') . '; status: ' . ($client->status ?: '-'),
                'PIC: ' . ($client->pic_name ?: '-') . '; email: ' . ($client->email ?: '-') . '; telepon: ' . ($client->phone ?: '-'),
            ]));
            $page['is_detail'] = true;
            return $page;
        }

        if ($type === 'user') {
            if (! $user->hasPermission('view_users')) {
                $page['summary'] = 'Data akun ini tidak dapat diakses oleh peran Anda.';
                return $page;
            }
            $account = User::find($id, ['id', 'name', 'email', 'role']);
            if ($account) {
                $page['summary'] = "Detail akun: {$account->name} ({$account->email}), peran {$account->role}.";
                $page['is_detail'] = true;
            }
            return $page;
        }

        if ($type === 'profile') {
            if ($user->id === $id) {
                $page['summary'] = 'Halaman profil milik pengguna sendiri.';
            } elseif ($user->hasPermission('view_users')) {
                $account = User::find($id, ['id', 'name', 'email', 'role']);
                $page['summary'] = $account
                    ? "Profil akun lain (mode baca-saja): {$account->name} ({$account->role})."
                    : 'Profil akun tidak ditemukan.';
            } else {
                $page['summary'] = 'Profil akun lain tidak dapat diakses oleh peran Anda.';
            }
            $page['is_detail'] = true;
            return $page;
        }

        if ($type === 'activity_log') {
            if (! $user->hasPermission('view_activity_logs')) {
                $page['summary'] = 'Activity Log tidak dapat diakses oleh peran Anda.';
                return $page;
            }
            $page['summary'] = "Halaman detail Activity Log #{$id}. Tanyakan interpretasi aktivitas bila perlu.";
            $page['is_detail'] = true;
            return $page;
        }

        return $page;
    }

    private function stringifyItems(mixed $items, int $limit = 8): string
    {
        if (!is_array($items) || $items === []) {
            return '';
        }

        $lines = [];
        foreach (array_slice($items, 0, $limit) as $item) {
            if (is_array($item)) {
                $parts = array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $item), fn ($v) => $v !== '');
                $line = implode(' — ', $parts);
            } elseif (is_scalar($item)) {
                $line = trim((string) $item);
            } else {
                $line = '';
            }
            if ($line !== '') {
                $lines[] = '- ' . Str::limit($line, 200);
            }
        }

        return implode("\n", $lines);
    }

    private function buildUserContext(User $user, array $page, array $documents, array $documentErrors): array
    {
        $teamIds = $user->teamMemberIdsWithSelf();

        $projectsQuery = Project::query()->visibleTo($user, $teamIds);
        $tasksQuery = ProjectTask::query()->visibleTo($user, $teamIds);
        $momsQuery = MinutesOfMeeting::query()->visibleTo($user, $teamIds);

        $projectsCount = (clone $projectsQuery)->count();
        $pendingTasksCount = (clone $tasksQuery)->where('status', '!=', 'completed')->count();
        $momsCount = (clone $momsQuery)->count();

        $projectList = (clone $projectsQuery)
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get(['project_code', 'project_name', 'status', 'progress', 'end_date'])
            ->map(fn ($p) => sprintf(
                '%s%s — status %s, progres %d%%%s',
                $p->project_name,
                $p->project_code ? " ({$p->project_code})" : '',
                $p->status ?: '-',
                (int) $p->progress,
                $p->end_date ? ', tenggat ' . $p->end_date->format('d M Y') : ''
            ))
            ->all();

        $taskList = (clone $tasksQuery)
            ->where('status', '!=', 'completed')
            ->with('project:id,project_name')
            ->orderBy('deadline')
            ->limit(8)
            ->get(['id', 'project_id', 'nama', 'status', 'deadline'])
            ->map(fn ($t) => sprintf(
                '%s (project %s) — status %s%s',
                $t->nama,
                $t->project->project_name ?? '-',
                $t->status ?: '-',
                $t->deadline ? ', tenggat ' . $t->deadline->format('d M Y') : ''
            ))
            ->all();

        $momList = (clone $momsQuery)
            ->with('project:id,project_name')
            ->orderByDesc('meeting_date')
            ->limit(5)
            ->get(['id', 'project_id', 'topic', 'meeting_date'])
            ->map(fn ($m) => sprintf(
                '%s — project %s, tanggal %s',
                $m->topic ?: '-',
                $m->project->project_name ?? '-',
                $m->meeting_date?->format('d M Y') ?? '-'
            ))
            ->all();

        return [
            'projects' => $projectsCount,
            'pending_tasks' => $pendingTasksCount,
            'moms' => $momsCount,
            'projects_list' => $projectList,
            'tasks_list' => $taskList,
            'moms_list' => $momList,
            'page' => [
                'label' => $page['label'] ?? 'Chatbot',
                'module' => $page['module'] ?? 'chatbot',
                'route' => $page['route'] ?? null,
                'is_detail' => (bool) ($page['is_detail'] ?? false),
                'summary' => (string) ($page['summary'] ?? ''),
            ],
            'documents' => $documents,
            'document_errors' => $documentErrors,
        ];
    }
}
