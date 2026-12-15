<?php

namespace App\Http\Controllers;

use App\Http\Requests\AudioTrack\StoreAudioTrackRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackOrderRequest;
use App\Http\Requests\AudioTrack\UpdateAudioTrackRequest;
use App\Models\AudioTrack;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\Auth;

class AudioTrackController extends Controller
{
    public function index()
    {
        $tracks = Auth::user()->audioTracks()->orderBy('sort_order')->get();
        
        return response()->json([
            'status' => true,
            'tracks' => $tracks->map(fn($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'filename' => $t->filename,
                'sort_order' => $t->sort_order,
                'url' => url('/audio/' . $t->filename),
            ])
        ]);
    }

    public function store(StoreAudioTrackRequest $request)
    {
        $validated = $request->validated();

        $file = $request->file('audio');
        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $filename = time() . '_' . $safeBase;

        $stored = MediaStorage::storeUploaded($file, 'audio', $filename);
        if (!$stored) {
            return response()->json([
                'message' => MediaStorage::uploadFailureMessage('Upload lagu gagal'),
            ], 500);
        }

        $maxOrder = Auth::user()->audioTracks()->max('sort_order') ?? 0;

        $track = Auth::user()->audioTracks()->create([
            'title' => $validated['title'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'filename' => $filename,
            'path' => $stored,
            'disk' => MediaStorage::diskName(),
            'sort_order' => $maxOrder + 1,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => true,
            'track' => [
                'id' => $track->id,
                'title' => $track->title,
                'filename' => $track->filename,
                'sort_order' => $track->sort_order,
                'url' => url('/audio/' . $track->filename),
            ]
        ]);
    }

    public function updateOrder(UpdateAudioTrackOrderRequest $request)
    {
        $validated = $request->validated();

        foreach ($validated['tracks'] as $item) {
            AudioTrack::where('id', $item['id'])
                ->where('uploaded_by', Auth::id())
                ->update(['sort_order' => $item['order']]);
        }

        return response()->json(['status' => true, 'message' => 'Urutan diperbarui']);
    }

    public function update(UpdateAudioTrackRequest $request, $id)
    {
        $track = Auth::user()->audioTracks()->findOrFail($id);
        $validated = $request->validated();

        $track->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Lagu diperbarui',
            'track' => [
                'id' => $track->id,
                'title' => $track->title,
                'filename' => $track->filename,
                'sort_order' => $track->sort_order,
                'is_active' => $track->is_active,
                'url' => url('/audio/' . basename($track->filename)),
            ],
        ]);
    }

    public function destroy($id)
    {
        $track = Auth::user()->audioTracks()->findOrFail($id);
        $track->delete();

        return response()->json(['status' => true, 'message' => 'Lagu dihapus']);
    }
}
