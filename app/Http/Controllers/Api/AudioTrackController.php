<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AudioTrack\FinalizeAudioTrackUploadRequest;
use App\Http\Requests\AudioTrack\PrepareAudioTrackUploadRequest;
use App\Http\Requests\AudioTrack\StoreAudioTrackRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackOrderRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackRequest;
use App\Models\AudioTrack;
use App\Services\AudioTrackService;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class AudioTrackController extends Controller
{
    public function __construct(
        private readonly AudioTrackService $audioTrackService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tracks = $this->audioTrackService->listForUser($request->user());

        return response()->json([
            'status' => true,
            'message' => 'Daftar lagu berhasil diambil.',
            'data' => $tracks->map(fn ($t) => $t->toApiArray())->values(),
        ]);
    }

    public function store(StoreAudioTrackRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $track = $this->audioTrackService->createTrack(
            $request->user(),
            $request->file('audio'),
            $validated['title'] ?? null
        );

        if (! $track) {
            return response()->json([
                'status' => false,
                'message' => MediaStorage::uploadFailureMessage('Upload lagu gagal'),
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lagu berhasil diunggah.',
            'data' => $track->toApiArray(),
        ], 201);
    }

    public function createUploadUrl(PrepareAudioTrackUploadRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $prepared = $this->audioTrackService->prepareDirectUpload(
            $request->user(),
            (string) $validated['filename'],
            (int) $validated['size'],
            $validated['title'] ?? null
        );

        if ($prepared === null) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal menyiapkan URL unggah lagu. Coba lagi.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'URL unggah berhasil disiapkan.',
            'data' => $prepared,
        ]);
    }

    public function finalizeUpload(FinalizeAudioTrackUploadRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $track = $this->audioTrackService->finalizeDirectUpload(
            $request->user(),
            (string) $validated['token'],
            $validated['title'] ?? null
        );

        return response()->json([
            'status' => true,
            'message' => 'Lagu berhasil diunggah.',
            'data' => $track->toApiArray(),
        ], 201);
    }

    public function updateOrder(UpdateAudioTrackOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $this->audioTrackService->updateOrder($request->user(), $validated['tracks']);

        return response()->json([
            'status' => true,
            'message' => 'Urutan diperbarui',
            'data' => null,
        ]);
    }

    public function update(UpdateAudioTrackRequest $request, int $id): JsonResponse
    {
        $track = $this->audioTrackService->updateTrack(
            $request->user(),
            $id,
            $request->validated()
        );

        return response()->json([
            'status' => true,
            'message' => 'Lagu diperbarui',
            'data' => $track->toApiArray(true),
        ]);
    }

    /**
     * GET /api/v1/audio-tracks/{id}/stream
     * Streaming dengan header Bearer; mendukung Range/206.
     */
    public function stream(Request $request, int $id): Response|JsonResponse
    {
        $track = $this->audioTrackService->findOwnedTrack($request->user(), $id);

        if (! $track) {
            return response()->json([
                'status' => false,
                'message' => 'Lagu tidak ditemukan.',
            ], 404);
        }

        $response = MediaStorage::serveAudioStream((string) $track->path, 'audio', $track->disk);

        if (! $response) {
            return response()->json([
                'status' => false,
                'message' => 'File lagu tidak ditemukan.',
            ], 404);
        }

        return $response;
    }

    /**
     * GET /api/v1/audio-tracks/{id}/stream-url
     * Tautan bertanda tangan (15 menit) untuk pemutar audio yang tidak bisa kirim Bearer.
     */
    public function streamUrl(Request $request, int $id): JsonResponse
    {
        $track = $this->audioTrackService->findOwnedTrack($request->user(), $id);

        if (! $track) {
            return response()->json([
                'status' => false,
                'message' => 'Lagu tidak ditemukan.',
            ], 404);
        }

        $expiresAt = now()->addMinutes(15);
        $url = URL::temporarySignedRoute('api.audio-track.stream', $expiresAt, ['id' => $track->id]);

        return response()->json([
            'status' => true,
            'message' => 'Tautan streaming berhasil dibuat.',
            'data' => [
                'url' => $url,
                'expires_at' => $expiresAt->toIso8601String(),
            ],
        ]);
    }

    /**
     * GET /api/v1/media/audio-tracks/{id}/stream (middleware signed, tanpa Bearer).
     */
    public function serveSignedStream(int $id): Response|JsonResponse
    {
        $track = AudioTrack::find($id);

        if (! $track) {
            return response()->json([
                'status' => false,
                'message' => 'Lagu tidak ditemukan.',
            ], 404);
        }

        $response = MediaStorage::serveAudioStream((string) $track->path, 'audio', $track->disk);

        if (! $response) {
            return response()->json([
                'status' => false,
                'message' => 'File lagu tidak ditemukan.',
            ], 404);
        }

        return $response;
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->audioTrackService->deleteTrack($request->user(), $id);

        return response()->json([
            'status' => true,
            'message' => 'Lagu dihapus',
            'data' => null,
        ]);
    }
}
