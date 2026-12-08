<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaStorage
{
    /**
     * Resolve active media disk ("public" for local Laravel/dev, "supabase" for Supabase Storage).
     * Jika disk cloud dipilih tapi kredensialnya belum lengkap, pakai disk lokal supaya
     * upload tidak menggantung 30 detik lalu berakhir 500 (AWS SDK mencoba metadata service).
     */
    public static function diskName(): string
    {
        $configured = (string) config('filesystems.media_disk', 'public');
        if ($configured === 'local' || $configured === '') {
            return 'public';
        }

        return self::isConfigured($configured) ? $configured : 'public';
    }

    /** Disk dianggap siap dipakai hanya jika konfigurasi wajibnya terisi. */
    private static function isConfigured(string $diskName): bool
    {
        $disk = config("filesystems.disks.{$diskName}");
        if (!is_array($disk)) {
            return false;
        }

        if (($disk['driver'] ?? null) !== 's3') {
            return true;
        }

        return !empty($disk['key']) && !empty($disk['secret']) && !empty($disk['bucket']);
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

        try {
            if (!self::isCloud()) {
                $disk->makeDirectory($folder);

                return $filename
                    ? $file->storeAs($folder, $filename, self::diskName())
                    : $file->store($folder, self::diskName());
            }

            // Bucket publik: simpan dengan visibility public agar bisa diakses langsung via URL Supabase.
            return $filename
                ? $file->storePubliclyAs($folder, $filename, self::diskName())
                : $file->storePublicly($folder, self::diskName());
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan storage jadi 500 di form CRUD; controller akan
            // menampilkan pesan validasi yang ramah pengguna.
            \Log::warning('Media upload failed', [
                'disk'   => self::diskName(),
                'folder' => $folder,
                'error'  => $e->getMessage(),
            ]);

            return false;
        }
    }

    public static function deleteStored(?string $storedPath, string $defaultFolder = '', ?string $diskName = null): void
    {
        if (!$storedPath) {
            return;
        }

        $candidates = array_values(array_unique(array_filter([
            ltrim($storedPath, '/'),
            $defaultFolder !== '' ? trim($defaultFolder, '/') . '/' . basename($storedPath) : null,
        ])));

        // A row can still record its old disk (e.g. "public") after the file moved to the bucket,
        // so clean up on every relevant disk instead of only the recorded one.
        $disksToCheck = array_values(array_unique(array_filter([
            $diskName,
            self::diskName(),
            'public',
        ])));

        foreach ($disksToCheck as $name) {
            try {
                $disk = Storage::disk($name);
            } catch (\Throwable $e) {
                continue;
            }

            foreach ($candidates as $path) {
                try {
                    if ($disk->exists($path)) {
                        $disk->delete($path);
                        return;
                    }
                } catch (\Throwable $e) {
                    // Try next candidate / disk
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
