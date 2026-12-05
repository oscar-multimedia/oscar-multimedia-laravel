<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class ExcelExportService
{
    /**
     * Build and stream a valid OpenXML (.xlsx) workbook with styled headers,
     * frozen top row, auto-sized columns, and numeric formatting.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     * @param  array<int, int>  $numberColumns  0-based column indexes formatted with #,##0
     */
    public function download(
        string $filename,
        string $sheetTitle,
        array $headers,
        iterable $rows,
        array $numberColumns = [],
    ): StreamedResponse {
        $filename = str_ends_with(strtolower($filename), '.xlsx') ? $filename : $filename . '.xlsx';
        $safeSheetTitle = $this->sanitizeSheetTitle($sheetTitle);

        $rowList = [];
        foreach ($rows as $row) {
            $rowList[] = array_values($row);
        }

        $colCount = max(1, count($headers));
        $widths = $this->calculateColumnWidths($headers, $rowList);

        $tmpFile = tempnam(sys_get_temp_dir(), 'oscar_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Gagal menginisialisasi arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetTitle));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->worksheetXml($headers, $rowList, $widths, $colCount, $numberColumns)
        );

        $zip->close();

        return response()->streamDownload(function () use ($tmpFile) {
            $stream = fopen($tmpFile, 'rb');
            if ($stream !== false) {
                fpassthru($stream);
                fclose($stream);
            }
            @unlink($tmpFile);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }

    private function sanitizeSheetTitle(string $title): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $title) ?? 'Laporan';
        $clean = trim($clean);
        if ($clean === '') {
            $clean = 'Laporan';
        }

        return mb_substr($clean, 0, 31, 'UTF-8');
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @return array<int, float>
     */
    private function calculateColumnWidths(array $headers, array $rows): array
    {
        $widths = [];
        foreach ($headers as $idx => $header) {
            $widths[$idx] = mb_strlen((string) $header, 'UTF-8') + 4;
        }

        foreach ($rows as $row) {
            foreach ($row as $idx => $value) {
                $len = mb_strlen((string) ($value ?? ''), 'UTF-8');
                $candidate = min(48, $len + 3);
                if (! isset($widths[$idx]) || $candidate > $widths[$idx]) {
                    $widths[$idx] = $candidate;
                }
            }
        }

        return array_map(fn ($w) => (float) max(10, min(50, $w)), $widths);
    }

    private function escapeXml(string $value): string
    {
        // Strip invalid XML 1.0 control characters before escaping
        $sanitized = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($sanitized, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - $mod - 1, 26);
        }

        return $letter;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(string $sheetTitle): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . $this->escapeXml($sheetTitle) . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        // Styles: xf 0 = default, xf 1 = bold header on warm gold tint, xf 2 = body text, xf 3 = body number (#,##0)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><color rgb="FF1E1B16"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF1E1B16"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFDF6E4"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFE2D9CB"/></left>'
            . '<right style="thin"><color rgb="FFE2D9CB"/></right>'
            . '<top style="thin"><color rgb="FFE2D9CB"/></top>'
            . '<bottom style="thin"><color rgb="FFE2D9CB"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, float>  $widths
     * @param  array<int, int>  $numberColumns
     */
    private function worksheetXml(
        array $headers,
        array $rows,
        array $widths,
        int $colCount,
        array $numberColumns,
    ): string {
        $colsXml = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $w = $widths[$i] ?? 14;
            $colNum = $i + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';

        // Row 1: Header
        $sheetData .= '<row r="1" ht="22" customHeight="1">';
        foreach ($headers as $colIdx => $header) {
            $ref = $this->columnLetter($colIdx) . '1';
            $sheetData .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t>'
                . $this->escapeXml((string) $header)
                . '</t></is></c>';
        }
        $sheetData .= '</row>';

        // Data Rows
        $numberSet = array_flip($numberColumns);
        foreach ($rows as $rowOffset => $row) {
            $rowNum = $rowOffset + 2;
            $sheetData .= '<row r="' . $rowNum . '">';
            foreach ($headers as $colIdx => $unused) {
                $ref = $this->columnLetter($colIdx) . $rowNum;
                $val = $row[$colIdx] ?? '';
                if (is_int($val) || is_float($val)) {
                    $styleIdx = isset($numberSet[$colIdx]) ? '3' : '2';
                    $sheetData .= '<c r="' . $ref . '" s="' . $styleIdx . '" t="n"><v>' . $val . '</v></c>';
                } else {
                    $strVal = (string) $val;
                    $sheetData .= '<c r="' . $ref . '" s="2" t="inlineStr"><is><t xml:space="preserve">'
                        . $this->escapeXml($strVal)
                        . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }

        $sheetData .= '</sheetData>';

        $lastCol = $this->columnLetter($colCount - 1);
        $lastRow = max(1, count($rows) + 1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . $sheetData
            . '<autoFilter ref="A1:' . $lastCol . $lastRow . '"/>'
            . '</worksheet>';
    }
}
