<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared CSV export/import helpers for data pages.
 *
 * Export writes UTF-8 with BOM so Excel opens the file correctly, and guards
 * against spreadsheet formula injection. Import accepts "," or ";" delimited
 * files with a header row; header names are normalized to snake_case keys.
 */
class Csv
{
    /**
     * Build a downloadable CSV response.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map([self::class, 'safeCell'], $headers));
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safeCell'], array_values((array) $row)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralize values that Excel/LibreOffice would treat as formulas.
     */
    public static function safeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Parse an uploaded CSV into associative rows keyed by normalized header.
     *
     * @return array<int, array<string, string>>
     */
    public static function read(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! $path) {
            return [];
        }

        $handle = fopen($path, 'r');
        if (! $handle) {
            return [];
        }

        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);
            return [];
        }

        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first) ?? $first;
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $rawHeaders = str_getcsv($first, $delimiter);
        $headers = array_map(function ($header) {
            $normalized = strtolower(trim((string) $header));
            $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? $normalized;

            return trim($normalized, '_');
        }, $rawHeaders);

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $row[$header] = trim((string) ($data[$index] ?? ''));
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Validate an uploaded import file.
     *
     * @return array<string, string>|null Error payload when invalid, null when OK.
     */
    public static function validateUpload(?UploadedFile $file): ?array
    {
        if (! $file) {
            return ['status' => false, 'message' => 'Pilih file CSV yang akan diimpor.'];
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'txt'], true)) {
            return ['status' => false, 'message' => 'Format file harus CSV (.csv).'];
        }

        if ($file->getSize() > 5 * 1024 * 1024) {
            return ['status' => false, 'message' => 'Ukuran file maksimal 5 MB.'];
        }

        return null;
    }
}
