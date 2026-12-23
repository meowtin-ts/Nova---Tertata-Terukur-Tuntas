<?php

namespace App\Http\Controllers;

use App\Models\MinutesOfMeeting;
use App\Models\MomLeave;
use App\Models\Project;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class MomLeaveController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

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

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('project_name')
            ->get(['id', 'project_name']);

        $leaveFilters = [
            [
                'type' => 'select',
                'id' => 'filterLeaveStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'mom_leave.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => (string) $request->input('status', ''),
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
                'value' => (string) $request->input('date_range', ''),
            ],
        ];

        $breadcrumb = [
            'main' => 'Izin MoM',
            'sub' => 'Izin Tidak Mengikuti Meeting',
        ];

        return view('pages.mom-leave.index', [
            'breadcrumb' => $breadcrumb,
            'momOptions' => $momOptions,
            'projects' => $projects,
            'leaveFilters' => $leaveFilters,
            'searchValue' => (string) $request->input('search', ''),
            'sortDir' => $this->resolveSortDir($request, 'sort', 'desc'),
            'canManage' => $user->hasPermission('manage_mom_leave'),
            'momLeaveConfigJson' => json_encode([
                'datatableUrl' => route('mom-leave.datatable'),
                'baseUrl' => url('mom-leave'),
                'canManage' => $user->hasPermission('manage_mom_leave'),
            ]),
        ]);
    }

    public function datatable(Request $request)
    {
        $user = Auth::user();
        $canManage = $user->hasPermission('manage_mom_leave');

        $query = MomLeave::query()
            ->with(['user:id,name,role', 'mom:id,topic,project_id,meeting_date', 'mom.project:id,project_name', 'project:id,project_name', 'reviewer:id,name'])
            ->visibleTo($user);

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $pattern = "%{$search}%";
            $query->where(function ($q) use ($pattern, $like) {
                $q->where('reason', $like, $pattern)
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', $like, $pattern))
                    ->orWhereHas('mom', fn ($mq) => $mq->where('topic', $like, $pattern))
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_name', $like, $pattern));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $this->applyDateRangeFilter($query, 'meeting_date', $request->input('date_range'), false);

        $sortDir = $this->resolveSortDir($request, 'sort_dir', 'desc');
        if (empty($request->input('order'))) {
            $query->orderBy('created_at', $sortDir)->orderBy('id', $sortDir);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('requester', function (MomLeave $row) {
                $name = e($row->user->name ?? '-');
                $role = strtolower((string) ($row->user->role ?? 'staff'));

                return '<div class="d-flex flex-column"><span class="fw-semibold">' . $name . '</span>'
                    . '<span class="badge badge-light text-capitalize align-self-start mt-1">' . e($role) . '</span></div>';
            })
            ->addColumn('meeting', function (MomLeave $row) {
                $topic = $row->mom->topic ?? 'Meeting';
                $project = $row->mom->project->project_name ?? $row->project->project_name ?? '-';

                return '<div class="d-flex flex-column"><span class="fw-semibold">' . e($topic) . '</span>'
                    . '<span class="text-muted fs-8">' . e($project) . '</span></div>';
            })
            ->addColumn('meeting_date_label', fn (MomLeave $row) => e($row->meeting_date_label))
            ->addColumn('reason_label', fn (MomLeave $row) => '<span class="text-muted">' . e(\Illuminate\Support\Str::limit((string) $row->reason, 90)) . '</span>')
            ->addColumn('status_badge', fn (MomLeave $row) => '<span class="badge ' . $row->status_badge_class . '" data-i18n="mom_leave.status_' . e($row->status) . '">' . e($row->status_label) . '</span>')
            ->addColumn('action', function (MomLeave $row) use ($canManage) {
                $buttons = [];

                if ($canManage) {
                    $buttons[] = [
                        'type' => 'view',
                        'class' => 'btn-review-leave',
                        'id' => $row->id,
                        'title' => $row->status === 'pending' ? 'Tinjau' : 'Lihat Detail',
                        'i18n' => $row->status === 'pending' ? 'mom_leave.review' : 'common.view',
                    ];
                }

                if ($row->status === 'pending' && ($canManage || (int) $row->user_id === (int) Auth::id())) {
                    $buttons[] = [
                        'type' => 'delete',
                        'class' => 'btn-delete-leave',
                        'id' => $row->id,
                        'title' => 'Batalkan / Hapus',
                        'i18n' => 'common.delete',
                    ];
                }

                if ($buttons === [] && ! $canManage) {
                    $buttons[] = [
                        'type' => 'view',
                        'class' => 'btn-review-leave',
                        'id' => $row->id,
                        'title' => 'Lihat Detail',
                        'i18n' => 'common.view',
                    ];
                }

                return $this->renderActionButtons($buttons);
            })
            ->rawColumns(['requester', 'meeting', 'reason_label', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'minutes_of_meeting_id' => ['nullable', 'integer', 'exists:minutes_of_meetings,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'meeting_date' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $hasMom = ! empty($data['minutes_of_meeting_id']);
        $hasDate = ! empty($data['meeting_date']);

        if (! $hasMom && ! $hasDate) {
            throw ValidationException::withMessages([
                'meeting_date' => 'Pilih MoM atau isi tanggal meeting terlebih dahulu.',
            ]);
        }

        if ($hasMom) {
            $mom = MinutesOfMeeting::find($data['minutes_of_meeting_id']);
            if ($mom) {
                $data['project_id'] = $data['project_id'] ?? $mom->project_id;
                $data['meeting_date'] = $data['meeting_date']
                    ?? ($mom->meeting_date ? $mom->meeting_date->format('Y-m-d') : null);

                $duplicate = MomLeave::query()
                    ->where('user_id', $user->id)
                    ->where('minutes_of_meeting_id', $mom->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'minutes_of_meeting_id' => 'Anda sudah memiliki pengajuan izin aktif untuk MoM ini.',
                    ]);
                }
            }
        }

        $leave = MomLeave::create([
            'user_id' => $user->id,
            'minutes_of_meeting_id' => $data['minutes_of_meeting_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'meeting_date' => $data['meeting_date'] ?? null,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        NotificationService::notifyMomLeaveSubmitted($leave, (int) $user->id);

        return response()->json([
            'status' => true,
            'message' => 'Pengajuan izin berhasil dikirim dan menunggu persetujuan manager.',
            'data' => $leave,
        ]);
    }

    public function review(Request $request, $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $leave = MomLeave::findOrFail($id);

        if ($leave->status !== 'pending') {
            return response()->json([
                'status' => false,
                'message' => 'Pengajuan ini sudah diproses sebelumnya.',
            ], 422);
        }

        $leave->update([
            'status' => $data['status'],
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        NotificationService::notifyMomLeaveReviewed($leave);

        return response()->json([
            'status' => true,
            'message' => $data['status'] === 'approved' ? 'Izin disetujui.' : 'Izin ditolak.',
            'data' => $leave->fresh(['reviewer:id,name']),
        ]);
    }

    public function show($id)
    {
        $user = Auth::user();
        $leave = MomLeave::query()
            ->visibleTo($user)
            ->with(['user:id,name,role', 'mom:id,topic,meeting_date,project_id', 'mom.project:id,project_name', 'project:id,project_name', 'reviewer:id,name'])
            ->findOrFail($id);

        $canManage = $user->hasPermission('manage_mom_leave');
        $isOwnerPending = (int) $leave->user_id === (int) $user->id && $leave->status === 'pending';
        $meetingLabel = $leave->mom->topic ?? 'Meeting';

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $leave->id,
                'status' => $leave->status,
                'status_label' => $leave->status_label,
                'requester_name' => $leave->user->name ?? '-',
                'requester_role' => $leave->user->role ?? '-',
                'meeting_label' => $meetingLabel,
                'meeting_date_label' => $leave->meeting_date_label,
                'project_name' => $leave->mom->project->project_name ?? $leave->project->project_name ?? '-',
                'reason' => $leave->reason,
                'review_note' => $leave->review_note,
                'reviewer_name' => $leave->reviewer->name ?? null,
                'can_review' => $canManage,
                'can_delete' => $canManage || $isOwnerPending,
            ],
        ]);
    }

    public function destroy($id)
    {
        $leave = MomLeave::findOrFail($id);
        $user = Auth::user();

        $isOwnerPending = (int) $leave->user_id === (int) $user->id && $leave->status === 'pending';
        $canManage = $user->hasPermission('manage_mom_leave');

        if (! $isOwnerPending && ! $canManage) {
            abort(403, 'Anda tidak dapat menghapus pengajuan izin ini.');
        }

        $leave->delete();

        return response()->json([
            'status' => true,
            'message' => 'Pengajuan izin berhasil dihapus.',
        ]);
    }
}
