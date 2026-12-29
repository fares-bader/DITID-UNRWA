<?php

namespace App\Helpers;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CmdbXlsxWriter
{
    public function download(string $filename, array $headers, callable $appendDataRows): BinaryFileResponse
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to create Excel workbooks.');
        }

        $xlsxPath = tempnam(sys_get_temp_dir(), 'cmdb_report_');
        $sheetPath = tempnam(sys_get_temp_dir(), 'cmdb_sheet_');

        if ($xlsxPath === false || $sheetPath === false) {
            throw new RuntimeException('Unable to create temporary files for the Excel workbook.');
        }

        $sheet = null;

        try {
            $sheet = fopen($sheetPath, 'wb');
            if ($sheet === false) {
                throw new RuntimeException('Unable to write the Excel worksheet.');
            }

            fwrite($sheet, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="17" defaultColWidth="24"/><sheetData>');
            $rowNumber = 1;
            $this->appendRow($sheet, $headers, $rowNumber++, true);

            $appendRow = function (array $row) use ($sheet, &$rowNumber): void {
                $this->appendRow($sheet, $row, $rowNumber++);
            };
            $appendDataRows($appendRow);

            $lastColumn = $this->columnName(max(1, count($headers)));
            fwrite($sheet, '</sheetData><autoFilter ref="A1:'.$lastColumn.max(1, $rowNumber - 1).'"/></worksheet>');
            fclose($sheet);
            $sheet = null;

            $zip = new \ZipArchive;
            if ($zip->open($xlsxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create the Excel workbook archive.');
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelationshipsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelationshipsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');
            if (! $zip->close()) {
                throw new RuntimeException('Unable to finish the Excel workbook archive.');
            }

            return response()->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            if (is_resource($sheet)) {
                fclose($sheet);
            }
            if (is_file($xlsxPath)) {
                unlink($xlsxPath);
            }

            throw $exception;
        } finally {
            if (is_file($sheetPath)) {
                unlink($sheetPath);
            }
        }
    }

    /** @param resource $sheet */
    private function appendRow($sheet, array $values, int $rowNumber, bool $isHeader = false): void
    {
        if ($rowNumber > 1048576) {
            throw new RuntimeException('The report exceeds the maximum row count supported by an Excel worksheet.');
        }

        $xml = '<row r="'.$rowNumber.'">';

        foreach (array_values($values) as $columnIndex => $value) {
            $cellReference = $this->columnName($columnIndex + 1).$rowNumber;
            $style = $isHeader ? ' s="1"' : '';

            if (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$cellReference.'"'.$style.'><v>'.$value.'</v></c>';

                continue;
            }

            $text = (string) ($value ?? '');
            $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '';
            $text = mb_substr($text, 0, 32767);
            $escapedText = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= '<c r="'.$cellReference.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$escapedText.'</t></is></c>';
        }

        fwrite($sheet, $xml.'</row>');
    }

    private function columnName(int $columnNumber): string
    {
        $columnName = '';
        while ($columnNumber > 0) {
            $remainder = ($columnNumber - 1) % 26;
            $columnName = chr(65 + $remainder).$columnName;
            $columnNumber = intdiv($columnNumber - 1, 26);
        }

        return $columnName;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';
    }

    private function rootRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="CMDB report" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF14577A"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }
}
