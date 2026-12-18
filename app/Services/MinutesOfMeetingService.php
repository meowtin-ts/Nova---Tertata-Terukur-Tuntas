<?php

namespace App\Services;

use App\Models\MinutesOfMeeting;
use App\Models\User;
use App\Support\MediaStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handles Minutes of Meeting persistence, attachment lifecycle, HTML sanitization, and formatting.
 */
class MinutesOfMeetingService
{
    public function createMom(Request $request, int $actorId): MinutesOfMeeting
    {
        return DB::transaction(function () use ($request, $actorId) {
            [$meetingDate, $meetingTime] = $this->resolveMeetingDateTime($request, '09:00:00');
            $participantIds = array_filter(array_map('intval', $request->input('participant_ids', [])));
            $attachmentFiles = $this->storeUploadedAttachments($request);

            $mom = MinutesOfMeeting::create([
                'project_id' => $request->project_id,
                'meeting_date' => $meetingDate,
                'meeting_time' => $meetingTime,
                'location' => $request->location,
                'topic' => $request->topic,
                'category' => $request->input('category', 'notulensi'),
                'participants' => json_encode($participantIds),
                'discussion_result' => $this->sanitizeRichHtml($request->input('discussion_result')),
                'developer_tasks' => $this->cleanTasks($request->input('developer_tasks', [])),
                'client_tasks' => $this->cleanTasks($request->input('client_tasks', [])),
                'attachments' => $attachmentFiles,
                'note' => $this->sanitizeRichHtml($request->input('attachments_note', $request->input('note'))),
                'created_by' => $actorId,
            ]);

            NotificationService::notifyMomCreated($mom, $actorId, $participantIds);
            if (!empty($participantIds)) {
                NotificationService::notifyMomParticipantsTagged($mom, $actorId, $participantIds);
            }

            return $mom;
        });
    }

    public function updateMom(Request $request, MinutesOfMeeting $mom, int $actorId): MinutesOfMeeting
    {
        return DB::transaction(function () use ($request, $mom, $actorId) {
            [$meetingDate, $meetingTime] = $this->resolveMeetingDateTime($request, $mom->meeting_time ?? '09:00:00');
            $newParticipantIds = array_filter(array_map('intval', $request->input('participant_ids', [])));

            $uploaded = $this->storeUploadedAttachments($request);
            $attachmentFiles = !empty($uploaded) ? $uploaded : $mom->attachments;

            $mom->update([
                'project_id' => $request->project_id,
                'meeting_date' => $meetingDate,
                'meeting_time' => $meetingTime,
                'location' => $request->location,
                'topic' => $request->topic,
                'category' => $request->input('category', $mom->category ?? 'notulensi'),
                'participants' => json_encode($newParticipantIds),
                'discussion_result' => $this->sanitizeRichHtml($request->input('discussion_result')),
                'developer_tasks' => $this->cleanTasks($request->input('developer_tasks', [])),
                'client_tasks' => $this->cleanTasks($request->input('client_tasks', [])),
                'attachments' => $attachmentFiles,
                'note' => $this->sanitizeRichHtml($request->input('attachments_note', $request->input('note'))),
            ]);

            if (!empty($newParticipantIds)) {
                NotificationService::notifyMomParticipantsTagged($mom, $actorId, $newParticipantIds, true);
            }

            return $mom;
        });
    }

    public function buildDetailPayload(MinutesOfMeeting $mom): array
    {
        $meetingDateIso = $mom->meeting_date ? Carbon::parse($mom->meeting_date)->format('Y-m-d') : null;
        $participantIds = $this->parseParticipantIds($mom);
        $participantNames = !empty($participantIds)
            ? implode(', ', User::whereIn('id', $participantIds)
                ->orderBy('name')
                ->get(['id', 'name', 'role'])
                ->map(fn ($u) => $u->name . ' (' . ucfirst($u->role ?? 'staff') . ')')
                ->all())
            : '';

        return [
            'id' => $mom->id,
            'project_name' => $mom->project->project_name ?? '-',
            'client_name' => $mom->project->client->client_name ?? '-',
            'meeting_date' => $meetingDateIso,
            'meeting_date_iso' => $meetingDateIso,
            'meeting_time' => $mom->meeting_time,
            'location' => $mom->location,
            'topic' => $mom->topic,
            'category' => $mom->category ?? 'notulensi',
            'participants' => $participantNames ?: '-',
            'discussion_result' => $mom->discussion_result,
            'client_tasks' => $mom->client_tasks ?? [],
            'developer_tasks' => $mom->developer_tasks ?? [],
            'note' => $mom->note,
            'attachments' => $mom->attachments ?? [],
            'file_base_url' => url('/minutes-of-meeting/file'),
            'edit_url' => route('minutes-of-meeting.edit', $mom->id),
        ];
    }

    /**
     * Data view PDF Surat Konfirmasi MoM (dipakai bersama oleh web dan API).
     */
    public function buildPdfData(MinutesOfMeeting $mom): array
    {
        $participantIds = $this->parseParticipantIds($mom);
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

        return [
            'mom' => $mom,
            'participantsText' => $participantsText,
            'discussionText' => $discussionText,
            'noteText' => $noteText,
            'clientTaskItems' => $clientTaskItems,
            'devTaskItems' => $devTaskItems,
            'hasClientTasks' => $hasClientTasks,
            'hasDevTasks' => $hasDevTasks,
            'attachmentText' => $attachmentText,
        ];
    }

    /**
     * Render PDF Surat Konfirmasi MoM sebagai unduhan.
     */
    public function renderPdfDownload(MinutesOfMeeting $mom): Response
    {
        $pdf = Pdf::loadView(
            'pages.minutes-of-meeting.pdf.minutes-of-meeting',
            $this->buildPdfData($mom)
        )->setPaper('A4', 'portrait');

        return $pdf->download('Surat_Konfirmasi_MoM_' . $mom->id . '.pdf');
    }

    /**
     * Cari nama lampiran yang benar-benar terdaftar pada MoM (tanpa path traversal).
     * Mengembalikan null kalau tidak terdaftar.
     */
    public function resolveAttachmentFilename(MinutesOfMeeting $mom, string $filename): ?string
    {
        $safeName = basename($filename);
        if ($safeName === '' || $safeName !== $filename || str_contains($filename, '..')) {
            return null;
        }

        $attachments = is_array($mom->attachments) ? $mom->attachments : (json_decode((string) $mom->attachments, true) ?? []);

        foreach ($attachments as $attachment) {
            if (is_string($attachment) && basename($attachment) === $safeName) {
                return $safeName;
            }
        }

        return null;
    }

    /**
     * Kirim file lampiran MoM ke klien. Null kalau lampiran tidak terdaftar atau file fisik tidak ada.
     */
    public function downloadAttachment(MinutesOfMeeting $mom, string $filename): ?Response
    {
        $safeName = $this->resolveAttachmentFilename($mom, $filename);
        if ($safeName === null) {
            return null;
        }

        return MediaStorage::serveFile($safeName, 'minutes-of-meeting', null, 3600);
    }

    public function selectedParticipantIdsForForm(?MinutesOfMeeting $mom = null): array
    {
        $default = $mom ? $this->parseParticipantIds($mom) : [];

        return array_map('intval', (array) old('participant_ids', $default));
    }

    public function parseParticipantIds(MinutesOfMeeting $mom): array
    {
        if (is_array($mom->participants)) {
            return array_filter(array_map('intval', $mom->participants));
        }

        if (is_string($mom->participants)) {
            $decoded = json_decode($mom->participants, true);
            if (is_array($decoded)) {
                return array_filter(array_map('intval', $decoded));
            }
        }

        return [];
    }

    private function resolveMeetingDateTime(Request $request, string $fallbackTime): array
    {
        if ($request->filled('meeting_datetime')) {
            $ts = strtotime((string) $request->meeting_datetime);

            return [date('Y-m-d', $ts), date('H:i:s', $ts)];
        }

        $meetingDate = date('Y-m-d', strtotime((string) $request->meeting_date));
        $meetingTime = $request->filled('meeting_time')
            ? date('H:i:s', strtotime((string) $request->meeting_time))
            : $fallbackTime;

        return [$meetingDate, $meetingTime];
    }

    private function storeUploadedAttachments(Request $request): array
    {
        $attachmentFiles = [];
        try {
            if ($request->hasFile('attachments')) {
                $files = $request->file('attachments');
                $files = is_array($files) ? $files : [$files];
                foreach ($files as $file) {
                    if (!$file) {
                        continue;
                    }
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
            $this->discardStoredAttachments($attachmentFiles);
            throw $e;
        }

        return $attachmentFiles;
    }

    private function discardStoredAttachments(array $filenames): void
    {
        foreach ($filenames as $filename) {
            if (is_string($filename) && $filename !== '') {
                MediaStorage::deleteStored($filename, 'minutes-of-meeting');
            }
        }
    }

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
        $clean = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $clean);
        $clean = preg_replace('/<iframe\b[^>]*>[\s\S]*?<\/iframe>/i', '', $clean);
        $clean = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/href\s*=\s*(["\'])\s*javascript:[\s\S]*?\1/i', 'href="#"', $clean);

        return strip_tags($clean, '<p><br><ul><ol><li><strong><b><em><i><u><s><blockquote><h1><h2><h3><h4><a>');
    }

    private function cleanTasks(mixed $rawTasks): array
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
