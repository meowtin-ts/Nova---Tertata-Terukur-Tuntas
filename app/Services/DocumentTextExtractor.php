<?php

namespace App\Services;

use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Safely extracts plain text from small documents (PDF, DOCX, TXT, CSV, MD, JSON)
 * so Nova AI can summarize or answer questions about them.
 */
class DocumentTextExtractor
{
    public const MAX_FILE_BYTES = 10 * 1024 * 1024; // 10 MB
    public const MAX_TEXT_CHARS = 12000;

    private const ALLOWED_EXTENSIONS = ['pdf', 'docx', 'txt', 'csv', 'md', 'json'];

    /**
     * @return array{ok: bool, name: string, text: string, chars: int, error: string|null}
     */
    public function extractUploadedFile(UploadedFile $file): array
    {
        $name = $file->getClientOriginalName() ?: 'dokumen';

        try {
            if (!$file->isValid()) {
                return $this->fail($name, 'Berkas tidak valid atau gagal diunggah.');
            }

            if ((int) $file->getSize() > self::MAX_FILE_BYTES) {
                return $this->fail($name, 'Ukuran berkas melebihi batas 10 MB.');
            }

            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                return $this->fail($name, 'Tipe berkas .' . ($ext !== '' ? $ext : '?') . ' belum didukung.');
            }

            $realPath = $file->getRealPath();
            $binary = $realPath ? @file_get_contents($realPath) : false;
            if ($binary === false || $binary === '') {
                return $this->fail($name, 'Berkas kosong atau tidak dapat dibaca.');
            }

            return $this->buildResult($name, $this->extractText($binary, $ext));
        } catch (\Throwable $e) {
            Log::warning('Chatbot document upload extraction failed', [
                'name' => $name,
                'error' => $e->getMessage(),
            ]);

            return $this->fail($name, 'Terjadi kesalahan saat membaca berkas.');
        }
    }

    /**
     * Extract text from a document already stored on the Nova media disk.
     *
     * @return array{ok: bool, name: string, text: string, chars: int, error: string|null}
     */
    public function extractFromDisk(?string $path, string $defaultFolder = '', ?string $displayName = null): array
    {
        $name = $displayName ?: basename((string) $path);
        if (trim((string) $path) === '') {
            return $this->fail($name, 'Lokasi berkas tidak tercatat.');
        }

        try {
            $found = MediaStorage::resolveExistingPath((string) $path, $defaultFolder);
            if (!$found) {
                return $this->fail($name, 'Berkas tidak ditemukan di storage.');
            }

            $disk = Storage::disk($found['disk']);
            $size = (int) $disk->size($found['path']);
            if ($size > self::MAX_FILE_BYTES) {
                return $this->fail($name, 'Ukuran berkas melebihi batas 10 MB.');
            }

            $ext = strtolower(pathinfo($found['path'], PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                return $this->fail($name, 'Tipe berkas .' . ($ext !== '' ? $ext : '?') . ' belum didukung.');
            }

            $binary = $disk->get($found['path']);
            if (!is_string($binary) || $binary === '') {
                return $this->fail($name, 'Berkas kosong atau tidak dapat dibaca.');
            }

            return $this->buildResult($name, $this->extractText($binary, $ext));
        } catch (\Throwable $e) {
            Log::warning('Chatbot stored document extraction failed', [
                'name' => $name,
                'error' => $e->getMessage(),
            ]);

            return $this->fail($name, 'Terjadi kesalahan saat membaca berkas dari storage.');
        }
    }

    private function extractText(string $binary, string $ext): string
    {
        $text = match ($ext) {
            'pdf' => $this->extractPdfText($binary),
            'docx' => $this->extractDocxText($binary),
            default => $binary,
        };

        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t\x0B\f]+/u', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        $text = trim($text);

        if (mb_strlen($text) > self::MAX_TEXT_CHARS) {
            $text = mb_substr($text, 0, self::MAX_TEXT_CHARS) . "\n...[teks dipotong]";
        }

        return $text;
    }

    private function extractPdfText(string $binary): string
    {
        $chunks = [];

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binary, $matches)) {
            foreach (array_slice($matches[1], 0, 120) as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate($stream);
                }
                if ($decoded === false) {
                    $decoded = @gzinflate(substr($stream, 2));
                }
                if ($decoded === false) {
                    $decoded = $stream;
                }

                if (!str_contains($decoded, 'Tj') && !str_contains($decoded, 'TJ')) {
                    continue;
                }

                $text = $this->extractPdfOperators($decoded);
                if ($text !== '') {
                    $chunks[] = $text;
                }

                if (strlen(implode("\n", $chunks)) > self::MAX_TEXT_CHARS * 2) {
                    break;
                }
            }
        }

        return implode("\n", $chunks);
    }

    private function extractPdfOperators(string $content): string
    {
        $out = '';

        $pattern = '/\[((?:[^\[\]]|\((?:\\.|[^\\()])*\))*)\]\s*TJ|\(((?:\\.|[^\\()])*)\)\s*(?:Tj|\'|\")/s';
        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                if (!empty($match[1])) {
                    if (preg_match_all('/\(((?:\\.|[^\\()])*)\)/s', $match[1], $inner)) {
                        foreach ($inner[1] as $piece) {
                            $out .= $this->unescapePdfString($piece);
                        }
                    }
                    $out .= ' ';
                } elseif (isset($match[2])) {
                    $out .= $this->unescapePdfString($match[2]);
                }
            }
        }

        if (preg_match_all('/<([0-9A-Fa-f\s]{4,})>\s*Tj/', $content, $hexMatches)) {
            foreach ($hexMatches[1] as $hex) {
                $cleanHex = preg_replace('/\s+/', '', $hex) ?? $hex;
                if (strlen($cleanHex) % 2 !== 0) {
                    $cleanHex .= '0';
                }
                $bin = @hex2bin($cleanHex);
                if ($bin === false) {
                    continue;
                }
                if (str_starts_with($bin, "\xFE\xFF")) {
                    $bin = mb_convert_encoding(substr($bin, 2), 'UTF-8', 'UTF-16BE');
                }
                $out .= ' ' . $bin;
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $out) ?? $out);
    }

    private function unescapePdfString(string $value): string
    {
        $value = str_replace(["\\\n", "\\\r\n"], '', $value);

        return preg_replace_callback('/\\\\([nrtbf()\\\\]|[0-7]{1,3})/', function ($m) {
            $token = $m[1];
            return match ($token) {
                'n' => "\n",
                'r' => "\r",
                't' => "\t",
                'b' => "\b",
                'f' => "\f",
                '(', ')' => $token,
                '\\' => '\\',
                default => chr(octdec($token)),
            };
        }, $value) ?? $value;
    }

    private function extractDocxText(string $binary): string
    {
        if (!class_exists(\ZipArchive::class)) {
            return '';
        }

        $tmp = tempnam(sys_get_temp_dir(), 'nova_docx_');
        if ($tmp === false) {
            return '';
        }

        try {
            file_put_contents($tmp, $binary);

            $zip = new \ZipArchive();
            if ($zip->open($tmp) !== true) {
                return '';
            }

            $document = $zip->getFromName('word/document.xml');
            $zip->close();

            if (!is_string($document) || $document === '') {
                return '';
            }

            if (strlen($document) > 8 * 1024 * 1024) {
                $document = substr($document, 0, 8 * 1024 * 1024);
            }

            $document = preg_replace('/<w:tab[^>]*\/>/', "\t", $document) ?? $document;
            $document = preg_replace('/<w:br[^>]*\/>/', "\n", $document) ?? $document;
            $document = preg_replace('/<\/w:p>/', "\n", $document) ?? $document;

            return html_entity_decode(strip_tags($document), ENT_QUOTES | ENT_XML1, 'UTF-8');
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * @return array{ok: bool, name: string, text: string, chars: int, error: string|null}
     */
    private function buildResult(string $name, string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return $this->fail($name, 'Tidak ada teks yang bisa diekstrak (dokumen mungkin berupa gambar/scan).');
        }

        return [
            'ok' => true,
            'name' => $name,
            'text' => $text,
            'chars' => mb_strlen($text),
            'error' => null,
        ];
    }

    /**
     * @return array{ok: bool, name: string, text: string, chars: int, error: string|null}
     */
    private function fail(string $name, string $error): array
    {
        return [
            'ok' => false,
            'name' => $name,
            'text' => '',
            'chars' => 0,
            'error' => $error,
        ];
    }
}
