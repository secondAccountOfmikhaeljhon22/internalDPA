<?php

declare(strict_types=1);

namespace App;

use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

final class SpreadsheetImporter
{
    private const SPREADSHEET_NS = 'urn:schemas-microsoft-com:office:spreadsheet';
    private const XLSX_MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const XLSX_REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const MAX_FILE_BYTES = 5242880;
    private const MAX_ARCHIVE_XML_BYTES = 10485760;
    private const MAX_TOTAL_ROWS = 5000;
    private const MAX_COLUMNS = 100;
    private const MAX_SHEETS = 20;

    /**
     * @return list<array{name:string, headers:list<string>, rows:list<list<string>>}>
     */
    public static function read(string $path, string $extension): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new InvalidArgumentException('File yang diunggah tidak dapat dibaca.');
        }

        $size = filesize($path);
        if ($size === false || $size === 0 || $size > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('File harus berukuran antara 1 byte dan 5 MB.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new InvalidArgumentException('File yang diunggah tidak dapat dibaca.');
        }

        $extension = strtolower($extension);
        if ($extension === 'xls') {
            return self::readSpreadsheetXml($contents);
        }
        if ($extension === 'xlsx') {
            return self::readXlsx($contents);
        }

        throw new InvalidArgumentException('Format file tidak didukung. Pilih file .xls atau .xlsx.');
    }

    /**
     * @return list<array{name:string, headers:list<string>, rows:list<list<string>>}>
     */
    private static function readSpreadsheetXml(string $xml): array
    {
        $document = self::loadXml($xml, 'File .xls');
        if ($document->documentElement?->namespaceURI !== self::SPREADSHEET_NS) {
            throw new InvalidArgumentException(
                'File .xls harus menggunakan format Excel XML yang dihasilkan oleh fitur Export Data.'
            );
        }

        $sheets = [];
        $rowTotal = 0;
        foreach ($document->getElementsByTagNameNS(self::SPREADSHEET_NS, 'Worksheet') as $worksheet) {
            if (count($sheets) >= self::MAX_SHEETS) {
                throw new InvalidArgumentException('Workbook melebihi batas 20 lembar.');
            }

            $table = self::firstChildElement($worksheet, self::SPREADSHEET_NS, 'Table');
            $rows = [];
            if ($table !== null) {
                foreach ($table->childNodes as $rowNode) {
                    if (!$rowNode instanceof DOMElement || $rowNode->namespaceURI !== self::SPREADSHEET_NS || $rowNode->localName !== 'Row') {
                        continue;
                    }

                    $cells = [];
                    $nextColumn = 0;
                    foreach ($rowNode->childNodes as $cellNode) {
                        if (!$cellNode instanceof DOMElement || $cellNode->namespaceURI !== self::SPREADSHEET_NS || $cellNode->localName !== 'Cell') {
                            continue;
                        }

                        $cellIndex = $cellNode->getAttributeNS(self::SPREADSHEET_NS, 'Index');
                        $column = $cellIndex === '' ? $nextColumn : max(0, (int) $cellIndex - 1);
                        if ($column >= self::MAX_COLUMNS) {
                            throw new InvalidArgumentException('Satu lembar tidak boleh memiliki lebih dari 100 kolom.');
                        }

                        $data = self::firstChildElement($cellNode, self::SPREADSHEET_NS, 'Data');
                        $cells[$column] = $data?->textContent ?? '';
                        $nextColumn = $column + 1;
                    }

                    if ($cells !== []) {
                        $rows[] = self::expandSparseRow($cells);
                        self::checkRowLimit(++$rowTotal);
                    }
                }
            }

            $sheets[] = self::normalizeSheet(
                $worksheet->getAttributeNS(self::SPREADSHEET_NS, 'Name'),
                $rows,
                count($sheets) + 1
            );
        }

        if ($sheets === []) {
            throw new InvalidArgumentException('Workbook tidak memiliki lembar data.');
        }

        return $sheets;
    }

    /**
     * @return list<array{name:string, headers:list<string>, rows:list<list<string>>}>
     */
    private static function readXlsx(string $archive): array
    {
        $entries = self::zipEntries($archive);
        $totalXmlBytes = 0;
        $workbookXml = self::readZipEntry($archive, $entries, 'xl/workbook.xml', $totalXmlBytes);
        $relationshipsXml = self::readZipEntry($archive, $entries, 'xl/_rels/workbook.xml.rels', $totalXmlBytes);
        $workbook = self::loadXml($workbookXml, 'Workbook .xlsx');
        $relationships = self::loadXml($relationshipsXml, 'Relasi workbook .xlsx');

        $relationshipTargets = [];
        foreach ($relationships->getElementsByTagNameNS(self::PACKAGE_REL_NS, 'Relationship') as $relationship) {
            if ($relationship->getAttribute('TargetMode') === 'External') {
                continue;
            }

            $target = self::resolveWorksheetTarget($relationship->getAttribute('Target'));
            $relationshipTargets[$relationship->getAttribute('Id')] = $target;
        }

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $sharedStringsXml = self::readZipEntry($archive, $entries, 'xl/sharedStrings.xml', $totalXmlBytes);
            $sharedStringDocument = self::loadXml($sharedStringsXml, 'Shared strings .xlsx');
            foreach ($sharedStringDocument->getElementsByTagNameNS(self::XLSX_MAIN_NS, 'si') as $sharedString) {
                $sharedStrings[] = self::textFromElements($sharedString, self::XLSX_MAIN_NS, 't');
            }
        }

        $sheets = [];
        $rowTotal = 0;
        foreach ($workbook->getElementsByTagNameNS(self::XLSX_MAIN_NS, 'sheet') as $worksheet) {
            if (count($sheets) >= self::MAX_SHEETS) {
                throw new InvalidArgumentException('Workbook melebihi batas 20 lembar.');
            }

            $relationshipId = $worksheet->getAttributeNS(self::XLSX_REL_NS, 'id');
            $target = $relationshipTargets[$relationshipId] ?? null;
            if ($target === null || !isset($entries[$target])) {
                throw new InvalidArgumentException('Salah satu lembar workbook tidak dapat dibaca.');
            }

            $worksheetXml = self::readZipEntry($archive, $entries, $target, $totalXmlBytes);
            $worksheetDocument = self::loadXml($worksheetXml, 'Lembar .xlsx');
            $sheetData = $worksheetDocument->getElementsByTagNameNS(self::XLSX_MAIN_NS, 'sheetData')->item(0);
            $rows = [];
            if ($sheetData !== null) {
                foreach ($sheetData->childNodes as $rowNode) {
                    if (!$rowNode instanceof DOMElement || $rowNode->namespaceURI !== self::XLSX_MAIN_NS || $rowNode->localName !== 'row') {
                        continue;
                    }

                    $cells = [];
                    $nextColumn = 0;
                    foreach ($rowNode->childNodes as $cellNode) {
                        if (!$cellNode instanceof DOMElement || $cellNode->namespaceURI !== self::XLSX_MAIN_NS || $cellNode->localName !== 'c') {
                            continue;
                        }

                        $reference = $cellNode->getAttribute('r');
                        $column = $reference === '' ? $nextColumn : self::columnFromReference($reference);
                        if ($column >= self::MAX_COLUMNS) {
                            throw new InvalidArgumentException('Satu lembar tidak boleh memiliki lebih dari 100 kolom.');
                        }

                        $cells[$column] = self::xlsxCellValue($cellNode, $sharedStrings);
                        $nextColumn = $column + 1;
                    }

                    if ($cells !== []) {
                        $rows[] = self::expandSparseRow($cells);
                        self::checkRowLimit(++$rowTotal);
                    }
                }
            }

            $sheets[] = self::normalizeSheet($worksheet->getAttribute('name'), $rows, count($sheets) + 1);
        }

        if ($sheets === []) {
            throw new InvalidArgumentException('Workbook tidak memiliki lembar data.');
        }

        return $sheets;
    }

    private static function loadXml(string $xml, string $description): DOMDocument
    {
        if (preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $xml) === 1) {
            throw new InvalidArgumentException($description . ' mengandung deklarasi XML yang tidak diizinkan.');
        }

        $document = new DOMDocument();
        $document->resolveExternals = false;
        $document->substituteEntities = false;
        $previousErrorMode = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (!$loaded) {
            throw new InvalidArgumentException($description . ' bukan XML yang valid.');
        }

        return $document;
    }

    /**
     * @return array<string, array{method:int, flags:int, crc:int, compressed:int, size:int, offset:int}>
     */
    private static function zipEntries(string $archive): array
    {
        $archiveLength = strlen($archive);
        $tailLength = min($archiveLength, 65557);
        $tailStart = $archiveLength - $tailLength;
        $endRecordPosition = strrpos(substr($archive, $tailStart), "PK\x05\x06");
        if ($endRecordPosition === false) {
            throw new InvalidArgumentException('File .xlsx bukan workbook Excel yang valid.');
        }

        $endRecordOffset = $tailStart + $endRecordPosition;
        if ($endRecordOffset + 22 > $archiveLength) {
            throw new InvalidArgumentException('Struktur file .xlsx tidak lengkap.');
        }

        $diskNumber = self::readUInt16($archive, $endRecordOffset + 4);
        $centralDisk = self::readUInt16($archive, $endRecordOffset + 6);
        $diskEntries = self::readUInt16($archive, $endRecordOffset + 8);
        $entryCount = self::readUInt16($archive, $endRecordOffset + 10);
        $centralSize = self::readUInt32($archive, $endRecordOffset + 12);
        $centralOffset = self::readUInt32($archive, $endRecordOffset + 16);
        $commentLength = self::readUInt16($archive, $endRecordOffset + 20);

        if (
            $diskNumber !== 0
            || $centralDisk !== 0
            || $diskEntries !== $entryCount
            || $entryCount === 0
            || $entryCount === 65535
            || $entryCount > 1000
            || $centralOffset === 4294967295
            || $centralSize === 4294967295
            || $endRecordOffset + 22 + $commentLength !== $archiveLength
            || $centralOffset + $centralSize > $endRecordOffset
        ) {
            throw new InvalidArgumentException('Workbook .xlsx memakai struktur ZIP yang tidak didukung atau rusak.');
        }

        $entries = [];
        $cursor = $centralOffset;
        for ($entryNumber = 0; $entryNumber < $entryCount; $entryNumber++) {
            if ($cursor + 46 > $archiveLength || substr($archive, $cursor, 4) !== "PK\x01\x02") {
                throw new InvalidArgumentException('Daftar isi file .xlsx rusak.');
            }

            $flags = self::readUInt16($archive, $cursor + 8);
            $method = self::readUInt16($archive, $cursor + 10);
            $crc = self::readUInt32($archive, $cursor + 16);
            $compressedSize = self::readUInt32($archive, $cursor + 20);
            $uncompressedSize = self::readUInt32($archive, $cursor + 24);
            $nameLength = self::readUInt16($archive, $cursor + 28);
            $extraLength = self::readUInt16($archive, $cursor + 30);
            $entryCommentLength = self::readUInt16($archive, $cursor + 32);
            $diskStart = self::readUInt16($archive, $cursor + 34);
            $localOffset = self::readUInt32($archive, $cursor + 42);
            $recordLength = 46 + $nameLength + $extraLength + $entryCommentLength;

            if (
                $diskStart !== 0
                || $cursor + $recordLength > $archiveLength
                || $compressedSize === 4294967295
                || $uncompressedSize === 4294967295
                || $localOffset === 4294967295
            ) {
                throw new InvalidArgumentException('Workbook .xlsx memakai entri ZIP yang tidak didukung atau rusak.');
            }

            $name = substr($archive, $cursor + 46, $nameLength);
            if ($name === '' || str_contains($name, "\0")) {
                throw new InvalidArgumentException('Nama bagian dalam workbook .xlsx tidak valid.');
            }
            if (isset($entries[$name])) {
                throw new InvalidArgumentException('Workbook .xlsx memiliki nama bagian yang duplikat.');
            }

            $entries[$name] = [
                'method' => $method,
                'flags' => $flags,
                'crc' => $crc,
                'compressed' => $compressedSize,
                'size' => $uncompressedSize,
                'offset' => $localOffset,
            ];
            $cursor += $recordLength;
        }

        if ($cursor !== $centralOffset + $centralSize) {
            throw new InvalidArgumentException('Daftar isi file .xlsx tidak konsisten.');
        }

        return $entries;
    }

    /**
     * @param array<string, array{method:int, flags:int, crc:int, compressed:int, size:int, offset:int}> $entries
     */
    private static function readZipEntry(
        string $archive,
        array $entries,
        string $name,
        int &$totalXmlBytes
    ): string {
        $entry = $entries[$name] ?? null;
        if ($entry === null) {
            throw new InvalidArgumentException('Workbook .xlsx tidak memiliki bagian ' . $name . '.');
        }
        if (
            ($entry['flags'] & 1) !== 0
            || !in_array($entry['method'], [0, 8], true)
            || $entry['size'] > self::MAX_ARCHIVE_XML_BYTES
            || $totalXmlBytes + $entry['size'] > self::MAX_ARCHIVE_XML_BYTES
        ) {
            throw new InvalidArgumentException('Workbook .xlsx berisi bagian terenkripsi, terlalu besar, atau memakai kompresi yang tidak didukung.');
        }

        $offset = $entry['offset'];
        if ($offset + 30 > strlen($archive) || substr($archive, $offset, 4) !== "PK\x03\x04") {
            throw new InvalidArgumentException('Bagian workbook .xlsx tidak lengkap.');
        }

        $localNameLength = self::readUInt16($archive, $offset + 26);
        $localExtraLength = self::readUInt16($archive, $offset + 28);
        $dataOffset = $offset + 30 + $localNameLength + $localExtraLength;
        if ($dataOffset + $entry['compressed'] > strlen($archive)) {
            throw new InvalidArgumentException('Isi bagian workbook .xlsx tidak lengkap.');
        }

        $compressedData = substr($archive, $dataOffset, $entry['compressed']);
        if ($entry['method'] === 0) {
            $data = $compressedData;
        } else {
            $data = @gzinflate($compressedData, max(1, $entry['size']));
        }

        if (
            $data === false
            || strlen($data) !== $entry['size']
            || sprintf('%u', crc32($data)) !== sprintf('%u', $entry['crc'])
        ) {
            throw new InvalidArgumentException('Isi bagian workbook .xlsx gagal diverifikasi.');
        }

        $totalXmlBytes += strlen($data);
        return $data;
    }

    private static function resolveWorksheetTarget(string $target): string
    {
        if (str_starts_with($target, '/')) {
            $target = ltrim($target, '/');
            if (!str_starts_with($target, 'xl/')) {
                throw new InvalidArgumentException('Referensi lembar workbook .xlsx tidak valid.');
            }
        } else {
            $target = 'xl/' . $target;
        }

        if (preg_match('#^xl/(?:worksheets/[A-Za-z0-9._-]+\.xml|sharedStrings\.xml)$#D', $target) !== 1) {
            throw new InvalidArgumentException('Referensi lembar workbook .xlsx tidak didukung.');
        }

        return $target;
    }

    /**
     * @param list<string> $sharedStrings
     */
    private static function xlsxCellValue(DOMElement $cell, array $sharedStrings): string
    {
        $type = $cell->getAttribute('t');
        if ($type === 'inlineStr') {
            $inlineString = self::firstChildElement($cell, self::XLSX_MAIN_NS, 'is');
            return $inlineString === null
                ? ''
                : self::textFromElements($inlineString, self::XLSX_MAIN_NS, 't');
        }

        $value = self::firstChildElement($cell, self::XLSX_MAIN_NS, 'v')?->textContent ?? '';
        if ($type === 's') {
            if ($value === '' || !ctype_digit($value) || !array_key_exists((int) $value, $sharedStrings)) {
                throw new InvalidArgumentException('Workbook .xlsx memiliki referensi teks yang tidak valid.');
            }
            return $sharedStrings[(int) $value];
        }
        if ($type === 'b') {
            return $value === '1' ? 'TRUE' : 'FALSE';
        }

        return $value;
    }

    private static function columnFromReference(string $reference): int
    {
        if (preg_match('/^([A-Z]+)\d+$/i', $reference, $matches) !== 1) {
            throw new InvalidArgumentException('Workbook .xlsx memiliki alamat sel yang tidak valid.');
        }

        $column = 0;
        foreach (str_split(strtoupper($matches[1])) as $letter) {
            $column = ($column * 26) + ord($letter) - 64;
            if ($column > self::MAX_COLUMNS) {
                throw new InvalidArgumentException('Satu lembar tidak boleh memiliki lebih dari 100 kolom.');
            }
        }

        return $column - 1;
    }

    /**
     * @param array<int, string> $cells
     * @return list<string>
     */
    private static function expandSparseRow(array $cells): array
    {
        if ($cells === []) {
            return [];
        }

        $lastColumn = max(array_keys($cells));
        if ($lastColumn >= self::MAX_COLUMNS) {
            throw new InvalidArgumentException('Satu lembar tidak boleh memiliki lebih dari 100 kolom.');
        }

        $row = [];
        for ($column = 0; $column <= $lastColumn; $column++) {
            $row[] = (string) ($cells[$column] ?? '');
        }

        return $row;
    }

    /**
     * @param list<list<string>> $rows
     * @return array{name:string, headers:list<string>, rows:list<list<string>>}
     */
    private static function normalizeSheet(string $name, array $rows, int $sheetNumber): array
    {
        $columnCount = 0;
        foreach ($rows as $row) {
            $columnCount = max($columnCount, count($row));
        }

        $rawHeaders = $rows[0] ?? [];
        $headers = [];
        $headerOccurrences = [];
        for ($column = 0; $column < $columnCount; $column++) {
            $label = trim((string) ($rawHeaders[$column] ?? ''));
            if ($label === '') {
                $label = 'Kolom ' . ($column + 1);
            }

            $headerOccurrences[$label] = ($headerOccurrences[$label] ?? 0) + 1;
            if ($headerOccurrences[$label] > 1) {
                $label .= ' (' . $headerOccurrences[$label] . ')';
            }
            $headers[] = $label;
        }

        $dataRows = [];
        foreach (array_slice($rows, 1) as $row) {
            if (count(array_filter($row, static fn (string $value): bool => trim($value) !== '')) === 0) {
                continue;
            }

            $normalizedRow = [];
            for ($column = 0; $column < $columnCount; $column++) {
                $normalizedRow[] = (string) ($row[$column] ?? '');
            }
            $dataRows[] = $normalizedRow;
        }

        return [
            'name' => $name === '' ? 'Lembar ' . $sheetNumber : $name,
            'headers' => $headers,
            'rows' => $dataRows,
        ];
    }

    private static function textFromElements(DOMNode $parent, string $namespace, string $localName): string
    {
        $text = '';
        if ($parent instanceof DOMElement && $parent->namespaceURI === $namespace && $parent->localName === $localName) {
            return $parent->textContent;
        }

        foreach ($parent->childNodes as $child) {
            $text .= self::textFromElements($child, $namespace, $localName);
        }

        return $text;
    }

    private static function firstChildElement(DOMNode $parent, string $namespace, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if (
                $child instanceof DOMElement
                && $child->namespaceURI === $namespace
                && $child->localName === $localName
            ) {
                return $child;
            }
        }

        return null;
    }

    private static function readUInt16(string $data, int $offset): int
    {
        if ($offset < 0 || $offset + 2 > strlen($data)) {
            throw new InvalidArgumentException('Struktur workbook tidak lengkap.');
        }

        return unpack('vvalue', substr($data, $offset, 2))['value'];
    }

    private static function readUInt32(string $data, int $offset): int
    {
        if ($offset < 0 || $offset + 4 > strlen($data)) {
            throw new InvalidArgumentException('Struktur workbook tidak lengkap.');
        }

        return unpack('Vvalue', substr($data, $offset, 4))['value'];
    }

    private static function checkRowLimit(int $rowCount): void
    {
        if ($rowCount > self::MAX_TOTAL_ROWS) {
            throw new InvalidArgumentException('Workbook melebihi batas pratinjau 5.000 baris.');
        }
    }
}
