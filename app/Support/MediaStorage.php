<?php

namespace App\Support;

use App\Services\StorageCleanupService;
use Aws\Exception\AwsException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaStorage
{
    /*
     * Tipe berkas yang dipakai form upload. Daftar ini harus selalu menjadi bagian
     * dari allowed_mime_types bucket Supabase (tabel storage.buckets); kalau bucket
     * dikunci lebih sempit, unggahan akan ditolak dengan InvalidMimeType.
     *
     * Bucket nova-media saat ini mengizinkan:
     * image/jpeg, image/png, image/gif, image/webp, application/pdf,
     * application/msword, application/vnd.openxmlformats-officedocument.wordprocessingml.document,
     * application/vnd.ms-excel, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,
     * audio/mpeg, audio/wav, audio/x-wav, audio/ogg, audio/mp4, video/mp4,
     * application/zip, application/octet-stream
     */
    public const IMAGE_EXTENSIONS = 'jpg,jpeg,png,webp,gif';
    public const DOCUMENT_EXTENSIONS = 'pdf,doc,docx,xls,xlsx';
    public const MEETING_ATTACHMENT_EXTENSIONS = 'pdf,doc,docx,jpg,jpeg,png,xlsx';
    public const AUDIO_EXTENSIONS = 'mp3,wav,ogg,m4a';
    public const MAX_AUDIO_KB = 10240;
    public const MAX_AUDIO_BYTES = 10 * 1024 * 1024;

    /** MIME type audio per ekstensi untuk streaming. */
    public const AUDIO_MIME_TYPES = [
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'm4a' => 'audio/mp4',
    ];

    /** MIME audio berdasarkan ekstensi nama file, atau null bila ekstensi tidak diizinkan. */
    public static function audioMimeTypeForFilename(string $filename): ?string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return self::AUDIO_MIME_TYPES[$extension] ?? null;
    }

    /** Apakah ekstensi nama file termasuk format audio yang diizinkan. */
    public static function isAllowedAudioFilename(string $filename): bool
    {
        return self::audioMimeTypeForFilename($filename) !== null;
    }

    /** Alasan teknis dari kegagalan unggah terakhir (mis. "HTTP 415 — InvalidMimeType — …"). */
    private static ?string $lastError = null;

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

    private static function isTestingFakeDisk(string $diskName): bool
    {
        if (!app()->runningUnitTests()) {
            return false;
        }

        try {
            $disk = Storage::disk($diskName);
            $root = str_replace('\\', '/', (string) ($disk->getConfig()['root'] ?? ''));

            return str_contains($root, 'framework/testing');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function storeUploaded(UploadedFile $file, string $folder, ?string $filename = null): string|false
    {
        $diskName = self::diskName();
        $folder = trim($folder, '/');

        self::$lastError = null;

        $isFake = self::isTestingFakeDisk($diskName);
        $throwKey = "filesystems.disks.{$diskName}.throw";
        $previousThrow = config($throwKey);

        // Disk dibangun ulang dengan mode lempar-exception selama unggah ini saja, supaya
        // alasan asli kegagalan (mis. 415 InvalidMimeType dari bucket Supabase) tertangkap
        // dan bisa ditampilkan di form. Jangan forgetDisk jika sedang memakai Storage::fake().
        if (!$isFake) {
            config([$throwKey => true]);
            Storage::forgetDisk($diskName);
        }

        try {
            $disk = Storage::disk($diskName);

            if (!self::isCloud($diskName)) {
                $disk->makeDirectory($folder);

                return $filename
                    ? $file->storeAs($folder, $filename, $diskName)
                    : $file->store($folder, $diskName);
            }

            // Bucket publik: simpan dengan visibility public agar bisa diakses langsung via URL Supabase.
            // Tipe audio dinormalkan karena bucket Supabase hanya mengizinkan daftar MIME tertentu
            // (mis. M4A dari browser terdeteksi audio/x-m4a, padahal yang diizinkan audio/mp4).
            $options = ['disk' => $diskName];
            $extension = strtolower(pathinfo($filename ?: $file->getClientOriginalName(), PATHINFO_EXTENSION));
            if (isset(self::AUDIO_MIME_TYPES[$extension])) {
                $options['ContentType'] = self::AUDIO_MIME_TYPES[$extension];
            }

            return $filename
                ? $file->storePubliclyAs($folder, $filename, $options)
                : $file->storePublicly($folder, $options);
        } catch (\Throwable $e) {
            // Jangan sampai kegagalan storage jadi 500 di form CRUD; controller akan
            // menampilkan pesan validasi yang ramah pengguna beserta alasan dari storage.
            self::$lastError = self::failureReason($e);

            Log::warning('Media upload failed', [
                'disk'   => $diskName,
                'folder' => $folder,
                'error'  => self::$lastError,
            ]);

            return false;
        } finally {
            if (!$isFake) {
                config([$throwKey => $previousThrow]);
                Storage::forgetDisk($diskName);
            }
        }
    }

    /** Alasan teknis kegagalan unggah terakhir, atau null bila unggah berhasil. */
    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    /** Pesan siap tampil untuk form CRUD, lengkap dengan alasan asli dari storage. */
    public static function uploadFailureMessage(string $context = 'Berkas gagal diunggah ke storage'): string
    {
        $reason = self::$lastError;

        return $reason === null
            ? $context . '.'
            : $context . ': ' . rtrim($reason, '.') . '.';
    }

    /**
     * Ambil alasan kegagalan yang paling informatif dari rantai exception.
     * S3 menyisipkan kode error (mis. InvalidMimeType) dan detailnya di AwsException,
     * sedangkan kegagalan jaringan hanya menyisakan pesan cURL di exception terdalam.
     */
    public static function failureReason(\Throwable $e): string
    {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof AwsException && $current->getAwsErrorCode()) {
                $parts = array_filter([
                    $current->getStatusCode() ? 'HTTP ' . $current->getStatusCode() : null,
                    $current->getAwsErrorCode(),
                    $current->getAwsErrorMessage(),
                ]);

                return implode(' — ', $parts);
            }
        }

        $deepest = $e;
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            $deepest = $current;
        }

        $message = trim((string) strtok((string) $deepest->getMessage(), "\n"));

        return $message !== '' ? $message : 'kesalahan tidak diketahui';
    }

    public static function deleteStored(?string $storedPath, string $defaultFolder = '', ?string $diskName = null): void
    {
        $normalizedPath = StorageCleanupService::normalizeAndValidatePath($storedPath, $defaultFolder);
        if ($normalizedPath === null) {
            return;
        }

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

            try {
                if ($disk->exists($normalizedPath)) {
                    $disk->delete($normalizedPath);
                    return;
                }
            } catch (\Throwable $e) {
                Log::warning('Storage delete failed', [
                    'disk'  => $name,
                    'path'  => $normalizedPath,
                    'error' => StorageCleanupService::sanitizeErrorMessage($e),
                ]);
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
            try {
                $disk = Storage::disk($name);
            } catch (\Throwable $e) {
                // Disk lokal bisa read-only di runtime serverless; jangan sampai
                // kegagalan disk cadangan mengubah respons media menjadi 500.
                continue;
            }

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

    /**
     * Buat URL unggah langsung (presigned PUT) untuk disk cloud (mis. Supabase S3)
     * agar berkas tidak melewati batas body request serverless (Vercel 4.5 MB).
     *
     * @return array{url: string, headers: array<string, string>}|null
     */
    public static function temporaryUploadUrl(string $path, string $contentType, int $ttlMinutes = 10, ?string $diskName = null): ?array
    {
        $name = $diskName ?: self::diskName();

        if (! self::isCloud($name)) {
            return null;
        }

        try {
            $disk = Storage::disk($name);

            if (! method_exists($disk, 'temporaryUploadUrl')) {
                return null;
            }

            $temporary = $disk->temporaryUploadUrl(
                $path,
                now()->addMinutes($ttlMinutes),
                ['ContentType' => $contentType]
            );

            if (! is_array($temporary) || empty($temporary['url'])) {
                return null;
            }

            // Header Host dari signer tidak boleh dikirim browser; browser mengisinya otomatis.
            return [
                'url' => (string) $temporary['url'],
                'headers' => ['Content-Type' => $contentType],
            ];
        } catch (\Throwable $e) {
            Log::warning('Failed to create temporary upload URL', [
                'disk' => $name,
                'path' => $path,
                'error' => self::failureReason($e),
            ]);

            return null;
        }
    }

    /**
     * Sajikan file audio untuk streaming. Disk lokal memakai BinaryFileResponse
     * yang sudah mendukung HTTP Range (206) sehingga pemutar bisa seek.
     * Disk cloud diarahkan ke temporary URL (S3/Supabase mendukung Range native).
     */
    public static function serveAudioStream(string $storedPath, string $defaultFolder = '', ?string $diskName = null): ?Response
    {
        $found = self::resolveExistingPath($storedPath, $defaultFolder, $diskName);
        if (! $found) {
            return null;
        }

        $disk = Storage::disk($found['disk']);
        $extension = strtolower(pathinfo($found['path'], PATHINFO_EXTENSION));
        $mime = self::AUDIO_MIME_TYPES[$extension] ?? 'application/octet-stream';

        if ($found['disk'] === 'public') {
            return response()->file($disk->path($found['path']), [
                'Content-Type' => $mime,
                'Accept-Ranges' => 'bytes',
                'Cache-Control' => 'private, no-cache, must-revalidate',
            ]);
        }

        try {
            $url = $disk->temporaryUrl($found['path'], now()->addMinutes(5));

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return null;
        }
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
            } else {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
            }
            return $response;
        }

        if ($downloadName !== null) {
            return $disk->download($found['path'], $downloadName);
        }

        return $disk->response($found['path'], null, $maxAge > 0 ? [
            'Cache-Control' => 'public, max-age=' . $maxAge,
        ] : [
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
