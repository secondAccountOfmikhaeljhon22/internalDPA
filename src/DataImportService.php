<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;
use PDO;

final class DataImportService
{
    /**
     * @param list<string> $headers
     */
    public static function matchesHeaders(string $type, array $headers): bool
    {
        $columns = self::columnIndexes($type, $headers);
        if ($type === 'bmd') {
            return isset($columns['kode_bmd'], $columns['nama_barang'], $columns['pemda_id'], $columns['tahun'])
                && (isset($columns['bidang_id']) || isset($columns['bidang']));
        }
        if ($type === 'dpa') {
            return isset($columns['kode'], $columns['nama'], $columns['tahun'], $columns['anggaran'])
                && (isset($columns['bidang_id']) || isset($columns['bidang']));
        }

        return false;
    }

    /**
     * @param list<string> $headers
     * @param list<list<string>> $sourceRows
     * @return list<array<string, int|float|string|null>>
     */
    public static function prepare(PDO $pdo, string $type, array $headers, array $sourceRows): array
    {
        if (!in_array($type, ['bmd', 'dpa'], true) || !self::matchesHeaders($type, $headers)) {
            throw new InvalidArgumentException('Kolom pada lembar tidak sesuai dengan jenis data yang dipilih.');
        }
        if ($sourceRows === []) {
            throw new InvalidArgumentException('Lembar tidak memiliki baris data untuk disimpan.');
        }

        $indexes = self::columnIndexes($type, $headers);
        $departments = self::loadDepartments($pdo);
        $preparedRows = [];
        $errors = [];
        $seenCodes = [];

        foreach ($sourceRows as $index => $sourceRow) {
            $rowNumber = $index + 2;
            $values = [];
            foreach ($indexes as $column => $columnIndex) {
                $values[$column] = trim((string) ($sourceRow[$columnIndex] ?? ''));
            }

            if ($type === 'bmd') {
                $row = self::prepareBmdRow($values, $departments, $rowNumber, $errors);
                $code = (string) ($row['kode_bmd'] ?? '');
            } else {
                $row = self::prepareDpaRow($values, $departments, $rowNumber, $errors);
                $code = (string) ($row['kode'] ?? '');
            }

            if ($code !== '') {
                $codeKey = mb_strtolower($code, 'UTF-8');
                if (isset($seenCodes[$codeKey])) {
                    $errors[] = 'Baris ' . $rowNumber . ': kode ' . $code . ' duplikat di dalam file.';
                } else {
                    $seenCodes[$codeKey] = true;
                }
            }

            if ($row !== []) {
                $row['_row'] = $rowNumber;
                $preparedRows[] = $row;
            }
        }

        if ($errors === []) {
            $errors = self::findExistingCodeConflicts($pdo, $type, $preparedRows);
        }
        if ($errors !== []) {
            throw new InvalidArgumentException(implode("\n", array_slice($errors, 0, 30)));
        }

        return $preparedRows;
    }

    /**
     * @param list<array<string, int|float|string|null>> $rows
     */
    public static function insert(PDO $pdo, string $type, array $rows, int $createdBy): int
    {
        if (!in_array($type, ['bmd', 'dpa'], true) || $rows === []) {
            throw new InvalidArgumentException('Tidak ada data valid untuk disimpan.');
        }
        if ($type === 'dpa' && $createdBy <= 0) {
            throw new InvalidArgumentException('Akun pembuat data DPA tidak valid.');
        }

        $pdo->beginTransaction();
        try {
            $errors = self::findExistingCodeConflicts($pdo, $type, $rows);
            if ($errors !== []) {
                throw new InvalidArgumentException(implode("\n", array_slice($errors, 0, 30)));
            }
            self::assertDepartmentsStillExist($pdo, $rows);

            if ($type === 'bmd') {
                $statement = $pdo->prepare(
                    'INSERT INTO BMD
                        (pemda_id, kode_bmd, nama_barang, tahun, merk, bahan, nomor,
                         lokasi, nilai_pembelian, keterangan, bidang_id, pengguna)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($rows as $row) {
                    $statement->execute([
                        $row['pemda_id'],
                        $row['kode_bmd'],
                        $row['nama_barang'],
                        $row['tahun'],
                        $row['merk'],
                        $row['bahan'],
                        $row['nomor'],
                        $row['lokasi'],
                        $row['nilai_pembelian'],
                        $row['keterangan'],
                        $row['bidang_id'],
                        $row['pengguna'],
                    ]);
                }
            } else {
                $statement = $pdo->prepare(
                    "INSERT INTO dpa (kode, nama, tahun, bidang_id, anggaran, status, created_by)
                     VALUES (?, ?, ?, ?, ?, 'draft', ?)"
                );
                foreach ($rows as $row) {
                    $statement->execute([
                        $row['kode'],
                        $row['nama'],
                        $row['tahun'],
                        $row['bidang_id'],
                        $row['anggaran'],
                        $createdBy,
                    ]);
                }
            }

            $pdo->commit();
            return count($rows);
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }

    /**
     * @return list<array{key:string, label:string}>
     */
    public static function displayColumns(string $type): array
    {
        if ($type === 'bmd') {
            return [
                ['key' => 'pemda_id', 'label' => 'Kode PEMDA'],
                ['key' => 'kode_bmd', 'label' => 'Kode BMD'],
                ['key' => 'nama_barang', 'label' => 'Nama Barang'],
                ['key' => 'tahun', 'label' => 'Tahun'],
                ['key' => 'bidang_nama', 'label' => 'Bidang'],
                ['key' => 'merk', 'label' => 'Merek'],
                ['key' => 'bahan', 'label' => 'Bahan'],
                ['key' => 'nomor', 'label' => 'Nomor'],
                ['key' => 'lokasi', 'label' => 'Lokasi'],
                ['key' => 'nilai_pembelian', 'label' => 'Nilai Pembelian'],
                ['key' => 'keterangan', 'label' => 'Keterangan'],
                ['key' => 'pengguna', 'label' => 'Pengguna'],
            ];
        }
        if ($type === 'dpa') {
            return [
                ['key' => 'kode', 'label' => 'Kode DPA'],
                ['key' => 'nama', 'label' => 'Nama / Kegiatan'],
                ['key' => 'tahun', 'label' => 'Tahun'],
                ['key' => 'bidang_nama', 'label' => 'Bidang'],
                ['key' => 'anggaran', 'label' => 'Anggaran'],
            ];
        }

        throw new InvalidArgumentException('Jenis data tidak didukung.');
    }

    /**
     * @param list<string> $headers
     * @return array<string, int>
     */
    private static function columnIndexes(string $type, array $headers): array
    {
        $aliases = self::columnAliases($type);
        $indexes = [];

        foreach ($aliases as $column => $names) {
            foreach ($headers as $index => $header) {
                if (in_array(self::normalizeHeader($header), $names, true)) {
                    $indexes[$column] = $index;
                    break;
                }
            }
        }

        return $indexes;
    }

    /**
     * @return array<string, list<string>>
     */
    private static function columnAliases(string $type): array
    {
        if ($type === 'bmd') {
            return [
                'pemda_id' => ['pemda_id', 'kode_pemda'],
                'kode_bmd' => ['kode_bmd'],
                'nama_barang' => ['nama_barang'],
                'tahun' => ['tahun'],
                'bidang_id' => ['bidang_id', 'id_bidang'],
                'bidang' => ['bidang', 'nama_bidang'],
                'merk' => ['merk', 'merek'],
                'bahan' => ['bahan'],
                'nomor' => ['nomor'],
                'lokasi' => ['lokasi'],
                'nilai_pembelian' => ['nilai_pembelian'],
                'keterangan' => ['keterangan'],
                'pengguna' => ['pengguna'],
            ];
        }
        if ($type === 'dpa') {
            return [
                'kode' => ['kode', 'kode_dpa'],
                'nama' => ['nama', 'nama_kegiatan', 'nama_dpa'],
                'tahun' => ['tahun'],
                'bidang_id' => ['bidang_id', 'id_bidang'],
                'bidang' => ['bidang', 'nama_bidang'],
                'anggaran' => ['anggaran'],
            ];
        }

        throw new InvalidArgumentException('Jenis data tidak didukung.');
    }

    private static function normalizeHeader(string $header): string
    {
        $header = str_replace("\xEF\xBB\xBF", '', trim($header));
        $normalized = preg_replace('/[^a-z0-9]+/i', '_', strtolower($header));
        return trim((string) $normalized, '_');
    }

    /**
     * @return array{ids:array<string, array{id:int, nama:string}>, names:array<string, list<array{id:int, nama:string}>>}
     */
    private static function loadDepartments(PDO $pdo): array
    {
        $ids = [];
        $names = [];
        foreach ($pdo->query('SELECT id, nama FROM bidang ORDER BY id')->fetchAll() as $department) {
            $value = [
                'id' => (int) $department['id'],
                'nama' => (string) $department['nama'],
            ];
            $ids[(string) $value['id']] = $value;
            $nameKey = mb_strtolower($value['nama'], 'UTF-8');
            $names[$nameKey][] = $value;
        }

        return ['ids' => $ids, 'names' => $names];
    }

    /**
     * @param array<string, string> $values
     * @param array{ids:array<string, array{id:int, nama:string}>, names:array<string, list<array{id:int, nama:string}>>} $departments
     * @param list<string> $errors
     * @return array<string, int|float|string|null>
     */
    private static function prepareBmdRow(array $values, array $departments, int $rowNumber, array &$errors): array
    {
        $row = [];
        $code = $values['kode_bmd'] ?? '';
        $name = $values['nama_barang'] ?? '';
        $pemdaId = $values['pemda_id'] ?? '';
        $year = $values['tahun'] ?? '';

        self::requiredText($code, 100, 'Kode BMD', $rowNumber, $errors);
        self::requiredText($name, 200, 'Nama Barang', $rowNumber, $errors);
        if ($pemdaId === '' || !ctype_digit($pemdaId) || strlen($pemdaId) > 30) {
            $errors[] = 'Baris ' . $rowNumber . ': Kode PEMDA wajib berupa angka dengan panjang maksimal 30 digit.';
        }
        if (!ctype_digit($year) || (int) $year < 1900 || (int) $year > 2100) {
            $errors[] = 'Baris ' . $rowNumber . ': Tahun BMD harus 4 digit antara 1900 dan 2100.';
        }

        $department = self::resolveDepartment($values, $departments, $rowNumber, $errors);
        $optionalText = [
            'merk' => ['Merek', 100],
            'bahan' => ['Bahan', 50],
            'lokasi' => ['Lokasi', 255],
            'keterangan' => ['Keterangan', 150],
            'pengguna' => ['Pengguna', 150],
        ];
        $optional = [];
        foreach ($optionalText as $key => [$label, $maximum]) {
            $value = $values[$key] ?? '';
            if (mb_strlen($value, 'UTF-8') > $maximum) {
                $errors[] = 'Baris ' . $rowNumber . ': ' . $label . ' maksimal ' . $maximum . ' karakter.';
            }
            $optional[$key] = $value;
        }

        $number = $values['nomor'] ?? '';
        if ($number === '') {
            $number = '0';
        }
        if (!ctype_digit($number) || (float) $number > 2147483647) {
            $errors[] = 'Baris ' . $rowNumber . ': Nomor harus bilangan bulat antara 0 dan 2147483647.';
        }

        $amount = self::parseAmount($values['nilai_pembelian'] ?? '', 'Nilai Pembelian', $rowNumber, $errors);
        if ($code !== '' && $name !== '' && $pemdaId !== '' && ctype_digit($year) && $department !== null) {
            $row = [
                'pemda_id' => $pemdaId,
                'kode_bmd' => $code,
                'nama_barang' => $name,
                'tahun' => (int) $year,
                'merk' => $optional['merk'],
                'bahan' => $optional['bahan'],
                'nomor' => ctype_digit($number) ? (int) $number : 0,
                'lokasi' => $optional['lokasi'] === '' ? null : $optional['lokasi'],
                'nilai_pembelian' => $amount,
                'keterangan' => $optional['keterangan'],
                'bidang_id' => $department['id'],
                'bidang_nama' => $department['nama'],
                'pengguna' => $optional['pengguna'],
            ];
        }

        return $row;
    }

    /**
     * @param array<string, string> $values
     * @param array{ids:array<string, array{id:int, nama:string}>, names:array<string, list<array{id:int, nama:string}>>} $departments
     * @param list<string> $errors
     * @return array<string, int|float|string|null>
     */
    private static function prepareDpaRow(array $values, array $departments, int $rowNumber, array &$errors): array
    {
        $code = $values['kode'] ?? '';
        $name = $values['nama'] ?? '';
        $year = $values['tahun'] ?? '';
        self::requiredText($code, 50, 'Kode DPA', $rowNumber, $errors);
        self::requiredText($name, 255, 'Nama / Kegiatan', $rowNumber, $errors);

        if (!ctype_digit($year) || (int) $year < 2000 || (int) $year > 2100) {
            $errors[] = 'Baris ' . $rowNumber . ': Tahun DPA harus 4 digit antara 2000 dan 2100.';
        }

        $department = self::resolveDepartment($values, $departments, $rowNumber, $errors);
        $amount = self::parseAmount($values['anggaran'] ?? '', 'Anggaran', $rowNumber, $errors);

        if ($code !== '' && $name !== '' && ctype_digit($year) && $department !== null) {
            return [
                'kode' => $code,
                'nama' => $name,
                'tahun' => (int) $year,
                'bidang_id' => $department['id'],
                'bidang_nama' => $department['nama'],
                'anggaran' => $amount,
            ];
        }

        return [];
    }

    /**
     * @param array<string, string> $values
     * @param array{ids:array<string, array{id:int, nama:string}>, names:array<string, list<array{id:int, nama:string}>> $departments
     * @param list<string> $errors
     * @return array{id:int, nama:string}|null
     */
    private static function resolveDepartment(array $values, array $departments, int $rowNumber, array &$errors): ?array
    {
        $id = $values['bidang_id'] ?? '';
        if ($id !== '') {
            if (!ctype_digit($id) || (int) $id <= 0) {
                $errors[] = 'Baris ' . $rowNumber . ': ID Bidang harus berupa angka positif.';
                return null;
            }

            $department = $departments['ids'][$id] ?? null;
            if ($department === null) {
                $errors[] = 'Baris ' . $rowNumber . ': ID Bidang ' . $id . ' tidak ditemukan.';
            }
            return $department;
        }

        $name = trim($values['bidang'] ?? '');
        if ($name === '') {
            $errors[] = 'Baris ' . $rowNumber . ': Bidang wajib diisi.';
            return null;
        }

        $matches = $departments['names'][mb_strtolower($name, 'UTF-8')] ?? [];
        if (count($matches) !== 1) {
            $errors[] = count($matches) === 0
                ? 'Baris ' . $rowNumber . ': Bidang "' . $name . '" tidak ditemukan.'
                : 'Baris ' . $rowNumber . ': Nama bidang "' . $name . '" tidak unik; gunakan kolom bidang_id.';
            return null;
        }

        return $matches[0];
    }

    /**
     * @param list<string> $errors
     */
    private static function requiredText(
        string $value,
        int $maximum,
        string $label,
        int $rowNumber,
        array &$errors
    ): void {
        if ($value === '') {
            $errors[] = 'Baris ' . $rowNumber . ': ' . $label . ' wajib diisi.';
        } elseif (mb_strlen($value, 'UTF-8') > $maximum) {
            $errors[] = 'Baris ' . $rowNumber . ': ' . $label . ' maksimal ' . $maximum . ' karakter.';
        }
    }

    /**
     * @param list<string> $errors
     */
    private static function parseAmount(string $value, string $label, int $rowNumber, array &$errors): string
    {
        if ($value === '') {
            return '0.00';
        }

        if (substr_count($value, ',') === 1 && !str_contains($value, '.')) {
            $value = str_replace(',', '.', $value);
        }
        if (preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $value) !== 1) {
            $errors[] = 'Baris ' . $rowNumber . ': ' . $label . ' harus angka tidak negatif dengan maksimal 2 angka desimal.';
            return '0.00';
        }

        if (!str_contains($value, '.')) {
            return $value . '.00';
        }

        [$whole, $fraction] = explode('.', $value, 2);
        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    /**
     * @param list<array<string, int|float|string|null>> $rows
     * @return list<string>
     */
    private static function findExistingCodeConflicts(PDO $pdo, string $type, array $rows): array
    {
        if ($rows === []) {
            return ['Tidak ada baris data untuk diperiksa.'];
        }

        $codeField = $type === 'bmd' ? 'kode_bmd' : 'kode';
        $codes = [];
        foreach ($rows as $row) {
            $codes[] = (string) $row[$codeField];
        }
        $placeholders = implode(', ', array_fill(0, count($codes), '?'));

        $bmdStatement = $pdo->prepare('SELECT kode_bmd FROM BMD WHERE kode_bmd IN (' . $placeholders . ')');
        $bmdStatement->execute($codes);
        $existingBmd = [];
        foreach ($bmdStatement->fetchAll(PDO::FETCH_COLUMN) as $existingCode) {
            $existingBmd[mb_strtolower((string) $existingCode, 'UTF-8')] = true;
        }

        $dpaStatement = $pdo->prepare('SELECT kode FROM dpa WHERE kode IN (' . $placeholders . ')');
        $dpaStatement->execute($codes);
        $existingDpa = [];
        foreach ($dpaStatement->fetchAll(PDO::FETCH_COLUMN) as $existingCode) {
            $existingDpa[mb_strtolower((string) $existingCode, 'UTF-8')] = true;
        }

        $errors = [];
        foreach ($rows as $row) {
            $code = (string) $row[$codeField];
            $codeKey = mb_strtolower($code, 'UTF-8');
            if (isset($existingBmd[$codeKey]) || isset($existingDpa[$codeKey])) {
                $errors[] = 'Baris ' . (int) $row['_row'] . ': kode "' . $code . '" sudah digunakan pada Master BMD atau DPA.';
            }
        }

        return $errors;
    }

    /**
     * @param list<array<string, int|float|string|null>> $rows
     */
    private static function assertDepartmentsStillExist(PDO $pdo, array $rows): void
    {
        $departmentIds = array_values(array_unique(array_map(
            static fn (array $row): int => (int) $row['bidang_id'],
            $rows
        )));
        $placeholders = implode(', ', array_fill(0, count($departmentIds), '?'));
        $statement = $pdo->prepare('SELECT id FROM bidang WHERE id IN (' . $placeholders . ')');
        $statement->execute($departmentIds);
        $existingIds = array_fill_keys(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)), true);

        foreach ($departmentIds as $departmentId) {
            if (!isset($existingIds[(string) $departmentId])) {
                throw new InvalidArgumentException('Bidang ID ' . $departmentId . ' tidak lagi tersedia. Silakan unggah ulang file.');
            }
        }
    }
}
