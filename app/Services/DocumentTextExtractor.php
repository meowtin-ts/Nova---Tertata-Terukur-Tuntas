<?php

namespace App\Services;

use App\Support\MediaStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Safely extracts plain text from common documents (PDF, Office, OpenDocument,
 * text, markup, and source-code files) so Nova AI can summarize or answer
 * questions about them.
 */
class DocumentTextExtractor
{
    public const MAX_FILE_BYTES = 20 * 1024 * 1024; // 20 MB
    public const MAX_TEXT_CHARS = 20000;

    public const ALLOWED_EXTENSIONS = [
        // Dokumen
        'pdf', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'rtf',
        // Teks & data
        'txt', 'text', 'csv', 'tsv', 'md', 'markdown', 'json', 'xml',
        'yaml', 'yml', 'html', 'htm', 'log', 'ini', 'conf', 'sql',
        // Kode sumber
        'php', 'js', 'jsx', 'ts', 'tsx', 'vue', 'py', 'java', 'c', 'h',
        'cpp', 'cs', 'go', 'rs', 'rb', 'sh', 'bat', 'ps1', 'css', 'scss',
    ];

    public static function mimesRule(): string
    {
        return implode(',', self::ALLOWED_EXTENSIONS);
    }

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
                return $this->fail($name, 'Ukuran berkas melebihi batas 20 MB.');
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
                return $this->fail($name, 'Ukuran berkas melebihi batas 20 MB.');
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
            'xlsx' => $this->extractXlsxText($binary),
            'pptx' => $this->extractPptxText($binary),
            'odt', 'ods', 'odp' => $this->extractOpenDocumentText($binary),
            'rtf' => $this->extractRtfText($binary),
            'html', 'htm', 'xml' => $this->extractMarkupText($binary),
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

        $pattern = '/\[((?:[^\[\]]|\((?:\\\\.|[^\\\\()])*\))*)\]\s*TJ|\(((?:\\\\.|[^\\\\()])*)\)\s*(?:Tj|\'|\")/s';
        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                if (!empty($match[1])) {
                    if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $match[1], $inner)) {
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
        $document = $this->withZip($binary, fn (\ZipArchive $zip) => $zip->getFromName('word/document.xml'));
        if (!is_string($document) || $document === '') {
            return '';
        }

        return $this->xmlRunsText($document, 'w:t', true, ['w:p' => "\n", 'w:tab' => "\t"]);
    }

    private function extractXlsxText(string $binary): string
    {
        return (string) $this->withZip($binary, function (\ZipArchive $zip) {
            $shared = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($sharedXml) && $sharedXml !== '') {
                if (preg_match_all('/<si\b[^>]*>(.*?)<\/si>/s', $sharedXml, $matches)) {
                    foreach ($matches[1] as $item) {
                        $shared[] = trim($this->xmlRunsText($item, 't', false));
                    }
                }
            }

            $sheetNames = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if (is_string($entry) && preg_match('#^xl/worksheets/sheet\d+\.xml$#', $entry) === 1) {
                    $sheetNames[] = $entry;
                }
            }
            sort($sheetNames, SORT_NATURAL);

            $chunks = [];
            foreach (array_slice($sheetNames, 0, 10) as $sheetName) {
                $xml = $zip->getFromName($sheetName);
                if (!is_string($xml) || $xml === '') {
                    continue;
                }

                $sheetLines = [];
                if (preg_match_all('/<row\b[^>]*>(.*?)<\/row>/s', $xml, $rows)) {
                    foreach ($rows[1] as $rowXml) {
                        $cells = [];
                        if (preg_match_all('/<c\b([^>]*)>(.*?)<\/c>/s', $rowXml, $cellMatches, PREG_SET_ORDER)) {
                            foreach ($cellMatches as $cell) {
                                $attrs = $cell[1];
                                $inner = $cell[2];
                                if (preg_match('/\bt="s"/', $attrs) === 1) {
                                    $idx = (int) trim(strip_tags($inner));
                                    $cells[] = $shared[$idx] ?? '';
                                } elseif (preg_match('/\bt="inlineStr"/', $attrs) === 1) {
                                    $cells[] = trim($this->xmlRunsText($inner, 't', false));
                                } else {
                                    $cells[] = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                                }
                            }
                        }

                        $line = trim(implode(' | ', array_filter(
                            array_map(fn ($c) => trim(preg_replace('/\s+/u', ' ', (string) $c) ?? (string) $c), $cells),
                            fn ($c) => $c !== ''
                        )));
                        if ($line !== '') {
                            $sheetLines[] = $line;
                        }
                    }
                }

                if ($sheetLines !== []) {
                    $chunks[] = implode("\n", $sheetLines);
                }
            }

            return implode("\n\n", $chunks);
        });
    }

    private function extractPptxText(string $binary): string
    {
        return (string) $this->withZip($binary, function (\ZipArchive $zip) {
            $slides = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if (is_string($entry) && preg_match('#^ppt/slides/slide\d+\.xml$#', $entry) === 1) {
                    $slides[] = $entry;
                }
            }
            sort($slides, SORT_NATURAL);

            $chunks = [];
            foreach (array_slice($slides, 0, 60) as $slide) {
                $xml = $zip->getFromName($slide);
                if (!is_string($xml) || $xml === '') {
                    continue;
                }
                $text = trim($this->xmlRunsText($xml, 'a:t', false));
                if ($text !== '') {
                    $chunks[] = $text;
                }
            }

            return implode("\n\n", $chunks);
        });
    }

    private function extractOpenDocumentText(string $binary): string
    {
        $content = $this->withZip($binary, fn (\ZipArchive $zip) => $zip->getFromName('content.xml'));
        if (!is_string($content) || $content === '') {
            return '';
        }

        $content = preg_replace('/<text:(?:p|h)\b[^>]*>/i', "\n", $content) ?? $content;
        $content = preg_replace('/<\/text:(?:p|h)>/i', "\n", $content) ?? $content;
        $content = preg_replace('/<\/table:table-cell>/i', "\t", $content) ?? $content;
        $content = preg_replace('/<\/table:table-row>/i', "\n", $content) ?? $content;
        $content = preg_replace('/<\/text:line-break>/i', "\n", $content) ?? $content;

        return html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function extractMarkupText(string $binary): string
    {
        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $binary) ?? $binary;
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/(p|div|li|tr|h[1-6]|section|article|blockquote)>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\/t[dh]>/i', "\t", $text) ?? $text;

        return html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function extractRtfText(string $binary): string
    {
        $text = preg_replace('/\{\\\\\*[^{}]*\}/s', '', $binary) ?? $binary;
        $text = preg_replace_callback("/\\\\'([0-9A-Fa-f]{2})/", fn ($m) => chr(hexdec($m[1])), $text) ?? $text;
        $text = str_replace(['\\par', '\\line'], "\n", $text);
        $text = preg_replace('/\\\\([a-zA-Z]+)(-?\d+)? ?/', '', $text) ?? $text;
        $text = str_replace(['{', '}'], '', $text);

        return $text;
    }

    private function xmlRunsText(string $xml, string $tag, bool $preserveParagraphs = false, array $replaceTags = []): string
    {
        $text = $xml;
        foreach ($replaceTags as $tagName => $replacement) {
            $text = preg_replace('/<' . preg_quote($tagName, '/') . '\b[^>]*\/>/', $replacement, $text) ?? $text;
            if ($preserveParagraphs && $replacement === "\n") {
                $text = preg_replace('/<\/' . preg_quote($tagName, '/') . '>/', "\n", $text) ?? $text;
            }
        }

        if (!preg_match_all('/<' . preg_quote($tag, '/') . '\b[^>]*>(.*?)<\/' . preg_quote($tag, '/') . '>/s', $text, $matches)) {
            return '';
        }

        $values = array_map(fn ($value) => html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_XML1, 'UTF-8'), $matches[1]);
        if ($preserveParagraphs) {
            // Paragraph tags were already converted to newlines; keep run spacing readable.
            return trim(preg_replace('/[ \t]+/u', ' ', implode('', $values)) ?? implode('', $values));
        }

        return implode(' ', array_filter($values, fn ($v) => trim($v) !== ''));
    }

    private function withZip(string $binary, callable $callback): mixed
    {
        if (!class_exists(\ZipArchive::class)) {
            return null;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'nova_doc_');
        if ($tmp === false) {
            return null;
        }

        try {
            file_put_contents($tmp, $binary);
            $zip = new \ZipArchive();
            if ($zip->open($tmp) !== true) {
                return null;
            }

            try {
                return $callback($zip);
            } finally {
                $zip->close();
            }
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
            return $this->fail($name, 'Tidak ada teks yang bisa diekstrak (dokumen mungkin berupa gambar/scan atau kosong).');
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
