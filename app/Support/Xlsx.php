<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Minimal XLSX export helper.
 *
 * Writes the data as a real Excel table: styled header, borders, column
 * widths, frozen header row, auto filter and banded rows. No external
 * dependency is needed (uses PHP zip extension).
 */
class Xlsx
{
    /**
     * Build a downloadable XLSX response.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $rowList = [];
        foreach ($rows as $row) {
            $rowList[] = array_values((array) $row);
        }

        $content = self::build($headers, $rowList);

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
        $headers = array_values($headers);
        $colCount = count($headers);
        $rowCount = count($rows) + 1;
        $lastCol = self::columnLetter(max(0, $colCount - 1));

        $tmp = tempnam(sys_get_temp_dir(), 'nova-xlsx-');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat file Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheet($headers, $rows, $colCount, $lastCol, $rowCount));
        $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', self::sheetRels());
        $zip->addFromString('xl/tables/table1.xml', self::table($headers, $lastCol, $rowCount));
        $zip->close();

        $content = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $content;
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
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private static function sheet(array $headers, array $rows, int $colCount, string $lastCol, int $rowCount): string
    {
        $widths = [];
        foreach ($headers as $i => $header) {
            $widths[$i] = min(45, max(8, mb_strlen((string) $header) + 2));
        }
        foreach ($rows as $row) {
            for ($i = 0; $i < $colCount; $i++) {
                $len = mb_strlen((string) ($row[$i] ?? ''));
                $widths[$i] = min(45, max($widths[$i] ?? 8, $len + 2));
            }
        }

        $cols = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $n = $i + 1;
            $cols .= '<col min="' . $n . '" max="' . $n . '" width="' . $widths[$i] . '" customWidth="1"/>';
        }
        $cols .= '</cols>';

        $sheetData = '<sheetData>';

        // Header row
        $sheetData .= '<row r="1" ht="24" customHeight="1">';
        foreach ($headers as $i => $header) {
            $ref = self::columnLetter($i) . '1';
            $sheetData .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . self::esc(self::safe((string) $header)) . '</t></is></c>';
        }
        $sheetData .= '</row>';

        // Body rows
        $r = 2;
        foreach ($rows as $row) {
            $sheetData .= '<row r="' . $r . '">';
            for ($i = 0; $i < $colCount; $i++) {
                $ref = self::columnLetter($i) . $r;
                $raw = $row[$i] ?? '';
                if (is_int($raw) || is_float($raw) || (is_string($raw) && preg_match('/^-?\d+(\.\d+)?$/', $raw) && ! preg_match('/^-?0\d/', $raw))) {
                    $sheetData .= '<c r="' . $ref . '" s="3"><v>' . self::esc((string) $raw) . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" s="2" t="inlineStr"><is><t xml:space="preserve">' . self::esc(self::safe((string) ($raw ?? ''))) . '</t></is></c>';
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
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $cols
            . $sheetData
            . '<tableParts count="1"><tablePart r:id="rId1"/></tableParts>'
            . '</worksheet>';
    }

    /**
     * @param  array<int, string>  $headers
     */
    private static function table(array $headers, string $lastCol, int $rowCount): string
    {
        $cols = '';
        $used = [];
        foreach ($headers as $i => $header) {
            $name = trim((string) $header);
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
            . '<table xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" id="1" name="NovaData" displayName="NovaData" ref="' . $ref . '" totalsRowShown="0">'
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

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/tables/table1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.table+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function sheetRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/table" Target="../tables/table1.xml"/>'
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
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '<dxfs count="0"/>'
            . '<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            . '</styleSheet>';
    }
}
