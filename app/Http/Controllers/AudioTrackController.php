<?php

namespace App\Http\Controllers;

use App\Models\AudioTrack;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'audio' => 'required|file|mimes:mp3,wav,ogg,m4a|max:10240', // 10MB
            'title' => 'nullable|string|max:255',
        ]);

        $file = $request->file('audio');
        $filename = time() . '_' . $file->getClientOriginalName();
        
        if (!MediaStorage::storeUploaded($file, 'audio', $filename)) {
            return response()->json(['message' => 'Upload gagal'], 500);
        }

        $maxOrder = Auth::user()->audioTracks()->max('sort_order') ?? 0;
        
        $track = Auth::user()->audioTracks()->create([
            'title' => $validated['title'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'filename' => $filename,
            'path' => 'audio/' . $filename,
            'disk' => 'public',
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

    public function updateOrder(Request $request)
    {
        $validated = $request->validate([
            'tracks' => 'required|array',
            'tracks.*.id' => 'required|exists:audio_tracks,id',
            'tracks.*.order' => 'required|integer|min:0',
        ]);

        foreach ($validated['tracks'] as $item) {
            AudioTrack::where('id', $item['id'])
                ->where('uploaded_by', Auth::id())
                ->update(['sort_order' => $item['order']]);
        }

        return response()->json(['status' => true, 'message' => 'Urutan diperbarui']);
    }

    public function destroy($id)
    {
        $track = Auth::user()->audioTracks()->findOrFail($id);
        
        MediaStorage::delete($track->filename, 'audio');
        $track->delete();

        return response()->json(['status' => true, 'message' => 'Lagu dihapus']);
    }
}
