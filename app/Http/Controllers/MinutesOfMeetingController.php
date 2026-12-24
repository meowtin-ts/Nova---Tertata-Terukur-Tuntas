<?php

namespace App\Http\Controllers;

use App\Http\Requests\MinutesOfMeeting\StoreMinutesOfMeetingRequest;
use App\Http\Requests\MinutesOfMeeting\UpdateMinutesOfMeetingRequest;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use App\Services\MinutesOfMeetingService;
use App\Support\Csv;
use App\Support\Xlsx;
use App\Support\MediaStorage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class MinutesOfMeetingController extends Controller
{
    private const CATEGORY_LABELS = [
        'notulensi' => ['Notulensi Rapat', 'mom.cat_minutes'],
        'berita_acara' => ['Berita Acara', 'mom.cat_ba'],
        'surat' => ['Surat', 'mom.cat_letter'],
        'lainnya' => ['Dokumen Lain', 'mom.cat_other'],
    ];

    public function index(Request $request)
    {
        $breadcrumb = [
            'main' => 'MoM',
            'sub' => 'Minutes of Meeting',
        ];

        $query = MinutesOfMeeting::with(['project', 'creator']);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('topic', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhere('participants', $like, "%{$search}%")
                    ->orWhere('discussion_result', $like, "%{$search}%")
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_name', $like, "%{$search}%"));
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        $this->applyDateRangeFilter($query, 'meeting_date', $request->input('date_range'), false);

        $sortDir = $this->resolveSortDir($request, 'sort', 'asc');

        $items = $query
            ->orderBy('meeting_date', $sortDir)
            ->orderBy('meeting_time', $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate(12);

        $timelineItems = $this->presentTimelineItems($items->items());

        if ($request->ajax() || $request->boolean('partial')) {
            return view('pages.minutes-of-meeting.partials.timeline', ['items' => $timelineItems]);
        }

        $projects = Project::orderBy('project_name')->get(['id', 'project_name']);
        $activeCategory = (string) $request->input('category', 'all');

        $momFilters = [
            [
                'type' => 'date-range',
                'id' => 'momDateRangePicker',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => $request->input('date_range', ''),
            ],
            [
                'type' => 'select',
                'id' => 'momProjectFilter',
                'name' => 'project_id',
                'placeholder' => 'Semua Pekerjaan',
                'placeholderI18n' => 'mom.all_projects',
                'searchPlaceholder' => 'Cari project...',
                'value' => (string) $request->input('project_id', ''),
                'options' => $projects->map(fn ($p) => [
                    'value' => (string) $p->id,
                    'label' => $p->project_name,
                ])->values()->all(),
            ],
        ];

        $user = Auth::user();

        // Izin Tidak Mengikuti MoM lives on this page as its own category.
        $momOptions = MinutesOfMeeting::query()
            ->visibleTo($user)
            ->with('project:id,project_name')
            ->orderByDesc('meeting_date')
            ->limit(150)
            ->get()
            ->map(fn (MinutesOfMeeting $mom) => [
                'id' => $mom->id,
                'project_id' => $mom->project_id,
                'topic' => $mom->topic ?: 'MoM #' . $mom->id,
                'project_name' => $mom->project->project_name ?? '-',
                'meeting_date' => $mom->meeting_date ? $mom->meeting_date->format('Y-m-d') : '',
                'label' => trim(($mom->topic ?: 'MoM #' . $mom->id) . ' — ' . ($mom->project->project_name ?? '-') . ' — ' . ($mom->meeting_date ? $mom->meeting_date->format('d-m-Y') : '-')),
            ])
            ->values();

        $leaveFilters = [
            [
                'type' => 'select',
                'id' => 'filterLeaveStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'mom_leave.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => (string) $request->input('leave_status', ''),
                'options' => [
                    ['value' => 'pending', 'label' => 'Menunggu', 'i18n' => 'mom_leave.status_pending'],
                    ['value' => 'approved', 'label' => 'Disetujui', 'i18n' => 'mom_leave.status_approved'],
                    ['value' => 'rejected', 'label' => 'Ditolak', 'i18n' => 'mom_leave.status_rejected'],
                ],
            ],
            [
                'type' => 'date-range',
                'id' => 'filterLeaveDateRange',
                'name' => 'date_range',
                'placeholder' => 'Rentang tanggal...',
                'placeholderI18n' => 'common.date_range_placeholder',
                'value' => (string) $request->input('leave_date_range', ''),
            ],
        ];

        return view('pages.minutes-of-meeting.index', [
            'breadcrumb' => $breadcrumb,
            'items' => $items,
            'timelineItems' => $timelineItems,
            'projects' => $projects,
            'momOptions' => $momOptions,
            'leaveFilters' => $leaveFilters,
            'searchValue' => (string) $request->input('search', ''),
            'sortDir' => $sortDir,
            'activeCategory' => $activeCategory,
            'momFilters' => $momFilters,
            'canManageLeave' => $user->hasPermission('manage_mom_leave'),
            'momIndexConfigJson' => json_encode([
                'indexUrl' => route('minutes-of-meeting.index'),
                'baseUrl' => url('minutes-of-meeting'),
                'defaultSort' => $sortDir,
                'activeCategory' => $activeCategory,
            ]),
            'momLeaveConfigJson' => json_encode([
                'datatableUrl' => route('mom-leave.datatable'),
                'baseUrl' => url('mom-leave'),
                'canManage' => $user->hasPermission('manage_mom_leave'),
            ]),
        ]);
    }

    /**
     * Export the MoM list (with active filters) as CSV.
     */
    public function export(Request $request)
    {
        $query = MinutesOfMeeting::with('project');

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('topic', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhere('participants', $like, "%{$search}%")
                    ->orWhere('discussion_result', $like, "%{$search}%")
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_name', $like, "%{$search}%"));
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }
        if ($request->filled('client_id')) {
            $query->whereHas('project', fn ($pq) => $pq->where('client_id', $request->input('client_id')));
        }
        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }
        $this->applyDateRangeFilter($query, 'meeting_date', $request->input('date_range'), false);

        $sortDir = $this->resolveSortDir($request);
        $query->orderBy('meeting_date', $sortDir)
            ->orderBy('meeting_time', $sortDir)
            ->orderBy('id', $sortDir);

        $isTemplate = $request->boolean('template');
        $rows = [];
        if ($isTemplate) {
            // Template uses the same column keys that import() reads.
            $headers = [
                'project_name', 'topic', 'category', 'meeting_date', 'meeting_time',
                'location', 'discussion_result', 'note',
            ];
        } else {
            $headers = [
                'No', 'Project', 'Kategori', 'Topik', 'Tanggal', 'Waktu', 'Lokasi', 'Status',
                'Peserta', 'Hasil Pembahasan', 'Catatan', 'Tugas Developer', 'Tugas Client',
            ];
            $userNames = User::pluck('name', 'id');
            $index = 0;
            foreach ($query->cursor() as $mom) {
                $participants = $mom->participants;
                if (is_string($participants)) {
                    $decoded = json_decode($participants, true);
                    $participants = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $participants)));
                }
                $participantNames = is_array($participants)
                    ? array_values(array_map(function ($p) use ($userNames) {
                        return is_numeric($p) ? ($userNames[(int) $p] ?? '') : (string) $p;
                    }, $participants))
                    : [];
                $participantNames = array_filter($participantNames, fn ($name) => trim((string) $name) !== '');

                $formatTasks = function ($tasks, bool $withCode = false) {
                    $lines = [];
                    foreach ((is_array($tasks) ? $tasks : []) as $task) {
                        if (! is_array($task) || trim((string) ($task['task'] ?? '')) === '') {
                            continue;
                        }
                        $line = ($withCode && ! empty($task['case_code']) ? '[' . $task['case_code'] . '] ' : '')
                            . trim((string) $task['task']);
                        if (! empty($task['deadline'])) {
                            $line .= ' (DL: ' . $task['deadline'] . ')';
                        }
                        $lines[] = $line;
                    }

                    return implode("\n", $lines);
                };

                $rows[] = [
                    ++$index,
                    $mom->project->project_name ?? '-',
                    $mom->category ?? 'notulensi',
                    $mom->topic,
                    $mom->meeting_date ? $mom->meeting_date->format('Y-m-d') : '',
                    $mom->meeting_time ? Carbon::parse($mom->meeting_time)->format('H:i') : '',
                    $mom->location ?? '',
                    'Active',
                    implode(', ', $participantNames),
                    Xlsx::plain($mom->discussion_result),
                    Xlsx::plain($mom->note),
                    $formatTasks($mom->developer_tasks, true),
                    $formatTasks($mom->client_tasks),
                ];
            }
        }

        if ($isTemplate) {
            return Csv::download('template-import-mom.csv', $headers, $rows);
        }
        if ($request->input('format') === 'csv') {
            return Csv::download('minutes-of-meeting-' . now()->format('Ymd-His') . '.csv', $headers, $rows);
        }

        return Xlsx::download('minutes-of-meeting-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    /**
     * Import Minutes of Meeting from an uploaded CSV.
     */
    public function import(Request $request)
    {
        $error = Csv::validateUpload($request->file('file'));
        if ($error) {
            return response()->json($error, 422);
        }

        $rows = Csv::read($request->file('file'));
        if ($rows === []) {
            return response()->json([
                'status' => false,
                'message' => 'File CSV kosong atau header tidak terbaca.',
            ], 422);
        }

        $projectIds = Project::query()->get(['id', 'project_name'])
            ->mapWithKeys(fn ($p) => [mb_strtolower(trim((string) $p->project_name)) => $p->id]);

        $validCategories = array_keys(self::CATEGORY_LABELS);
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $topic = trim((string) ($row['topic'] ?? $row['topik'] ?? ''));
            $projectKey = mb_strtolower(trim((string) ($row['project_name'] ?? $row['project'] ?? '')));
            $dateRaw = trim((string) ($row['meeting_date'] ?? $row['tanggal'] ?? ''));

            if ($topic === '' || $projectKey === '') {
                $errors[] = "Baris {$line}: project_name dan topic wajib diisi.";
                $skipped++;
                continue;
            }
            if (! isset($projectIds[$projectKey])) {
                $errors[] = "Baris {$line}: project '{$projectKey}' tidak ditemukan.";
                $skipped++;
                continue;
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRaw)) {
                $errors[] = "Baris {$line}: meeting_date harus format YYYY-MM-DD.";
                $skipped++;
                continue;
            }

            $category = strtolower(trim((string) ($row['category'] ?? $row['kategori'] ?? 'notulensi')));
            if (! in_array($category, $validCategories, true)) {
                $category = 'notulensi';
            }

            $timeRaw = trim((string) ($row['meeting_time'] ?? $row['waktu'] ?? ''));
            if ($timeRaw !== '' && ! preg_match('/^\d{1,2}:\d{2}$/', $timeRaw)) {
                $timeRaw = '';
            }

            try {
                MinutesOfMeeting::create([
                    'project_id' => $projectIds[$projectKey],
                    'topic' => $topic,
                    'category' => $category,
                    'meeting_date' => $dateRaw,
                    'meeting_time' => $timeRaw !== '' ? $timeRaw : null,
                    'location' => $row['location'] ?? $row['lokasi'] ?? null,
                    'discussion_result' => $row['discussion_result'] ?? $row['hasil_pembahasan'] ?? null,
                    'note' => $row['note'] ?? $row['catatan'] ?? null,
                    'participants' => [],
                    'created_by' => Auth::id(),
                ]);
                $created++;
            } catch (\Throwable $e) {
                $errors[] = "Baris {$line}: " . $e->getMessage();
                $skipped++;
            }
        }

        return response()->json([
            'status' => true,
            'message' => "Import MoM selesai: {$created} ditambahkan, {$skipped} dilewati.",
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
        ]);
    }

    public function create(MinutesOfMeetingService $momService)
    {
        $breadcrumb = [
            'main' => 'MoM',
            'sub' => 'Create Minutes of Meeting',
        ];

        $projects = Project::orderBy('project_name')->get(['id', 'project_name']);
        $users = User::orderBy('name')->get(['id', 'name', 'role']);
        $participantSelectedIds = $momService->selectedParticipantIdsForForm();

        return view('pages.minutes-of-meeting.create', compact('breadcrumb', 'projects', 'users', 'participantSelectedIds'));
    }

    public function store(StoreMinutesOfMeetingRequest $request, MinutesOfMeetingService $momService)
    {
        $momService->createMom($request, (int) Auth::id());

        return redirect()
            ->route('minutes-of-meeting.index')
            ->with('success', 'Minutes of Meeting berhasil disimpan');
    }

    public function show(Request $request, $id, MinutesOfMeetingService $momService)
    {
        $mom = MinutesOfMeeting::with('project.client')->findOrFail($id);
        $momData = $momService->buildDetailPayload($mom);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data' => $momData,
            ]);
        }

        $breadcrumb = [
            'main' => 'MoM',
            'sub' => 'Detail Minutes of Meeting',
        ];

        $momDataJson = json_encode($momData);

        return view('pages.minutes-of-meeting.show', compact('mom', 'momData', 'momDataJson', 'breadcrumb'));
    }

    public function edit($id, MinutesOfMeetingService $momService)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $projects = Project::orderBy('project_name')->get(['id', 'project_name']);
        $users = User::orderBy('name')->get(['id', 'name', 'role']);
        $participantSelectedIds = $momService->selectedParticipantIdsForForm($mom);

        $files = is_array($mom->attachments) ? $mom->attachments : json_decode((string) $mom->attachments, true);
        $existingAttachmentFile = is_array($files) ? ($files[0] ?? null) : $files;
        $existingAttachmentName = $existingAttachmentFile ? basename((string) $existingAttachmentFile) : null;
        $clientTasks = is_array($mom->client_tasks) ? $mom->client_tasks : (json_decode((string) $mom->client_tasks, true) ?? []);
        $developerTasks = is_array($mom->developer_tasks) ? $mom->developer_tasks : (json_decode((string) $mom->developer_tasks, true) ?? []);
        $meetingDateFormatted = $mom->meeting_date ? Carbon::parse($mom->meeting_date)->format('Y-m-d') : '';
        $meetingTimeFormatted = $mom->meeting_time ? Carbon::parse($mom->meeting_time)->format('H:i') : '';
        $dt = trim($meetingDateFormatted . ' ' . ($mom->meeting_time ?? '09:00'));
        $formattedDt = $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';

        $breadcrumb = [
            'main' => 'MoM',
            'sub' => 'Edit Minutes of Meeting',
        ];

        return view('pages.minutes-of-meeting.edit', compact(
            'mom',
            'projects',
            'users',
            'participantSelectedIds',
            'existingAttachmentFile',
            'existingAttachmentName',
            'clientTasks',
            'developerTasks',
            'meetingDateFormatted',
            'meetingTimeFormatted',
            'formattedDt',
            'breadcrumb'
        ));
    }

    public function update(UpdateMinutesOfMeetingRequest $request, $id, MinutesOfMeetingService $momService)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $momService->updateMom($request, $mom, (int) Auth::id());

        return redirect()->route('minutes-of-meeting.index')->with('success', 'MoM berhasil diperbarui');
    }

    public function destroy(Request $request, $id)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $mom->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Minutes of Meeting berhasil dihapus',
            ]);
        }

        return redirect()->route('minutes-of-meeting.index')->with('success', 'Minutes of Meeting berhasil dihapus');
    }

    public function datatable(Request $request)
    {
        $query = MinutesOfMeeting::with('project');

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('topic', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhere('participants', $like, "%{$search}%")
                    ->orWhere('discussion_result', $like, "%{$search}%")
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_name', $like, "%{$search}%"));
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('client_id')) {
            $query->whereHas('project', fn ($pq) => $pq->where('client_id', $request->input('client_id')));
        }

        if ($request->filled('category') && $request->input('category') !== 'all') {
            $query->where('category', $request->input('category'));
        }

        $this->applyDateRangeFilter($query, 'meeting_date', $request->input('date_range'), false);

        $sortDir = $this->resolveSortDir($request);
        if (empty($request->input('order'))) {
            $query->orderBy('meeting_date', $sortDir)
                ->orderBy('meeting_time', $sortDir)
                ->orderBy('id', $sortDir);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('project_name', fn ($row) => $row->project ? $row->project->project_name : '-')
            ->editColumn('status', fn () => '<span class="badge badge-light-success">Active</span>')
            ->addColumn('action', function ($row) {
                $user = Auth::user();
                $canManage = $user && (
                    $user->hasPermission('manage_mom')
                    || ($row->created_by && (int) $row->created_by === (int) $user->id)
                );

                $buttons = [
                    [
                        'type' => 'read',
                        'tag' => 'a',
                        'href' => route('mom.pdf', $row->id),
                        'target' => '_blank',
                        'title' => 'Buka / Unduh PDF',
                        'i18n' => 'common.read_file',
                    ],
                    [
                        'type' => 'view',
                        'class' => 'btn-show btn-detail-mom',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ],
                ];

                if ($canManage) {
                    $buttons[] = [
                        'type' => 'edit',
                        'tag' => 'a',
                        'href' => route('minutes-of-meeting.edit', $row->id),
                        'title' => 'Edit',
                        'i18n' => 'common.edit',
                    ];
                    $buttons[] = [
                        'type' => 'delete',
                        'class' => 'btn-delete',
                        'id' => $row->id,
                        'title' => 'Hapus',
                        'i18n' => 'common.delete',
                    ];
                }

                return $this->renderActionButtons($buttons);
            })
            ->rawColumns(['status', 'action'])
            ->make(true);
    }

    public function generatePdf($id, MinutesOfMeetingService $momService)
    {
        $mom = MinutesOfMeeting::with('project')->findOrFail($id);

        return $momService->renderPdfDownload($mom);
    }

    public function file(string $filename)
    {
        $response = MediaStorage::serveFile(basename($filename), 'minutes-of-meeting', null, 3600);
        abort_unless($response !== null, 404);

        return $response;
    }

    private function presentTimelineItems(array $rawItems): array
    {
        $viewer = Auth::user();
        $fallbackPhoto = $viewer ? $viewer->photoUrl() : asset('media/avatars/blank.png');

        return array_map(function (MinutesOfMeeting $mom) use ($viewer, $fallbackPhoto) {
            $creatorPhoto = $mom->creator && $mom->creator->photo
                ? url('/user-photo/' . basename($mom->creator->photo))
                : $fallbackPhoto;
            $catInfo = self::CATEGORY_LABELS[$mom->category ?? 'notulensi'] ?? self::CATEGORY_LABELS['notulensi'];
            $isExpired = $mom->isExpired();
            $canManage = $viewer && (
                $viewer->hasPermission('manage_mom')
                || ($mom->created_by && (int) $mom->created_by === (int) $viewer->id)
            );

            $mom->creator_photo_url = $creatorPhoto;
            $mom->category_label = $catInfo[0];
            $mom->category_i18n = $catInfo[1];
            $mom->is_expired = $isExpired;
            $mom->meeting_time_label = $mom->meeting_time ? Carbon::parse($mom->meeting_time)->format('H:i') . ' WIB' : '-';
            $mom->can_manage = $canManage;

            return $mom;
        }, $rawItems);
    }
}
