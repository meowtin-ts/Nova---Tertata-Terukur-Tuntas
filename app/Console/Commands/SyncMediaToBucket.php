<?php

namespace App\Console\Commands;

use App\Support\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SyncMediaToBucket extends Command
{
    protected $signature = 'media:sync
                            {--dry-run : Tampilkan file yang akan diunggah tanpa mengunggah}
                            {--folder=* : Batasi ke folder tertentu, misal --folder=audio --folder=users}';

    protected $description = 'Unggah semua media lokal di storage/app/public (lagu, foto, banner, GIF, PDF) ke bucket Supabase Storage agar tersedia saat hosting.';

    public function handle(): int
    {
        $diskName = MediaStorage::diskName();

        if ($diskName === 'public') {
            $this->error('Media disk aktif masih "public". Set SUPABASE_URL (dan kredensial S3 Supabase) terlebih dahulu.');
            return self::FAILURE;
        }

        if (!MediaStorage::isCloud()) {
            $this->error("Disk \"{$diskName}\" bukan driver S3.");
            return self::FAILURE;
        }

        $diskConfig = (array) config("filesystems.disks.{$diskName}", []);
        $dryRun = (bool) $this->option('dry-run');

        if (!$dryRun && (empty($diskConfig['key']) || empty($diskConfig['secret']))) {
            $this->error("Kredensial disk \"{$diskName}\" belum lengkap: isi SUPABASE_S3_ACCESS_KEY_ID dan SUPABASE_S3_SECRET_ACCESS_KEY.");
            return self::FAILURE;
        }

        $local = Storage::disk('public');

        // Aktifkan mode lempar-exception hanya untuk perintah ini supaya kegagalan
        // S3 (mis. 415 InvalidMimeType) bisa dilaporkan apa adanya, bukan "gagal" tanpa pesan.
        if (!$dryRun) {
            config(["filesystems.disks.{$diskName}.throw" => true]);
            Storage::forgetDisk($diskName);
        }

        $cloud = Storage::disk($diskName);
        $folders = array_filter((array) $this->option('folder'));

        $files = $local->allFiles();

        if ($folders !== []) {
            $files = array_values(array_filter($files, function (string $path) use ($folders) {
                foreach ($folders as $folder) {
                    if (str_starts_with($path, trim($folder, '/') . '/')) {
                        return true;
                    }
                }
                return false;
            }));
        }

        if ($files === []) {
            $this->info('Tidak ada file lokal untuk diunggah.');
            return self::SUCCESS;
        }

        $this->info(sprintf('%s %d file ke disk "%s"...', $dryRun ? 'Simulasi unggah' : 'Mengunggah', count($files), $diskName));

        $uploaded = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($files as $path) {
            if ($dryRun) {
                $this->line("  [dry-run] {$path}");
                continue;
            }

            $size = $local->size($path);

            try {
                if ($cloud->exists($path)) {
                    $skipped++;
                    continue;
                }

                $stream = $local->readStream($path);
                $stored = $cloud->put($path, $stream, [
                    'visibility' => 'public',
                    'ContentType' => $local->mimeType($path) ?: 'application/octet-stream',
                ]);

                if (is_resource($stream)) {
                    fclose($stream);
                }

                if ($stored === false) {
                    $failed++;
                    $this->warn("  gagal: {$path} — penyimpanan menolak berkas tanpa pesan kesalahan");
                    continue;
                }

                $uploaded++;
                $this->line("  ok: {$path} (" . number_format($size / 1024, 1) . ' KB)');
            } catch (\Throwable $e) {
                $failed++;
                $this->warn("  gagal: {$path} — " . MediaStorage::failureReason($e));
            }
        }

        if (!$dryRun) {
            $this->info("Selesai. Diunggah: {$uploaded}, dilewati (sudah ada): {$skipped}, gagal: {$failed}.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

}
