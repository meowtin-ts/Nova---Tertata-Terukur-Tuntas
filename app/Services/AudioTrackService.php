<?php

namespace App\Services;

use App\Models\AudioTrack;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AudioTrackService
{
    private const DIRECT_UPLOAD_TTL_MINUTES = 10;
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

    public function prepareDirectUpload(User $user, string $originalFilename, int $size, ?string $title = null): ?array
    {
        if (! MediaStorage::isCloud()) {
            return ['direct_upload' => false];
        }

        $originalName = basename(str_replace('\\', '/', $originalFilename));
        $mime = MediaStorage::audioMimeTypeForFilename($originalName);

        if ($mime === null) {
            throw ValidationException::withMessages([
                'filename' => 'Format nama file harus salah satu dari: ' . MediaStorage::AUDIO_EXTENSIONS . '.',
            ]);
        }

        do {
            $filename = $this->generateStoredFilename($originalName);
            $path = 'audio/' . $filename;
        } while (AudioTrack::where('path', $path)->exists());

        $upload = MediaStorage::temporaryUploadUrl($path, $mime, self::DIRECT_UPLOAD_TTL_MINUTES);

        if ($upload === null) {
            return null;
        }

        $expiresAt = now()->addMinutes(self::DIRECT_UPLOAD_TTL_MINUTES);
        $resolvedTitle = trim((string) ($title ?? ''));

        if ($resolvedTitle === '') {
            $resolvedTitle = pathinfo($originalName, PATHINFO_FILENAME);
        }

        $payload = [
            'user_id' => (int) $user->id,
            'path' => $path,
            'filename' => $filename,
            'title' => $resolvedTitle,
            'size' => $size,
            'expires_at' => $expiresAt->getTimestamp(),
        ];

        return [
            'direct_upload' => true,
            'upload_url' => $upload['url'],
            'headers' => $upload['headers'],
            'path' => $path,
            'filename' => $filename,
            'token' => Crypt::encryptString(json_encode($payload)),
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    public function finalizeDirectUpload(User $user, string $token, ?string $titleOverride = null): AudioTrack
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'audio' => 'Sesi unggah tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        if (
            ! is_array($payload)
            || (int) ($payload['user_id'] ?? 0) !== (int) $user->id
            || (int) ($payload['expires_at'] ?? 0) < now()->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'audio' => 'Sesi unggah tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        $path = (string) ($payload['path'] ?? '');
        $filename = (string) ($payload['filename'] ?? '');

        if (
            ! preg_match('#^audio/[A-Za-z0-9][A-Za-z0-9._-]*$#', $path)
            || basename($path) !== $filename
            || ! MediaStorage::isAllowedAudioFilename($filename)
        ) {
            throw ValidationException::withMessages(['audio' => 'Path unggahan tidak valid.']);
        }

        $diskName = MediaStorage::diskName();

        if (! MediaStorage::isCloud($diskName)) {
            throw ValidationException::withMessages(['audio' => 'Penyimpanan cloud belum dikonfigurasi.']);
        }

        try {
            $disk = MediaStorage::disk($diskName);
            $exists = $disk->exists($path);
        } catch (\Throwable $e) {
            $exists = false;
        }

        if (! $exists) {
            throw ValidationException::withMessages([
                'audio' => 'File lagu belum terunggah ke penyimpanan. Silakan coba lagi.',
            ]);
        }

        if (AudioTrack::where('path', $path)->exists()) {
            throw ValidationException::withMessages(['audio' => 'File lagu sudah tercatat di playlist.']);
        }

        try {
            $size = (int) $disk->size($path);
        } catch (\Throwable $e) {
            $size = 0;
        }

        if ($size <= 0 || $size > MediaStorage::MAX_AUDIO_BYTES) {
            MediaStorage::deleteStored($path, 'audio', $diskName);

            throw ValidationException::withMessages([
                'audio' => 'Ukuran file terlalu besar (maksimal 10 MB).',
            ]);
        }

        $resolvedTitle = trim((string) ($titleOverride ?? ''));
        if ($resolvedTitle === '') {
            $resolvedTitle = trim((string) ($payload['title'] ?? ''));
        }
        if ($resolvedTitle === '') {
            $resolvedTitle = pathinfo($filename, PATHINFO_FILENAME);
        }

        $maxOrder = $user->audioTracks()->max('sort_order') ?? 0;

        try {
            return $user->audioTracks()->create([
                'title' => $resolvedTitle,
                'filename' => $filename,
                'path' => $path,
                'disk' => $diskName,
                'sort_order' => $maxOrder + 1,
                'is_active' => true,
            ]);
        } catch (\Throwable $e) {
            MediaStorage::deleteStored($path, 'audio', $diskName);
            throw $e;
        }
    }

    private function generateStoredFilename(string $originalFilename): string
    {
        $safeBase = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($originalFilename));
        $safeBase = ltrim((string) $safeBase, '.') ?: 'audio';

        return time() . '_' . Str::lower(Str::random(6)) . '_' . $safeBase;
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
