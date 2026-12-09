<?php

namespace App\Http\Controllers;

use App\Models\MinutesOfMeeting;
use App\Models\Project;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\MediaStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class MinutesOfMeetingController extends Controller
{
    public function index(Request $request)
    {
        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Minutes of Meeting',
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

        if ($request->ajax() || $request->boolean('partial')) {
            return view('pages.minutes-of-meeting.partials.timeline', ['items' => $items->items()]);
        }

        $projects = Project::orderBy('project_name')->get();

        return view('pages.minutes-of-meeting.index', compact(
            'breadcrumb',
            'items',
            'projects',
            'sortDir'
        ));
    }

    public function create()
    {
        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Create Minutes of Meeting',
        ];

        $projects = Project::orderBy('project_name')->get();
        $users = User::orderBy('name')->get();

        return view('pages.minutes-of-meeting.create', compact('breadcrumb', 'projects', 'users'));
    }

    public function store(Request $request)
    {
        $rules = [
            'project_id' => 'required|exists:projects,id',
            'topic'      => 'required|string|max:255',
            'category'   => 'nullable|in:notulensi,berita_acara,surat,lainnya',
            'participant_ids' => 'nullable|array',
            'participant_ids.*' => 'integer|exists:users,id',
        ];

        if ($request->filled('meeting_datetime')) {
            $rules['meeting_datetime'] = 'required|date';
        } else {
            $rules['meeting_date'] = 'required|date';
            $rules['meeting_time'] = 'nullable|string';
        }

        $request->validate($rules);

        DB::transaction(function () use ($request) {
            if ($request->filled('meeting_datetime')) {
                $ts = strtotime((string) $request->meeting_datetime);
                $meetingDate = date('Y-m-d', $ts);
                $meetingTime = date('H:i:s', $ts);
            } else {
                $meetingDate = date('Y-m-d', strtotime((string) $request->meeting_date));
                $meetingTime = $request->filled('meeting_time')
                    ? date('H:i:s', strtotime((string) $request->meeting_time))
                    : '09:00:00';
            }

            $participantIds = array_filter(array_map('intval', $request->input('participant_ids', [])));
            $discussion   = $this->sanitizeRichHtml($request->input('discussion_result'));
            $note         = $this->sanitizeRichHtml($request->input('attachments_note', $request->input('note')));

            $cleanDevTasks = $this->cleanTasks($request->input('developer_tasks', []));
            $cleanClientTasks = $this->cleanTasks($request->input('client_tasks', []));

            $attachmentFiles = [];
            try {
                if ($request->hasFile('attachments')) {
                    $files = $request->file('attachments');
                    $files = is_array($files) ? $files : [$files];
                    foreach ($files as $file) {
                        if (!$file) continue;
                        $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                        $this->storeAttachmentOrFail($file, $filename);
                        $attachmentFiles[] = $filename;
                    }
                } elseif ($request->hasFile('attachment')) {
                    $file = $request->file('attachment');
                    $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                    $this->storeAttachmentOrFail($file, $filename);
                    $attachmentFiles[] = $filename;
                }
            } catch (ValidationException $e) {
                // Submit gagal di tengah jalan: buang lampiran yang sudah terunggah agar tidak yatim di bucket.
                $this->discardStoredAttachments($attachmentFiles);
                throw $e;
            }

            $mom = MinutesOfMeeting::create([
                'project_id'        => $request->project_id,
                'meeting_date'      => $meetingDate,
                'meeting_time'      => $meetingTime,
                'location'          => $request->location,
                'topic'             => $request->topic,
                'category'          => $request->input('category', 'notulensi'),
                'participants'      => json_encode($participantIds),
                'discussion_result' => $discussion,
                'developer_tasks'   => $cleanDevTasks,
                'client_tasks'      => $cleanClientTasks,
                'attachments'       => $attachmentFiles,
                'note'              => $note,
                'created_by'        => auth()->id(),
            ]);

            NotificationService::notifyMomCreated($mom, auth()->id(), $participantIds);
            if (!empty($participantIds)) {
                NotificationService::notifyMomParticipantsTagged($mom, auth()->id(), $participantIds);
            }
        });

        return redirect()
            ->route('minutes-of-meeting.index')
            ->with('success', 'Minutes of Meeting berhasil disimpan');
    }

    public function show(Request $request, $id)
    {
        $mom = MinutesOfMeeting::with('project.client')->findOrFail($id);

        $meetingDateIso = $mom->meeting_date
            ? \Carbon\Carbon::parse($mom->meeting_date)->format('Y-m-d')
            : null;

        // Parse participant IDs and fetch user names
        $participantIds = [];
        $participantNames = [];
        if (is_array($mom->participants)) {
            $participantIds = array_filter(array_map('intval', $mom->participants));
        } elseif (is_string($mom->participants)) {
            $decoded = json_decode($mom->participants, true);
            if (is_array($decoded)) {
                $participantIds = array_filter(array_map('intval', $decoded));
            }
        }
        
        if (!empty($participantIds)) {
            $participantUsers = User::whereIn('id', $participantIds)->pluck('name')->all();
            $participantNames = implode(', ', $participantUsers);
        }

        $momData = [
            'id'                => $mom->id,
            'project_name'      => $mom->project->project_name ?? '-',
            'client_name'       => $mom->project->client->client_name ?? '-',
            'meeting_date'      => $meetingDateIso,
            'meeting_date_iso'  => $meetingDateIso,
            'meeting_time'      => $mom->meeting_time,
            'location'          => $mom->location,
            'topic'             => $mom->topic,
            'category'          => $mom->category ?? 'notulensi',
            'participants'      => $participantNames ?: '-',
            'discussion_result' => $mom->discussion_result,
            'client_tasks'      => $mom->client_tasks ?? [],
            'developer_tasks'   => $mom->developer_tasks ?? [],
            'note'              => $mom->note,
            'attachments'       => $mom->attachments ?? [],
            'file_base_url'     => url('/minutes-of-meeting/file'),
            'edit_url'          => route('minutes-of-meeting.edit', $mom->id),
        ];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'data'   => $momData,
            ]);
        }

        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Detail Minutes of Meeting',
        ];

        return view('pages.minutes-of-meeting.show', compact('mom', 'momData', 'breadcrumb'));
    }

    public function edit($id)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $projects = Project::orderBy('project_name')->get();
        $users = User::orderBy('name')->get();
        
        // Parse participant IDs from JSON if they exist
        $participantIds = [];
        if (is_array($mom->participants)) {
            $participantIds = array_filter(array_map('intval', $mom->participants));
        } elseif (is_string($mom->participants)) {
            $decoded = json_decode($mom->participants, true);
            if (is_array($decoded)) {
                $participantIds = array_filter(array_map('intval', $decoded));
            }
        }
        
        $breadcrumb = [
            'main' => 'MoM',
            'sub'  => 'Edit Minutes of Meeting',
        ];

        return view('pages.minutes-of-meeting.edit', compact('mom', 'projects', 'users', 'participantIds', 'breadcrumb'));
    }

    public function update(Request $request, $id)
    {
        $rules = [
            'project_id' => 'required|exists:projects,id',
            'topic'      => 'required|string|max:255',
            'category'   => 'nullable|in:notulensi,berita_acara,surat,lainnya',
            'attachment' => 'nullable|file|mimes:' . MediaStorage::MEETING_ATTACHMENT_EXTENSIONS . '|max:10240',
            'participant_ids' => 'nullable|array',
            'participant_ids.*' => 'integer|exists:users,id',
        ];

        if ($request->filled('meeting_datetime')) {
            $rules['meeting_datetime'] = 'required|date';
        } else {
            $rules['meeting_date'] = 'required|date';
            $rules['meeting_time'] = 'nullable|string';
        }

        $request->validate($rules);

        $mom = MinutesOfMeeting::findOrFail($id);

        DB::transaction(function () use ($request, $mom) {
            if ($request->filled('meeting_datetime')) {
                $ts = strtotime((string) $request->meeting_datetime);
                $meetingDate = date('Y-m-d', $ts);
                $meetingTime = date('H:i:s', $ts);
            } else {
                $meetingDate = date('Y-m-d', strtotime((string) $request->meeting_date));
                $meetingTime = $request->filled('meeting_time')
                    ? date('H:i:s', strtotime((string) $request->meeting_time))
                    : ($mom->meeting_time ?? '09:00:00');
            }

            $newParticipantIds = array_filter(array_map('intval', $request->input('participant_ids', [])));
            $discussion   = $this->sanitizeRichHtml($request->input('discussion_result'));
            $note         = $this->sanitizeRichHtml($request->input('attachments_note', $request->input('note')));

            $cleanDevTasks = $this->cleanTasks($request->input('developer_tasks', []));
            $cleanClientTasks = $this->cleanTasks($request->input('client_tasks', []));

            $attachmentFiles = $mom->attachments;
            if ($request->hasFile('attachments')) {
                $uploaded = [];
                $files = $request->file('attachments');
                $files = is_array($files) ? $files : [$files];
                try {
                    foreach ($files as $file) {
                        if (!$file) continue;
                        $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                        $this->storeAttachmentOrFail($file, $filename);
                        $uploaded[] = $filename;
                    }
                } catch (ValidationException $e) {
                    // Submit gagal di tengah jalan: buang lampiran baru agar tidak yatim di bucket.
                    $this->discardStoredAttachments($uploaded);
                    throw $e;
                }
                if (!empty($uploaded)) {
                    $attachmentFiles = $uploaded;
                }
            } elseif ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $filename = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
                $this->storeAttachmentOrFail($file, $filename);
                $attachmentFiles = [$filename];
            }

            $mom->update([
                'project_id'        => $request->project_id,
                'meeting_date'      => $meetingDate,
                'meeting_time'      => $meetingTime,
                'location'          => $request->location,
                'topic'             => $request->topic,
                'category'          => $request->input('category', $mom->category ?? 'notulensi'),
                'participants'      => json_encode($newParticipantIds),
                'discussion_result' => $discussion,
                'developer_tasks'   => $cleanDevTasks,
                'client_tasks'      => $cleanClientTasks,
                'attachments'       => $attachmentFiles,
                'note'              => $note,
            ]);

            if (!empty($newParticipantIds)) {
                NotificationService::notifyMomParticipantsTagged($mom, auth()->id(), $newParticipantIds, true);
            }
        });

        return redirect()->route('minutes-of-meeting.index')->with('success', 'MoM berhasil diperbarui');
    }

    public function destroy(Request $request, $id)
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        foreach ($mom->attachments as $filename) {
            if (is_string($filename) && $filename !== '') {
                MediaStorage::deleteStored($filename, 'minutes-of-meeting');
            }
        }
        $mom->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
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
                $user = auth()->user();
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

    public function generatePdf($id)
    {
        $mom = MinutesOfMeeting::with('project')->findOrFail($id);

        $pdf = Pdf::loadView(
            'pages.minutes-of-meeting.pdf.minutes-of-meeting',
            compact('mom')
        )->setPaper('A4', 'portrait');

        return $pdf->download('Surat_Konfirmasi_MoM_' . $mom->id . '.pdf');
    }

    /** Hapus lampiran yang sudah terunggah pada submit yang gagal, agar tidak tertinggal di bucket. */
    private function discardStoredAttachments(array $filenames): void
    {
        foreach ($filenames as $filename) {
            if (is_string($filename) && $filename !== '') {
                MediaStorage::deleteStored($filename, 'minutes-of-meeting');
            }
        }
    }

    /**
     * Simpan lampiran MoM; bila gagal, lempar error yang menyebut alasan asli dari storage
     * supaya lampiran tidak hilang diam-diam dari form.
     */
    private function storeAttachmentOrFail(UploadedFile $file, string $filename): void
    {
        if (MediaStorage::storeUploaded($file, 'minutes-of-meeting', $filename)) {
            return;
        }

        throw ValidationException::withMessages([
            'attachments' => MediaStorage::uploadFailureMessage(
                'Lampiran "' . $file->getClientOriginalName() . '" gagal diunggah ke storage, jadi Minutes of Meeting tidak disimpan'
            ),
        ]);
    }

    private function sanitizeRichHtml(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }
        $clean = trim($html);
        if ($clean === '') {
            return '';
        }
        // Decode entities once if double-escaped from editor, while removing dangerous tags/attrs
        $clean = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $clean);
        $clean = preg_replace('/<iframe\b[^>]*>[\s\S]*?<\/iframe>/i', '', $clean);
        $clean = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/href\s*=\s*(["\'])\s*javascript:[\s\S]*?\1/i', 'href="#"', $clean);
        return strip_tags($clean, '<p><br><ul><ol><li><strong><b><em><i><u><s><blockquote><h1><h2><h3><h4><a>');
    }

    private function normalizeParticipantsInput($raw): string
    {
        if (is_array($raw)) {
            $items = array_values(array_filter(array_map(fn ($v) => trim(strip_tags((string) $v)), $raw)));
            if (empty($items)) {
                return '';
            }
            return '<ul>' . implode('', array_map(fn ($item) => '<li>' . e($item) . '</li>', $items)) . '</ul>';
        }
        return (string) ($this->sanitizeRichHtml(is_string($raw) ? $raw : '') ?? '');
    }

    private function cleanTasks($rawTasks): array
    {
        if (!is_array($rawTasks)) {
            return [];
        }

        $result = [];
        foreach ($rawTasks as $task) {
            if (!is_array($task)) {
                continue;
            }
            $cleaned = array_map(fn ($v) => is_string($v) ? trim(strip_tags($v)) : $v, $task);
            if (!empty($cleaned['task']) || !empty($cleaned['deadline']) || !empty($cleaned['case_code'])) {
                $result[] = $cleaned;
            }
        }
        return $result;
    }
}
