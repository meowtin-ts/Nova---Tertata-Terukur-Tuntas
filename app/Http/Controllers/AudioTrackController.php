<?php

namespace App\Http\Controllers;

use App\Http\Requests\AudioTrack\StoreAudioTrackRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackOrderRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackRequest;
use App\Services\AudioTrackService;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\Auth;

class AudioTrackController extends Controller
{
    public function __construct(
        private readonly AudioTrackService $audioTrackService
    ) {}

    public function index()
    {
        $tracks = $this->audioTrackService->listForUser(Auth::user());

        return response()->json([
            'status' => true,
            'tracks' => $tracks->map(fn ($t) => $t->toApiArray()),
        ]);
    }

    public function store(StoreAudioTrackRequest $request)
    {
        $validated = $request->validated();
        $track = $this->audioTrackService->createTrack(
            Auth::user(),
            $request->file('audio'),
            $validated['title'] ?? null
        );

        if (! $track) {
            return response()->json([
                'message' => MediaStorage::uploadFailureMessage('Upload lagu gagal'),
            ], 500);
        }

        return response()->json([
            'status' => true,
            'track' => $track->toApiArray(),
        ]);
    }

    public function updateOrder(UpdateAudioTrackOrderRequest $request)
    {
        $validated = $request->validated();
        $this->audioTrackService->updateOrder(Auth::user(), $validated['tracks']);

        return response()->json(['status' => true, 'message' => 'Urutan diperbarui']);
    }

    public function update(UpdateAudioTrackRequest $request, $id)
    {
        $track = $this->audioTrackService->updateTrack(
            Auth::user(),
            (int) $id,
            $request->validated()
        );

        return response()->json([
            'status' => true,
            'message' => 'Lagu diperbarui',
            'track' => $track->toApiArray(true),
        ]);
    }

    public function destroy($id)
    {
        $this->audioTrackService->deleteTrack(Auth::user(), (int) $id);

        return response()->json(['status' => true, 'message' => 'Lagu dihapus']);
    }
}
