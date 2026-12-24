<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Minimal XLSX export helper.
 *
 * Writes data as real Excel tables: styled header, borders, column widths,
 * wrapped text, frozen header row, auto filter and banded rows. Supports
 * multiple sheets (one table per sheet). No external dependency is needed
 * (uses the PHP zip extension).
 */
class Xlsx
{
    /**
     * Build a single-sheet downloadable XLSX response.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows, string $sheetName = 'Data', string $tableName = 'NovaData'): StreamedResponse
    {
        return self::downloadSheets($filename, [[
            'name' => $sheetName,
            'table' => $tableName,
            'headers' => $headers,
            'rows' => $rows,
        ]]);
    }

    /**
     * Build a multi-sheet downloadable XLSX response.
     *
     * @param  array<int, array{name?: string, table?: string, headers: array<int, string>, rows: iterable<int, array<int, mixed>>}>  $sheets
     */
    public static function downloadSheets(string $filename, array $sheets): StreamedResponse
    {
        $content = self::buildSheets($sheets);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public static function build(array $headers, array $rows): string
    {
        return self::buildSheets([[
            'name' => 'Data',
            'table' => 'NovaData',
            'headers' => $headers,
            'rows' => $rows,
        ]]);
    }

    /**
     * @param  array<int, array{name?: string, table?: string, headers: array<int, string>, rows: iterable<int, array<int, mixed>>}>  $sheets
     */
    public static function buildSheets(array $sheets): string
    {
        $normalized = [];
        $usedSheetNames = [];
        $usedTableNames = [];

        foreach (array_values($sheets) as $sheetIndex => $sheet) {
            $headers = array_values($sheet['headers'] ?? []);
            $rows = [];
            foreach (($sheet['rows'] ?? []) as $row) {
                $rows[] = array_values((array) $row);
            }

            $name = self::uniqueName(
                trim((string) ($sheet['name'] ?? ('Sheet ' . ($sheetIndex + 1)))),
                'Sheet ' . ($sheetIndex + 1),
                $usedSheetNames,
                31
            );
            $tableName = self::uniqueTableName(
                (string) ($sheet['table'] ?? ('NovaTable' . ($sheetIndex + 1))),
                'NovaTable' . ($sheetIndex + 1),
                $usedTableNames
            );

            $normalized[] = [
                'name' => $name,
                'table' => $tableName,
                'headers' => $headers,
                'rows' => $rows,
            ];
        }

        if ($normalized === []) {
            $normalized[] = [
                'name' => 'Data',
                'table' => 'NovaData',
                'headers' => [],
                'rows' => [],
            ];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'nova-xlsx-');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat file Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes(count($normalized)));
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($normalized));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($normalized)));
        $zip->addFromString('xl/styles.xml', self::styles());

        foreach ($normalized as $i => $sheet) {
            $n = $i + 1;
            $zip->addFromString(
                "xl/worksheets/sheet{$n}.xml",
                self::sheet($sheet['headers'], $sheet['rows'])
            );
            $zip->addFromString(
                "xl/worksheets/_rels/sheet{$n}.xml.rels",
                self::sheetRels($n)
            );
            $zip->addFromString(
                "xl/tables/table{$n}.xml",
                self::table($sheet['headers'], $sheet['rows'], $sheet['table'], $n)
            );
        }

        $zip->close();

        $content = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $content;
    }

    /**
     * Convert rich text/HTML content from the app into clean plain text.
     */
    public static function plain(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            $value = implode(', ', array_filter(array_map('strval', $value), fn ($v) => trim($v) !== ''));
        }

        $text = (string) $value;
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/<\s*br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<\s*\/\s*(p|div|li|h[1-6]|tr)\s*>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+\n/', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function columnLetter(int $index): string
    {
        $letter = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    /**
     * Make a unique, Excel-safe sheet name.
     *
     * @param  array<string, bool>  $used
     */
    private static function uniqueName(string $name, string $fallback, array &$used, int $maxLength): string
    {
        $name = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $name) ?? $name;
        $name = trim($name) === '' ? $fallback : trim($name);
        $name = mb_substr($name, 0, $maxLength);
        $base = $name;
        $n = 2;
        while (isset($used[mb_strtolower($name)])) {
            $suffix = ' ' . $n;
            $name = mb_substr($base, 0, $maxLength - mb_strlen($suffix)) . $suffix;
            $n++;
        }
        $used[mb_strtolower($name)] = true;

        return $name;
    }

    /**
     * @param  array<string, bool>  $used
     */
    private static function uniqueTableName(string $name, string $fallback, array &$used): string
    {
        $name = preg_replace('/[^A-Za-z0-9_]/', '_', $name) ?? $name;
        if ($name === '' || preg_match('/^[0-9]/', $name)) {
            $name = $fallback;
        }
        $base = $name;
        $n = 2;
        while (isset($used[strtolower($name)])) {
            $name = $base . '_' . $n;
            $n++;
        }
        $used[strtolower($name)] = true;

        return $name;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private static function sheet(array $headers, array $rows): string
    {
        $colCount = max(1, count($headers));
        $lastCol = self::columnLetter($colCount - 1);
        $rowCount = count($rows) + 1;

        $widths = [];
        $wrapped = [];
        foreach ($headers as $i => $header) {
            $widths[$i] = min(32, max(10, mb_strlen((string) $header) + 3));
        }
        $limit = 1800;
        $measured = 0;
        foreach ($rows as $row) {
            foreach ($headers as $i => $header) {
                if ($measured > $limit) {
                    continue;
                }
                $value = self::plain($row[$i] ?? '');
                $lines = preg_split("/\n/", $value) ?: [$value];
                $longest = 0;
                foreach ($lines as $line) {
                    $longest = max($longest, mb_strlen($line));
                }
                $widths[$i] = max($widths[$i] ?? 10, min(55, $longest + 2));
                if ($longest > 55 || count($lines) > 1) {
                    $wrapped[$i] = true;
                }
            }
            $measured += count($headers);
        }

        $cols = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $n = $i + 1;
            $cols .= '<col min="' . $n . '" max="' . $n . '" width="' . round($widths[$i] ?? 12, 1) . '" customWidth="1"/>';
        }
        $cols .= '</cols>';

        $sheetData = '<sheetData>';

        // Header row
        $sheetData .= '<row r="1" ht="28" customHeight="1">';
        for ($i = 0; $i < $colCount; $i++) {
            $ref = self::columnLetter($i) . '1';
            $header = self::plain($headers[$i] ?? '');
            $sheetData .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . self::esc(self::safe($header)) . '</t></is></c>';
        }
        $sheetData .= '</row>';

        // Body rows
        $r = 2;
        foreach ($rows as $row) {
            $sheetData .= '<row r="' . $r . '">';
            for ($i = 0; $i < $colCount; $i++) {
                $ref = self::columnLetter($i) . $r;
                $raw = $row[$i] ?? '';
                $isNumber = is_int($raw) || is_float($raw)
                    || (is_string($raw) && preg_match('/^-?\d+(\.\d+)?$/', $raw) && ! preg_match('/^-?0\d/', $raw));

                if ($isNumber) {
                    $sheetData .= '<c r="' . $ref . '" s="4"><v>' . self::esc((string) $raw) . '</v></c>';
                } else {
                    $text = self::plain($raw);
                    $style = isset($wrapped[$i]) || mb_strlen($text) > 40 || str_contains($text, "\n") ? 3 : 2;
                    $sheetData .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::esc(self::safe($text)) . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
            $r++;
        }
        $sheetData .= '</sheetData>';

        $dimension = 'A1:' . $lastCol . max(1, $rowCount);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<dimension ref="' . $dimension . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $cols
            . $sheetData
            . '<tableParts count="1"><tablePart r:id="rId1"/></tableParts>'
            . '</worksheet>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private static function table(array $headers, array $rows, string $tableName, int $tableIndex): string
    {
        $colCount = max(1, count($headers));
        $lastCol = self::columnLetter($colCount - 1);
        $rowCount = count($rows) + 1;

        $cols = '';
        $used = [];
        foreach ($headers as $i => $header) {
            $name = trim(self::plain($header));
            if ($name === '') {
                $name = 'Kolom ' . ($i + 1);
            }
            $base = $name;
            $n = 2;
            while (isset($used[mb_strtolower($name)])) {
                $name = $base . ' ' . $n;
                $n++;
            }
            $used[mb_strtolower($name)] = true;
            $cols .= '<tableColumn id="' . ($i + 1) . '" name="' . self::esc($name) . '"/>';
        }

        $ref = 'A1:' . $lastCol . max(1, $rowCount);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" id="' . $tableIndex . '" name="' . self::esc($tableName) . '" displayName="' . self::esc($tableName) . '" ref="' . $ref . '" totalsRowShown="0">'
            . '<autoFilter ref="' . $ref . '"/>'
            . '<tableColumns count="' . count($headers) . '">' . $cols . '</tableColumns>'
            . '<tableStyleInfo name="TableStyleMedium2" showFirstColumn="0" showLastColumn="0" showRowStripes="1" showColumnStripes="0"/>'
            . '</table>';
    }

    private static function safe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private static function contentTypes(int $sheetCount): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';

        for ($n = 1; $n <= $sheetCount; $n++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $xml .= '<Override PartName="/xl/tables/table' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/>';
        }

        $xml .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        return $xml;
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    /**
     * @param  array<int, array{name: string, table: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $sheets
     */
    private static function workbook(array $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>';

        foreach ($sheets as $i => $sheet) {
            $n = $i + 1;
            $xml .= '<sheet name="' . self::esc($sheet['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        }

        $xml .= '</sheets></workbook>';

        return $xml;
    }

    private static function workbookRels(int $sheetCount): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        for ($n = 1; $n <= $sheetCount; $n++) {
            $xml .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        }

        $xml .= '<Relationship Id="rId' . ($sheetCount + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        return $xml;
    }

    private static function sheetRels(int $sheetIndex): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table' . $sheetIndex . '.xml"/>'
            . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1B4F9C"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFC7D6EA"/></left><right style="thin"><color rgb="FFC7D6EA"/></right><top style="thin"><color rgb="FFC7D6EA"/></top><bottom style="thin"><color rgb="FFC7D6EA"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '<dxfs count="0"/>'
            . '<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            . '</styleSheet>';
    }
}
