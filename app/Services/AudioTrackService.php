<?php

namespace App\Services;

use App\Models\AudioTrack;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;

class AudioTrackService
{
    public function listForUser(User $user): Collection
    {
        return $user->audioTracks()->orderBy('sort_order')->get();
    }

    public function createTrack(User $user, UploadedFile $file, ?string $title = null): ?AudioTrack
    {
        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $filename = time().'_'.$safeBase;

        $stored = MediaStorage::storeUploaded($file, 'audio', $filename);
        if (! $stored) {
            return null;
        }

        $maxOrder = $user->audioTracks()->max('sort_order') ?? 0;

        return $user->audioTracks()->create([
            'title' => $title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'filename' => $filename,
            'path' => $stored,
            'disk' => MediaStorage::diskName(),
            'sort_order' => $maxOrder + 1,
            'is_active' => true,
        ]);
    }

    public function updateOrder(User $user, array $tracks): void
    {
        foreach ($tracks as $item) {
            AudioTrack::where('id', $item['id'])
                ->where('uploaded_by', $user->id)
                ->update(['sort_order' => $item['order']]);
        }
    }

    public function updateTrack(User $user, int $id, array $validated): AudioTrack
    {
        $track = $user->audioTracks()->findOrFail($id);
        $track->update($validated);

        return $track;
    }

    public function findOwnedTrack(User $user, int $id): ?AudioTrack
    {
        return $user->audioTracks()->find($id);
    }

    public function deleteTrack(User $user, int $id): void
    {
        $track = $user->audioTracks()->findOrFail($id);
        $track->delete();
    }
}
