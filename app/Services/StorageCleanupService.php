<?php

namespace App\Services;

use App\Models\AudioTrack;
use App\Models\MinutesOfMeeting;
use App\Models\ProjectDocument;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StorageCleanupService
{
    public const ALLOWED_FOLDERS = [
        'audio',
        'documents',
        'minutes-of-meeting',
        'users',
        'banners',
    ];

    /**
     * Normalize and strictly validate a stored path so only relative paths
     * inside Nova's known media folders can ever be deleted.
     */
    public static function normalizeAndValidatePath(?string $storedPath, string $defaultFolder = ''): ?string
    {
        if (!is_string($storedPath)) {
            return null;
        }

        $raw = trim($storedPath);
        if ($raw === '' || $raw === '/') {
            return null;
        }

        // Reject leading slashes, traversal segments, backslashes, null bytes, and URLs.
        if (
            str_starts_with($raw, '/')
            || str_contains($raw, '..')
            || str_contains($raw, '\\')
            || str_contains($raw, "\0")
            || preg_match('#^[a-zA-Z][a-zA-Z0-9+.-]*://#', $raw) === 1
        ) {
            return null;
        }

        $normalizedDefaultFolder = trim($defaultFolder, '/');

        if (!str_contains($raw, '/')) {
            if (!in_array($normalizedDefaultFolder, self::ALLOWED_FOLDERS, true)) {
                return null;
            }
            $candidate = $normalizedDefaultFolder . '/' . $raw;
        } else {
            $candidate = $raw;
        }

        $segments = explode('/', $candidate);
        if (count($segments) < 2) {
            return null;
        }

        $folder = $segments[0];
        if (!in_array($folder, self::ALLOWED_FOLDERS, true)) {
            return null;
        }

        if ($normalizedDefaultFolder !== '' && $folder !== $normalizedDefaultFolder) {
            return null;
        }

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return $candidate;
    }

    /**
     * Decode an attachments / multi-file value (array, JSON, or legacy double-encoded JSON).
     *
     * @return list<string>
     */
    public static function decodeFileList(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value, fn ($item) => is_string($item) && trim($item) !== ''));
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, fn ($item) => is_string($item) && trim($item) !== ''));
    }

    /**
     * Schedule old media files to be deleted only after the surrounding DB
     * transaction commits (and only if no other record still references them).
     *
     * @param  array<int, array{path: ?string, folder: string, disk?: ?string}>  $targets
     */
    public static function scheduleDelete(array $targets): void
    {
        $uniqueTargets = [];

        foreach ($targets as $target) {
            $folder = (string) ($target['folder'] ?? '');
            $normalized = self::normalizeAndValidatePath($target['path'] ?? null, $folder);
            if ($normalized === null) {
                continue;
            }

            $disk = isset($target['disk']) && is_string($target['disk']) && $target['disk'] !== ''
                ? $target['disk']
                : null;

            $dedupeKey = $normalized . '|' . ($disk ?? '');
            $uniqueTargets[$dedupeKey] = [
                'path' => $normalized,
                'disk' => $disk,
            ];
        }

        if ($uniqueTargets === []) {
            return;
        }

        $payload = array_values($uniqueTargets);

        DB::afterCommit(function () use ($payload) {
            // For web requests, remove files after the response is sent so Delete
            // and file-replace stays fast and never blocks the UI.
            if (!app()->runningInConsole()) {
                dispatch(function () use ($payload) {
                    self::deleteIfUnreferenced($payload);
                })->afterResponse();

                return;
            }

            self::deleteIfUnreferenced($payload);
        });
    }

    /**
     * @param  array<int, array{path: string, disk: ?string}>  $targets
     */
    public static function deleteIfUnreferenced(array $targets): void
    {
        foreach ($targets as $target) {
            $normalizedPath = $target['path'];

            if (self::isPathStillReferenced($normalizedPath)) {
                continue;
            }

            self::deleteFromDisk($normalizedPath, $target['disk']);
        }
    }

    public static function isPathStillReferenced(string $normalizedPath): bool
    {
        if (!str_contains($normalizedPath, '/')) {
            return false;
        }

        $folder = Str::before($normalizedPath, '/');
        $relative = Str::after($normalizedPath, '/');
        $candidates = array_values(array_unique([$normalizedPath, $relative]));

        return match ($folder) {
            'users' => User::query()->whereIn('photo', $candidates)->exists(),
            'banners' => User::query()->whereIn('banner', $candidates)->exists(),
            'documents' => ProjectDocument::query()->whereIn('file_path', $candidates)->exists(),
            'audio' => AudioTrack::query()->where(function ($q) use ($candidates) {
                $q->whereIn('path', $candidates)
                    ->orWhere(function ($q2) use ($candidates) {
                        $q2->where(fn ($q3) => $q3->whereNull('path')->orWhere('path', ''))
                            ->whereIn('filename', $candidates);
                    });
            })->exists(),
            'minutes-of-meeting' => self::isMomAttachmentReferenced($normalizedPath),
            default => false,
        };
    }

    private static function isMomAttachmentReferenced(string $normalizedPath): bool
    {
        $basename = basename($normalizedPath);

        $rows = MinutesOfMeeting::query()
            ->whereNotNull('attachments')
            ->where('attachments', '!=', '')
            ->where('attachments', 'like', '%' . $basename . '%')
            ->select(['id', 'attachments'])
            ->cursor();

        foreach ($rows as $row) {
            foreach (self::decodeFileList($row->attachments) as $attachment) {
                if (self::normalizeAndValidatePath($attachment, 'minutes-of-meeting') === $normalizedPath) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function deleteFromDisk(string $normalizedPath, ?string $recordedDisk = null): void
    {
        $disksToCheck = array_values(array_unique(array_filter([
            $recordedDisk,
            MediaStorage::diskName(),
            'public',
        ])));

        foreach ($disksToCheck as $diskName) {
            try {
                $disk = Storage::disk($diskName);
            } catch (\Throwable $e) {
                Log::warning('Storage cleanup could not resolve disk', [
                    'disk' => $diskName,
                    'path' => $normalizedPath,
                    'error' => self::sanitizeErrorMessage($e),
                ]);
                continue;
            }

            try {
                if (!$disk->exists($normalizedPath)) {
                    continue;
                }

                $deleted = $disk->delete($normalizedPath);
                if ($deleted === false) {
                    Log::warning('Storage cleanup failed to delete file', [
                        'disk' => $diskName,
                        'path' => $normalizedPath,
                    ]);
                    continue;
                }

                return;
            } catch (\Throwable $e) {
                Log::warning('Storage cleanup failed during file deletion', [
                    'disk' => $diskName,
                    'path' => $normalizedPath,
                    'error' => self::sanitizeErrorMessage($e),
                ]);
            }
        }
    }

    public static function sanitizeErrorMessage(\Throwable $e): string
    {
        $message = MediaStorage::failureReason($e);

        $secrets = array_filter([
            config('filesystems.disks.supabase.key'),
            config('filesystems.disks.supabase.secret'),
            config('filesystems.disks.s3.key'),
            config('filesystems.disks.s3.secret'),
            config('supabase.key'),
            config('supabase.service_role_key'),
        ], fn ($val) => is_string($val) && strlen($val) >= 4);

        foreach ($secrets as $secret) {
            $message = str_replace($secret, '[REDACTED]', $message);
        }

        $message = preg_replace('#(https?://)[^/@\s]+:[^/@\s]+@#i', '$1[REDACTED]@', $message) ?? $message;
        $message = preg_replace('/(Bearer\s+)[A-Za-z0-9._-]+/i', '$1[REDACTED]', $message) ?? $message;
        $message = preg_replace('/(Credential=)[^\s,]+/i', '$1[REDACTED]', $message) ?? $message;
        $message = preg_replace('/([?&](?:X-Amz-[^=]+|token|key|secret|sig|signature)=)[^&\s]+/i', '$1[REDACTED]', $message) ?? $message;

        return $message;
    }
}
