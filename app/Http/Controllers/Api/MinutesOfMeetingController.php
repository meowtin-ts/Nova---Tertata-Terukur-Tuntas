<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MinutesOfMeeting\StoreMinutesOfMeetingRequest;
use App\Http\Requests\MinutesOfMeeting\UpdateMinutesOfMeetingRequest;
use App\Models\MinutesOfMeeting;
use App\Services\MinutesOfMeetingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class MinutesOfMeetingController extends Controller
{
    public function __construct(
        private readonly MinutesOfMeetingService $momService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $moms = MinutesOfMeeting::with('project.client')
            ->visibleTo($request->user())
            ->latest('meeting_date')
            ->paginate(15);

        return response()->json([
            'status' => true,
            'data' => $moms,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $mom = MinutesOfMeeting::with('project.client')->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $this->momService->buildDetailPayload($mom),
        ]);
    }

    public function store(StoreMinutesOfMeetingRequest $request): JsonResponse
    {
        $mom = $this->momService->createMom($request, $request->user()->id);

        return response()->json([
            'status' => true,
            'message' => 'Minutes of Meeting berhasil dibuat.',
            'data' => $mom,
        ], 201);
    }

    public function update(UpdateMinutesOfMeetingRequest $request, int $id): JsonResponse
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $updated = $this->momService->updateMom($request, $mom, $request->user()->id);

        return response()->json([
            'status' => true,
            'message' => 'Minutes of Meeting berhasil diperbarui.',
            'data' => $updated,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $mom = MinutesOfMeeting::findOrFail($id);
        $mom->delete();

        return response()->json([
            'status' => true,
            'message' => 'Minutes of Meeting berhasil dihapus.',
        ]);
    }

    /**
     * GET /api/v1/minutes-of-meeting/{id}/pdf
     */
    public function downloadPdf(Request $request, int $id): Response|JsonResponse
    {
        $mom = $this->resolveVisibleMom($request, $id);

        return $this->momService->renderPdfDownload($mom);
    }

    /**
     * GET /api/v1/minutes-of-meeting/{id}/attachments/{filename}
     */
    public function downloadAttachment(Request $request, int $id, string $filename): Response|JsonResponse
    {
        $mom = $this->resolveVisibleMom($request, $id);

        $response = $this->momService->downloadAttachment($mom, $filename);

        if (! $response) {
            return response()->json([
                'status' => false,
                'message' => 'Lampiran tidak ditemukan.',
            ], 404);
        }

        return $response;
    }

    /**
     * GET /api/v1/minutes-of-meeting/{id}/attachments/{filename}/url
     */
    public function attachmentUrl(Request $request, int $id, string $filename): JsonResponse
    {
        $mom = $this->resolveVisibleMom($request, $id);

        $safeName = $this->momService->resolveAttachmentFilename($mom, $filename);
        if ($safeName === null) {
            return response()->json([
                'status' => false,
                'message' => 'Lampiran tidak ditemukan.',
            ], 404);
        }

        $expiresAt = now()->addMinutes(5);
        $url = URL::temporarySignedRoute(
            'api.mom-attachments.file',
            $expiresAt,
            ['id' => $mom->id, 'filename' => $safeName]
        );

        return response()->json([
            'status' => true,
            'message' => 'Tautan unduhan berhasil dibuat.',
            'data' => [
                'url' => $url,
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/v1/media/mom-attachments/{id}/{filename} (middleware signed)
     */
    public function serveSignedAttachment(int $id, string $filename): Response|JsonResponse
    {
        $mom = MinutesOfMeeting::findOrFail($id);

        $response = $this->momService->downloadAttachment($mom, $filename);

        if (! $response) {
            return response()->json([
                'status' => false,
                'message' => 'Lampiran tidak ditemukan.',
            ], 404);
        }

        return $response;
    }

    /**
     * MoM yang boleh diakses user; tidak ada / di luar scope -> 404.
     */
    private function resolveVisibleMom(Request $request, int $id): MinutesOfMeeting
    {
        return MinutesOfMeeting::with('project')
            ->visibleTo($request->user())
            ->whereKey($id)
            ->firstOrFail();
    }
}
