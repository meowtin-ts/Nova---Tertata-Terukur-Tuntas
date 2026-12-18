<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AudioTrack\StoreAudioTrackRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackOrderRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackRequest;
use App\Services\AudioTrackService;
use App\Support\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
