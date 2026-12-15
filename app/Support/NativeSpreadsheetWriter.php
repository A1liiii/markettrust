<?php

namespace App\Support;

use RuntimeException;
use XMLWriter;
use ZipArchive;

class NativeSpreadsheetWriter
{
    /**
     * Tulis berkas CSV (UTF-8 dengan BOM) secara streaming dengan proteksi formula injection.
     *
     * @param  list<array{label: string, type: 'string'|'currency'|'integer'|'datetime', width: int}>  $columns
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public function writeCsv(string $targetAbsolutePath, array $columns, iterable $rows): int
    {
        $this->ensureParentDirectory($targetAbsolutePath);

        $handle = fopen($targetAbsolutePath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka berkas CSV tujuan untuk penulisan.');
        }

        try {
            // UTF-8 BOM agar Microsoft Excel membaca karakter Bahasa Indonesia dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = array_map(
                fn (array $column): string => $this->sanitizeSpreadsheetText($column['label']),
                $columns
            );
            fputcsv($handle, $headers, ',', '"', '');

            $rowCount = 0;

            foreach ($rows as $row) {
                $formattedRow = [];

                foreach ($columns as $index => $column) {
                    $value = $row[$index] ?? null;
                    $formattedRow[] = $this->formatCsvCell($value, $column['type']);
                }

                fputcsv($handle, $formattedRow, ',', '"', '');
                $rowCount++;
            }

            return $rowCount;
        } finally {
            fclose($handle);
        }
    }

    /**
     * Tulis berkas Excel (.xlsx) valid OOXML secara streaming menggunakan ZipArchive + XMLWriter.
     *
     * @param  list<array{label: string, type: 'string'|'currency'|'integer'|'datetime', width: int}>  $columns
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public function writeXlsx(string $targetAbsolutePath, array $columns, iterable $rows): int
    {
        if (! class_exists(ZipArchive::class) || ! class_exists(XMLWriter::class)) {
            throw new RuntimeException('Ekstensi PHP zip atau xmlwriter tidak tersedia untuk menghasilkan berkas Excel (.xlsx).');
        }

        $this->ensureParentDirectory($targetAbsolutePath);

        $tempSheetPath = $targetAbsolutePath.'.sheet.xml';
        $rowCount = $this->buildWorksheetXml($tempSheetPath, $columns, $rows);

        $zip = new ZipArchive;
        $opened = $zip->open($targetAbsolutePath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($opened !== true) {
            @unlink($tempSheetPath);
            throw new RuntimeException('Gagal membuat arsip Excel (.xlsx).');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());

            if (! $zip->addFile($tempSheetPath, 'xl/worksheets/sheet1.xml')) {
                throw new RuntimeException('Gagal menambahkan lembar kerja ke arsip Excel (.xlsx).');
            }

            if (! $zip->close()) {
                throw new RuntimeException('Gagal menyelesaikan penulisan berkas Excel (.xlsx).');
            }
        } finally {
            @unlink($tempSheetPath);
        }

        return $rowCount;
    }

    /**
     * Bangun XML worksheet secara streaming agar penggunaan memori tetap konstan.
     *
     * @param  list<array{label: string, type: 'string'|'currency'|'integer'|'datetime', width: int}>  $columns
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    protected function buildWorksheetXml(string $sheetFilePath, array $columns, iterable $rows): int
    {
        $writer = new XMLWriter;
        if (! $writer->openUri($sheetFilePath)) {
            throw new RuntimeException('Gagal menyiapkan berkas lembar kerja sementara.');
        }

        $writer->startDocument('1.0', 'UTF-8', 'yes');
        $writer->startElement('worksheet');
        $writer->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        // Freeze baris header (baris 1).
        $writer->startElement('sheetViews');
        $writer->startElement('sheetView');
        $writer->writeAttribute('tabSelected', '1');
        $writer->writeAttribute('workbookViewId', '0');
        $writer->startElement('pane');
        $writer->writeAttribute('ySplit', '1');
        $writer->writeAttribute('topLeftCell', 'A2');
        $writer->writeAttribute('activePane', 'bottomLeft');
        $writer->writeAttribute('state', 'frozen');
        $writer->endElement();
        $writer->endElement();
        $writer->endElement();

        // Lebar kolom otomatis sesuai definisi skema.
        $writer->startElement('cols');
        foreach ($columns as $idx => $column) {
            $colNum = $idx + 1;
            $width = max(12, min(48, (int) ($column['width'] ?? 18)));
            $writer->startElement('col');
            $writer->writeAttribute('min', (string) $colNum);
            $writer->writeAttribute('max', (string) $colNum);
            $writer->writeAttribute('width', (string) $width);
            $writer->writeAttribute('customWidth', '1');
            $writer->endElement();
        }
        $writer->endElement();

        $writer->startElement('sheetData');

        // Baris 1: Header.
        $writer->startElement('row');
        $writer->writeAttribute('r', '1');
        $writer->writeAttribute('ht', '24');
        $writer->writeAttribute('customHeight', '1');

        foreach ($columns as $idx => $column) {
            $cellRef = $this->columnLetter($idx + 1).'1';
            $this->writeInlineStringCell($writer, $cellRef, $column['label'], 1);
        }
        $writer->endElement();

        // Baris data (mulai baris 2).
        $rowCount = 0;
        $excelRowNumber = 1;

        foreach ($rows as $row) {
            $excelRowNumber++;
            $rowCount++;

            $writer->startElement('row');
            $writer->writeAttribute('r', (string) $excelRowNumber);

            foreach ($columns as $idx => $column) {
                $cellRef = $this->columnLetter($idx + 1).$excelRowNumber;
                $value = $row[$idx] ?? null;

                if ($value === null || $value === '') {
                    continue;
                }

                if (($column['type'] === 'currency' || $column['type'] === 'integer') && is_numeric($value)) {
                    $styleIndex = $column['type'] === 'currency' ? 2 : 3;
                    $writer->startElement('c');
                    $writer->writeAttribute('r', $cellRef);
                    $writer->writeAttribute('s', (string) $styleIndex);
                    $writer->writeAttribute('t', 'n');
                    $writer->writeElement('v', $column['type'] === 'integer' ? (string) (int) $value : (string) round((float) $value, 2));
                    $writer->endElement();
                } else {
                    $this->writeInlineStringCell($writer, $cellRef, (string) $value, 0);
                }
            }

            $writer->endElement();
        }

        $writer->endElement(); // sheetData

        // AutoFilter pada seluruh kolom header hingga baris terakhir.
        $columnCount = count($columns);
        if ($columnCount > 0) {
            $lastCol = $this->columnLetter($columnCount);
            $writer->startElement('autoFilter');
            $writer->writeAttribute('ref', "A1:{$lastCol}{$excelRowNumber}");
            $writer->endElement();
        }

        $writer->endElement(); // worksheet
        $writer->endDocument();
        $writer->flush();

        return $rowCount;
    }

    /**
     * Tulis sel teks inline string dengan pembersihan karakter kontrol XML dan formula injection.
     */
    protected function writeInlineStringCell(XMLWriter $writer, string $cellRef, string $text, int $styleIndex): void
    {
        $safe = $this->sanitizeXmlString($this->sanitizeSpreadsheetText($text));

        $writer->startElement('c');
        $writer->writeAttribute('r', $cellRef);
        if ($styleIndex > 0) {
            $writer->writeAttribute('s', (string) $styleIndex);
        }
        $writer->writeAttribute('t', 'inlineStr');
        $writer->startElement('is');
        $writer->startElement('t');
        if ($safe !== '' && (str_starts_with($safe, ' ') || str_ends_with($safe, ' '))) {
            $writer->writeAttribute('xml:space', 'preserve');
        }
        $writer->text($safe);
        $writer->endElement();
        $writer->endElement();
        $writer->endElement();
    }

    /**
     * Format satu sel untuk CSV dengan sanitasi formula injection pada nilai string.
     */
    protected function formatCsvCell(string|int|float|null $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($type === 'integer' && is_numeric($value)) {
            return (string) (int) $value;
        }

        if ($type === 'currency' && is_numeric($value)) {
            return number_format((float) $value, 2, '.', '');
        }

        return $this->sanitizeSpreadsheetText((string) $value);
    }

    /**
     * Cegah spreadsheet formula injection (CSV/XLSX) pada string yang diawali karakter formula.
     */
    public function sanitizeSpreadsheetText(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Bersihkan karakter kontrol yang tidak valid pada XML 1.0.
     */
    protected function sanitizeXmlString(string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;
    }

    /**
     * Konversi indeks kolom berbasis 1 menjadi huruf kolom Excel (1 => A, 27 => AA).
     */
    protected function columnLetter(int $columnNumber): string
    {
        $letter = '';
        $num = $columnNumber;

        while ($num > 0) {
            $num--;
            $letter = chr(65 + ($num % 26)).$letter;
            $num = intdiv($num, 26);
        }

        return $letter;
    }

    protected function ensureParentDirectory(string $filePath): void
    {
        $directory = dirname($filePath);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Gagal membuat direktori penyimpanan ekspor.');
        }
    }

    protected function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    protected function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Data Transaksi" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    protected function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    protected function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'</numFmts>'
            .'<fonts count="2">'
            .'<font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF1E1B4B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left/><right/><top/><bottom style="thin"><color rgb="FFC7D2FE"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="1" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
