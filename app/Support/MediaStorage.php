<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaStorage
{
    /**
     * Resolve active media disk ("public" for local Laragon/dev, "s3" for Supabase S3/cloud).
     */
    public static function diskName(): string
    {
        $configured = (string) config('filesystems.media_disk', 'public');
        if ($configured === 'local') {
            return 'public';
        }
        return $configured !== '' ? $configured : 'public';
    }

    public static function disk(?string $overrideDisk = null)
    {
        return Storage::disk($overrideDisk ?: self::diskName());
    }

    public static function isCloud(?string $overrideDisk = null): bool
    {
        $diskName = $overrideDisk ?: self::diskName();
        return config("filesystems.disks.{$diskName}.driver") === 's3';
    }

    public static function storeUploaded(UploadedFile $file, string $folder, ?string $filename = null): string|false
    {
        $disk = self::disk();
        $folder = trim($folder, '/');

        if (!self::isCloud()) {
            $disk->makeDirectory($folder);
        }

        if ($filename) {
            return $file->storeAs($folder, $filename, self::diskName());
        }

        return $file->store($folder, self::diskName());
    }

    public static function deleteStored(?string $storedPath, string $defaultFolder = '', ?string $diskName = null): void
    {
        if (!$storedPath) {
            return;
        }

        $disk = self::disk($diskName);
        $candidates = array_values(array_unique(array_filter([
            ltrim($storedPath, '/'),
            $defaultFolder !== '' ? trim($defaultFolder, '/') . '/' . basename($storedPath) : null,
        ])));

        foreach ($candidates as $path) {
            try {
                if ($disk->exists($path)) {
                    $disk->delete($path);
                    return;
                }
            } catch (\Throwable $e) {
                // Fall through to secondary disk check
            }
        }

        // Also check local public fallback in case file predated cloud migration
        if (self::diskName() !== 'public') {
            $localPublic = Storage::disk('public');
            foreach ($candidates as $path) {
                try {
                    if ($localPublic->exists($path)) {
                        $localPublic->delete($path);
                        return;
                    }
                } catch (\Throwable $e) {
                    // Ignore cleanup failure
                }
            }
        }
    }

    public static function resolveExistingPath(string $storedPath, string $defaultFolder = '', ?string $diskName = null): ?array
    {
        $candidates = array_values(array_unique(array_filter([
            ltrim($storedPath, '/'),
            $defaultFolder !== '' ? trim($defaultFolder, '/') . '/' . basename($storedPath) : null,
        ])));

        $primary = $diskName ?: self::diskName();
        $disksToCheck = $primary === 'public' ? ['public'] : [$primary, 'public'];

        foreach ($disksToCheck as $name) {
            $disk = Storage::disk($name);
            foreach ($candidates as $path) {
                try {
                    if ($disk->exists($path)) {
                        return ['disk' => $name, 'path' => $path];
                    }
                } catch (\Throwable $e) {
                    // Try next candidate
                }
            }
        }

        return null;
    }

    public static function serveFile(string $storedPath, string $defaultFolder = '', ?string $downloadName = null, int $maxAge = 86400, ?string $diskName = null): ?Response
    {
        $found = self::resolveExistingPath($storedPath, $defaultFolder, $diskName);
        if (!$found) {
            return null;
        }

        $disk = Storage::disk($found['disk']);

        if ($found['disk'] === 'public') {
            $fullPath = $disk->path($found['path']);
            if ($downloadName !== null) {
                return response()->download($fullPath, $downloadName);
            }
            $response = response()->file($fullPath);
            if ($maxAge > 0) {
                $response->setPublic();
                $response->setMaxAge($maxAge);
            }
            return $response;
        }

        if ($downloadName !== null) {
            return $disk->download($found['path'], $downloadName);
        }

        return $disk->response($found['path'], null, $maxAge > 0 ? [
            'Cache-Control' => 'public, max-age=' . $maxAge,
        ] : []);
    }
}
