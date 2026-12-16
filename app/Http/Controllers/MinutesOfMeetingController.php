<?php

namespace App\Http\Controllers;

use App\Http\Requests\MinutesOfMeeting\StoreMinutesOfMeetingRequest;
use App\Http\Requests\MinutesOfMeeting\UpdateMinutesOfMeetingRequest;
use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use App\Services\MinutesOfMeetingService;
use App\Support\MediaStorage;
use Barryvdh\DomPDF\Facade\Pdf;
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

        return view('pages.minutes-of-meeting.index', [
            'breadcrumb' => $breadcrumb,
            'items' => $items,
            'timelineItems' => $timelineItems,
            'projects' => $projects,
            'searchValue' => (string) $request->input('search', ''),
            'sortDir' => $sortDir,
            'activeCategory' => $activeCategory,
            'momFilters' => $momFilters,
            'momIndexConfigJson' => json_encode([
                'indexUrl' => route('minutes-of-meeting.index'),
                'baseUrl' => url('minutes-of-meeting'),
                'defaultSort' => $sortDir,
            ]),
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
                    in_array($user->role, ['admin', 'manager'], true)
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
        $participantIds = $momService->parseParticipantIds($mom);
        $participantsText = !empty($participantIds)
            ? implode(', ', User::whereIn('id', $participantIds)
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
                ->map(fn ($u) => $u->name . ' (' . ucfirst($u->role ?? 'staff') . ')')
                ->all())
            : (is_array($mom->participants)
                ? implode(', ', $mom->participants)
                : trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], [', ', "\n", "\n"], (string) ($mom->participants ?? ''))), ", \n"));

        $discussionText = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], (string) ($mom->discussion_result ?? ''))));
        $noteText = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], (string) ($mom->note ?? ''))));
        $clientTasks = is_array($mom->client_tasks) ? $mom->client_tasks : (json_decode((string) $mom->client_tasks, true) ?? []);
        $devTasks = is_array($mom->developer_tasks) ? $mom->developer_tasks : (json_decode((string) $mom->developer_tasks, true) ?? []);
        $attachmentList = is_array($mom->attachments) ? $mom->attachments : (json_decode((string) $mom->attachments, true) ?? []);

        $clientTaskItems = collect($clientTasks)
            ->filter(fn ($task) => is_array($task) && !empty($task['task']))
            ->map(fn ($task) => [
                'task' => (string) $task['task'],
                'deadline' => !empty($task['deadline']) ? (string) $task['deadline'] : '-',
            ])
            ->values()
            ->all();
        $devTaskItems = collect($devTasks)
            ->filter(fn ($task) => is_array($task) && !empty($task['task']))
            ->map(fn ($task) => [
                'task' => (string) $task['task'],
                'case_code' => !empty($task['case_code']) ? (string) $task['case_code'] : 'N/A',
                'deadline' => !empty($task['deadline']) ? (string) $task['deadline'] : '-',
            ])
            ->values()
            ->all();
        $hasClientTasks = count($clientTaskItems) > 0;
        $hasDevTasks = count($devTaskItems) > 0;
        $attachmentText = implode(', ', array_filter(array_map('strval', (array) $attachmentList)));
        $participantsText = $participantsText !== '' ? $participantsText : '-';
        $discussionText = $discussionText !== '' ? $discussionText : '-';
        $noteText = $noteText !== '' ? $noteText : '-';

        $pdf = Pdf::loadView(
            'pages.minutes-of-meeting.pdf.minutes-of-meeting',
            compact(
                'mom',
                'participantsText',
                'discussionText',
                'noteText',
                'clientTaskItems',
                'devTaskItems',
                'hasClientTasks',
                'hasDevTasks',
                'attachmentText'
            )
        )->setPaper('A4', 'portrait');

        return $pdf->download('Surat_Konfirmasi_MoM_' . $mom->id . '.pdf');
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
                in_array($viewer->role, ['admin', 'manager'], true)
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
