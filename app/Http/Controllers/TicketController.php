<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $canManage = $user->hasPermission('manage_tickets');

        $base = Ticket::query()->visibleTo($user);
        $stats = [
            'total' => (clone $base)->count(),
            'open' => (clone $base)->where('status', 'open')->count(),
            'in_progress' => (clone $base)->where('status', 'in_progress')->count(),
            'resolved' => (clone $base)->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        $projects = Project::query()
            ->visibleTo($user)
            ->orderBy('project_name')
            ->get(['id', 'project_name']);

        $handlers = $canManage
            ? User::query()->orderBy('name')->get(['id', 'name', 'role'])
            : collect();

        $ticketFilters = [
            [
                'type' => 'select',
                'id' => 'filterTicketStatus',
                'name' => 'status',
                'placeholder' => 'Semua Status',
                'placeholderI18n' => 'ticket.all_status',
                'searchPlaceholder' => 'Cari status...',
                'value' => (string) $request->input('status', ''),
                'options' => [
                    ['value' => 'open', 'label' => 'Terbuka', 'i18n' => 'ticket.status_open'],
                    ['value' => 'in_progress', 'label' => 'Diproses', 'i18n' => 'ticket.status_in_progress'],
                    ['value' => 'resolved', 'label' => 'Selesai', 'i18n' => 'ticket.status_resolved'],
                    ['value' => 'closed', 'label' => 'Ditutup', 'i18n' => 'ticket.status_closed'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterTicketType',
                'name' => 'type',
                'placeholder' => 'Semua Tipe',
                'placeholderI18n' => 'ticket.all_type',
                'searchPlaceholder' => 'Cari tipe...',
                'value' => (string) $request->input('type', ''),
                'options' => [
                    ['value' => 'issue', 'label' => 'Masalah', 'i18n' => 'ticket.type_issue'],
                    ['value' => 'request', 'label' => 'Permintaan', 'i18n' => 'ticket.type_request'],
                ],
            ],
            [
                'type' => 'select',
                'id' => 'filterTicketPriority',
                'name' => 'priority',
                'placeholder' => 'Semua Prioritas',
                'placeholderI18n' => 'ticket.all_priority',
                'searchPlaceholder' => 'Cari prioritas...',
                'value' => (string) $request->input('priority', ''),
                'options' => [
                    ['value' => 'low', 'label' => 'Rendah', 'i18n' => 'ticket.priority_low'],
                    ['value' => 'medium', 'label' => 'Sedang', 'i18n' => 'ticket.priority_medium'],
                    ['value' => 'high', 'label' => 'Tinggi', 'i18n' => 'ticket.priority_high'],
                    ['value' => 'urgent', 'label' => 'Mendesak', 'i18n' => 'ticket.priority_urgent'],
                ],
            ],
        ];

        $breadcrumb = [
            'main' => 'Ticketing',
            'sub' => 'Laporan Masalah & Permintaan',
        ];

        return view('pages.ticket.index', [
            'breadcrumb' => $breadcrumb,
            'stats' => $stats,
            'projects' => $projects,
            'handlers' => $handlers,
            'ticketFilters' => $ticketFilters,
            'searchValue' => (string) $request->input('search', ''),
            'sortDir' => $this->resolveSortDir($request, 'sort', 'desc'),
            'canManage' => $canManage,
            'ticketConfigJson' => json_encode([
                'datatableUrl' => route('ticket.datatable'),
                'baseUrl' => url('ticket'),
                'canManage' => $canManage,
                'currentUserId' => $user->id,
            ]),
        ]);
    }

    public function datatable(Request $request)
    {
        $user = Auth::user();
        $canManage = $user->hasPermission('manage_tickets');

        $query = Ticket::query()
            ->with(['creator:id,name,role', 'assignee:id,name', 'project:id,project_name'])
            ->visibleTo($user);

        $search = $this->resolveSearchQuery($request);
        if ($search !== '') {
            $like = $this->likeOperator();
            $pattern = "%{$search}%";
            $query->where(function ($q) use ($pattern, $like) {
                $q->where('ticket_code', $like, $pattern)
                    ->orWhere('title', $like, $pattern)
                    ->orWhere('description', $like, $pattern)
                    ->orWhereHas('creator', fn ($uq) => $uq->where('name', $like, $pattern))
                    ->orWhereHas('project', fn ($pq) => $pq->where('project_name', $like, $pattern));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        $sortDir = $this->resolveSortDir($request, 'sort_dir', 'desc');
        if (empty($request->input('order'))) {
            $query->orderBy('created_at', $sortDir)->orderBy('id', $sortDir);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('ticket_info', function (Ticket $row) {
                $typeBadge = '<span class="badge ' . $row->type_badge_class . ' me-1">' . e($row->type_label) . '</span>';
                $project = $row->project->project_name ?? '-';

                return '<div class="d-flex flex-column gap-1">'
                    . '<div class="d-flex flex-wrap align-items-center gap-2">'
                    . '<span class="badge badge-light-dark">' . e($row->ticket_code) . '</span>'
                    . $typeBadge
                    . '</div>'
                    . '<span class="fw-semibold">' . e($row->title) . '</span>'
                    . '<span class="text-muted fs-8">' . e($project) . '</span>'
                    . '</div>';
            })
            ->addColumn('creator_name', fn (Ticket $row) => e($row->creator->name ?? '-'))
            ->addColumn('assignee_name', fn (Ticket $row) => e($row->assignee->name ?? 'Belum ditugaskan'))
            ->addColumn('priority_badge', fn (Ticket $row) => '<span class="badge ' . $row->priority_badge_class . '">' . e($row->priority_label) . '</span>')
            ->addColumn('status_badge', fn (Ticket $row) => '<span class="badge ' . $row->status_badge_class . '">' . e($row->status_label) . '</span>')
            ->addColumn('action', function (Ticket $row) use ($canManage, $user) {
                $buttons = [[
                    'type' => 'view',
                    'class' => 'btn-show-ticket',
                    'id' => $row->id,
                    'title' => 'Lihat Detail',
                    'i18n' => 'common.view',
                ]];

                if ($canManage || (int) $row->created_by === (int) $user->id) {
                    $buttons[] = [
                        'type' => 'delete',
                        'class' => 'btn-delete-ticket',
                        'id' => $row->id,
                        'title' => 'Hapus',
                        'i18n' => 'common.delete',
                    ];
                }

                return $this->renderActionButtons($buttons);
            })
            ->rawColumns(['ticket_info', 'priority_badge', 'status_badge', 'action'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:4000'],
            'type' => ['required', 'in:' . implode(',', Ticket::TYPES)],
            'priority' => ['required', 'in:' . implode(',', Ticket::PRIORITIES)],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        $ticket = DB::transaction(function () use ($data) {
            return Ticket::create([
                'ticket_code' => Ticket::nextCode(),
                'title' => $data['title'],
                'description' => $data['description'],
                'type' => $data['type'],
                'priority' => $data['priority'],
                'status' => 'open',
                'project_id' => $data['project_id'] ?? null,
                'created_by' => Auth::id(),
            ]);
        });

        return response()->json([
            'status' => true,
            'message' => "Tiket {$ticket->ticket_code} berhasil dibuat.",
            'data' => $ticket,
        ]);
    }

    public function show($id)
    {
        $user = Auth::user();
        $ticket = Ticket::query()
            ->visibleTo($user)
            ->with(['creator:id,name,email,role,photo', 'assignee:id,name,role', 'project:id,project_name'])
            ->findOrFail($id);

        $canManage = $user->hasPermission('manage_tickets');

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'type' => $ticket->type,
                'type_label' => $ticket->type_label,
                'priority' => $ticket->priority,
                'priority_label' => $ticket->priority_label,
                'status' => $ticket->status,
                'status_label' => $ticket->status_label,
                'project_name' => $ticket->project->project_name ?? '-',
                'creator_name' => $ticket->creator->name ?? '-',
                'creator_email' => $ticket->creator->email ?? '-',
                'assignee_id' => $ticket->assigned_to,
                'assignee_name' => $ticket->assignee->name ?? '-',
                'resolution_note' => $ticket->resolution_note ?? '',
                'created_at' => $ticket->created_at ? $ticket->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB' : null,
                'resolved_at' => $ticket->resolved_at ? $ticket->resolved_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') . ' WIB' : null,
                'can_manage' => $canManage,
                'can_delete' => $canManage || (int) $ticket->created_by === (int) $user->id,
            ],
        ]);
    }

    public function update(Request $request, $id)
    {
        $ticket = Ticket::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', Ticket::STATUSES)],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $isFinished = in_array($data['status'], ['resolved', 'closed'], true);

        $ticket->update([
            'status' => $data['status'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'resolution_note' => $data['resolution_note'] ?? null,
            'resolved_at' => $isFinished ? ($ticket->resolved_at ?? now()) : null,
        ]);

        NotificationService::notifyTicketUpdated($ticket, (int) Auth::id());

        return response()->json([
            'status' => true,
            'message' => 'Tiket berhasil diperbarui.',
            'data' => [
                'id' => $ticket->id,
                'status' => $ticket->status,
                'status_label' => $ticket->status_label,
                'status_badge_class' => $ticket->status_badge_class,
            ],
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        $ticket = Ticket::query()->visibleTo($user)->findOrFail($id);

        $canManage = $user->hasPermission('manage_tickets');
        if (! $canManage && (int) $ticket->created_by !== (int) $user->id) {
            abort(403, 'Anda tidak dapat menghapus tiket ini.');
        }

        $ticket->delete();

        return response()->json([
            'status' => true,
            'message' => 'Tiket berhasil dihapus.',
        ]);
    }
}
