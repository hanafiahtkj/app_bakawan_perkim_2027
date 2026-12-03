<?php

namespace App\Services\Excel;

use Carbon\Carbon;
use Generator;
use RuntimeException;
use XMLReader;
use XMLWriter;
use ZipArchive;

class SimpleXlsxService
{
    private const MAX_UNCOMPRESSED_XML_BYTES = 52_428_800; // 50 MB guard against zip bombs

    /**
     * Stream headers and rows into a valid OOXML (.xlsx) spreadsheet file.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, string|int|float|null>>  $rows
     */
    public function writeToFile(string $outputPath, array $headers, iterable $rows, string $sheetName = 'RTLH'): void
    {
        $sheetTempFile = tempnam(sys_get_temp_dir(), 'bakawan_sheet_');
        if ($sheetTempFile === false) {
            throw new RuntimeException('Gagal membuat berkas sementara worksheet.');
        }

        try {
            $writer = new XMLWriter;
            $writer->openURI($sheetTempFile);
            $writer->startDocument('1.0', 'UTF-8');
            $writer->startElement('worksheet');
            $writer->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $writer->startElement('sheetData');

            $rowIndex = 1;
            $this->writeXmlRow($writer, $rowIndex++, $headers, 1);

            foreach ($rows as $row) {
                $this->writeXmlRow($writer, $rowIndex++, array_values($row), 2);
            }

            $writer->endElement(); // sheetData
            $writer->endElement(); // worksheet
            $writer->endDocument();
            $writer->flush();

            $zip = new ZipArchive;
            if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat berkas XLSX.');
            }

            $safeSheetName = $this->sanitizeXmlText($sheetName) ?: 'RTLH';

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($safeSheetName));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFile($sheetTempFile, 'xl/worksheets/sheet1.xml');
            $zip->close();
        } finally {
            @unlink($sheetTempFile);
        }
    }

    /**
     * Safely stream rows from an OOXML (.xlsx) file with XXE and zip-slip guards.
     *
     * @return Generator<int, array<int, string|null>>
     */
    public function readRows(string $xlsxPath): Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($xlsxPath) !== true) {
            throw new RuntimeException('Berkas XLSX tidak dapat dibuka atau rusak.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }
                $name = (string) ($stat['name'] ?? '');
                if (str_contains($name, '..')) {
                    throw new RuntimeException('Struktur arsip XLSX tidak valid.');
                }
                if (($stat['size'] ?? 0) > self::MAX_UNCOMPRESSED_XML_BYTES && str_ends_with(strtolower($name), '.xml')) {
                    throw new RuntimeException('Ukuran XML di dalam berkas XLSX melebihi batas aman.');
                }
            }

            $sharedStrings = $this->readSharedStrings($zip);
            $worksheetEntry = $this->resolveFirstWorksheetPath($zip);
            $worksheetXml = $zip->getFromName($worksheetEntry);

            if ($worksheetXml === false) {
                throw new RuntimeException('Worksheet utama tidak ditemukan di dalam berkas XLSX.');
            }
        } finally {
            $zip->close();
        }

        $reader = new XMLReader;
        if (! $reader->XML($worksheetXml, 'UTF-8', LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT)) {
            throw new RuntimeException('Isi XML worksheet tidak dapat dibaca.');
        }

        try {
            $currentRow = [];
            $maxColIndex = -1;
            $inRow = false;

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                    $currentRow = [];
                    $maxColIndex = -1;
                    $inRow = true;

                    if ($reader->isEmptyElement) {
                        $inRow = false;

                        yield [];
                    }

                    continue;
                }

                if ($inRow && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c') {
                    $ref = (string) ($reader->getAttribute('r') ?? '');
                    $type = (string) ($reader->getAttribute('t') ?? '');
                    $colIndex = $ref !== '' ? $this->columnLettersToIndex($ref) : ($maxColIndex + 1);
                    $maxColIndex = max($maxColIndex, $colIndex);

                    $cellValue = $this->readCellElementValue($reader, $type, $sharedStrings);
                    $currentRow[$colIndex] = $cellValue;

                    continue;
                }

                if ($inRow && $reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row') {
                    $inRow = false;
                    $denseRow = [];
                    for ($idx = 0; $idx <= $maxColIndex; $idx++) {
                        $denseRow[$idx] = $currentRow[$idx] ?? null;
                    }

                    yield $denseRow;
                }
            }
        } finally {
            $reader->close();
        }
    }

    public static function parseExcelDate(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return null;
        }

        if (is_numeric($trimmed)) {
            $serial = (float) $trimmed;
            if ($serial >= 1 && $serial <= 90000) {
                return Carbon::create(1899, 12, 30)->addDays((int) floor($serial))->toDateString();
            }
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $trimmed, $matches)) {
            $day = (int) $matches[1];
            $month = (int) $matches[2];
            $year = (int) $matches[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $trimmed, $matches)) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return null;
    }

    /**
     * @param  array<int, string|int|float|null>  $cells
     */
    private function writeXmlRow(XMLWriter $writer, int $rowNumber, array $cells, int $styleIndex): void
    {
        $writer->startElement('row');
        $writer->writeAttribute('r', (string) $rowNumber);

        foreach (array_values($cells) as $colIndex => $value) {
            $cellRef = $this->indexToColumnLetters($colIndex).$rowNumber;
            $writer->startElement('c');
            $writer->writeAttribute('r', $cellRef);
            $writer->writeAttribute('s', (string) $styleIndex);

            if (is_int($value) || is_float($value)) {
                $writer->writeAttribute('t', 'n');
                $writer->writeElement('v', (string) $value);
            } else {
                $text = $this->neutralizeFormulaInjection($this->sanitizeXmlText((string) ($value ?? '')));
                $writer->writeAttribute('t', 'inlineStr');
                $writer->startElement('is');
                $writer->startElement('t');
                if ($text !== '' && (str_starts_with($text, ' ') || str_ends_with($text, ' '))) {
                    $writer->writeAttribute('xml:space', 'preserve');
                }
                $writer->text($text);
                $writer->endElement(); // t
                $writer->endElement(); // is
            }

            $writer->endElement(); // c
        }

        $writer->endElement(); // row
    }

    private function sanitizeXmlText(string $value): string
    {
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);
    }

    private function neutralizeFormulaInjection(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        if (in_array($firstChar, ['=', '+', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        if ($firstChar === '-') {
            $trimmed = trim($value);
            if ($trimmed === '-' || preg_match('/^-?\d+(\.\d+)?(\s*,\s*-?\d+(\.\d+)?)?$/', $trimmed) === 1) {
                return $value;
            }

            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $reader = new XMLReader;
        if (! $reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT)) {
            return [];
        }

        $strings = [];
        try {
            $inSi = false;
            $inText = false;
            $buffer = '';

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                    $inSi = true;
                    $buffer = '';
                    if ($reader->isEmptyElement) {
                        $strings[] = '';
                        $inSi = false;
                    }

                    continue;
                }

                if ($inSi && $reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                    $inText = ! $reader->isEmptyElement;

                    continue;
                }

                if ($inSi && $inText && in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::CDATA, XMLReader::SIGNIFICANT_WHITESPACE], true)) {
                    $buffer .= $reader->value;

                    continue;
                }

                if ($inSi && $reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 't') {
                    $inText = false;

                    continue;
                }

                if ($inSi && $reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                    $strings[] = $buffer;
                    $inSi = false;
                }
            }
        } finally {
            $reader->close();
        }

        return $strings;
    }

    private function resolveFirstWorksheetPath(ZipArchive $zip): string
    {
        $default = 'xl/worksheets/sheet1.xml';
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml === false || $relsXml === false) {
            return $default;
        }

        $firstRid = null;
        $wbReader = new XMLReader;
        if ($wbReader->XML($workbookXml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
            while ($wbReader->read()) {
                if ($wbReader->nodeType === XMLReader::ELEMENT && $wbReader->localName === 'sheet') {
                    $firstRid = $wbReader->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id')
                        ?: $wbReader->getAttribute('r:id');
                    if ($firstRid) {
                        break;
                    }
                }
            }
            $wbReader->close();
        }

        if (! $firstRid) {
            return $default;
        }

        $relReader = new XMLReader;
        if ($relReader->XML($relsXml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
            while ($relReader->read()) {
                if ($relReader->nodeType === XMLReader::ELEMENT && $relReader->localName === 'Relationship') {
                    if ($relReader->getAttribute('Id') === $firstRid) {
                        $target = (string) $relReader->getAttribute('Target');
                        $relReader->close();
                        $target = ltrim($target, '/');

                        return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
            $relReader->close();
        }

        return $default;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function readCellElementValue(XMLReader $reader, string $type, array $sharedStrings): ?string
    {
        if ($reader->isEmptyElement) {
            return null;
        }

        $rawValue = '';
        $inlineText = '';
        $inV = false;
        $inT = false;

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'c') {
                break;
            }

            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'v') {
                $inV = ! $reader->isEmptyElement;

                continue;
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'v') {
                $inV = false;

                continue;
            }

            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                $inT = ! $reader->isEmptyElement;

                continue;
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 't') {
                $inT = false;

                continue;
            }

            if (in_array($reader->nodeType, [XMLReader::TEXT, XMLReader::CDATA, XMLReader::SIGNIFICANT_WHITESPACE], true)) {
                if ($inV) {
                    $rawValue .= $reader->value;
                } elseif ($inT) {
                    $inlineText .= $reader->value;
                }
            }
        }

        if ($type === 'inlineStr') {
            return $inlineText;
        }

        if ($type === 's') {
            $idx = (int) $rawValue;

            return $sharedStrings[$idx] ?? null;
        }

        if ($type === 'b') {
            return $rawValue === '1' ? 'TRUE' : 'FALSE';
        }

        return $rawValue === '' ? null : $rawValue;
    }

    private function columnLettersToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Za-z]+)/', $cellRef, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;

        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    private function rootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(string $sheetName): string
    {
        $escaped = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="{$escaped}" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;
    }

    private function workbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    private function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="3">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
  </cellXfs>
</styleSheet>
XML;
    }
}
