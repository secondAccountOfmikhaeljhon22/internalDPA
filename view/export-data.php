<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');

$datasets = [
    'bidang' => [
        'name' => 'Bidang',
        'count' => 'SELECT COUNT(*) FROM bidang',
        'date_column' => 'created_at',
        'query' => 'SELECT id, nama, created_at, updated_at
                    FROM bidang
                    ORDER BY id',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'Number'],
            ['key' => 'nama', 'label' => 'Nama Bidang'],
            ['key' => 'created_at', 'label' => 'Dibuat Pada'],
            ['key' => 'updated_at', 'label' => 'Diperbarui Pada'],
        ],
    ],
    'dpa' => [
        'name' => 'Master DPA',
        'count' => 'SELECT COUNT(*) FROM dpa d',
        'date_column' => 'd.created_at',
        'query' => 'SELECT d.id, d.kode, d.nama, d.tahun, d.bidang_id,
                           b.nama AS nama_bidang, d.anggaran, d.status, d.created_by,
                           d.created_at, d.updated_at
                    FROM dpa d
                    LEFT JOIN bidang b ON b.id = d.bidang_id
                    ORDER BY d.id DESC',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'Number'],
            ['key' => 'kode', 'label' => 'Kode DPA'],
            ['key' => 'nama', 'label' => 'Nama / Kegiatan'],
            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'Number'],
            ['key' => 'bidang_id', 'label' => 'ID Bidang', 'type' => 'Number'],
            ['key' => 'nama_bidang', 'label' => 'Bidang'],
            ['key' => 'anggaran', 'label' => 'Anggaran', 'type' => 'Number'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'created_by', 'label' => 'ID Pembuat', 'type' => 'Number'],
            ['key' => 'created_at', 'label' => 'Dibuat Pada'],
            ['key' => 'updated_at', 'label' => 'Diperbarui Pada'],
        ],
    ],
    'bmd' => [
        'name' => 'Master BMD',
        'count' => 'SELECT COUNT(*) FROM BMD',
        'query' => 'SELECT m.id, m.pemda_id, m.kode_bmd, m.nama_barang, m.tahun,
                           m.merk, m.bahan, m.nomor, m.lokasi, m.nilai_pembelian,
                           m.keterangan, m.bidang_id, b.nama AS nama_bidang, m.pengguna
                    FROM BMD m
                    LEFT JOIN bidang b ON b.id = m.bidang_id
                    ORDER BY m.id DESC',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'Number'],
            ['key' => 'pemda_id', 'label' => 'Kode PEMDA'],
            ['key' => 'kode_bmd', 'label' => 'Kode BMD'],
            ['key' => 'nama_barang', 'label' => 'Nama Barang'],
            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'Number'],
            ['key' => 'merk', 'label' => 'Merek'],
            ['key' => 'bahan', 'label' => 'Bahan'],
            ['key' => 'nomor', 'label' => 'Nomor', 'type' => 'Number'],
            ['key' => 'lokasi', 'label' => 'Lokasi'],
            ['key' => 'nilai_pembelian', 'label' => 'Nilai Pembelian', 'type' => 'Number'],
            ['key' => 'keterangan', 'label' => 'Keterangan'],
            ['key' => 'bidang_id', 'label' => 'ID Bidang', 'type' => 'Number'],
            ['key' => 'nama_bidang', 'label' => 'Bidang'],
            ['key' => 'pengguna', 'label' => 'Pengguna'],
        ],
    ],
    'realisasi' => [
        'name' => 'Realisasi',
        'count' => 'SELECT COUNT(*) FROM bmd_realisasi r',
        'date_column' => 'r.created_at',
        'query' => 'SELECT r.id, r.bmd_id, m.kode_bmd, m.nama_barang, r.pengajuan_id,
                           p.nomor AS nomor_pengajuan, r.bidang_id,
                           b.nama AS nama_bidang, r.kegiatan, r.sub_kegiatan, r.tahun,
                           r.anggaran, r.realisasi, r.created_by, r.created_at, r.updated_at
                    FROM bmd_realisasi r
                    JOIN BMD m ON m.id = r.bmd_id
                    JOIN bidang b ON b.id = r.bidang_id
                    LEFT JOIN pengajuan p ON p.id = r.pengajuan_id
                    ORDER BY r.id DESC',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'Number'],
            ['key' => 'bmd_id', 'label' => 'ID BMD', 'type' => 'Number'],
            ['key' => 'pengajuan_id', 'label' => 'ID Pengajuan', 'type' => 'Number'],
            ['key' => 'nomor_pengajuan', 'label' => 'Nomor Pengajuan'],
            ['key' => 'kode_bmd', 'label' => 'Kode BMD'],
            ['key' => 'nama_barang', 'label' => 'Nama Barang'],
            ['key' => 'bidang_id', 'label' => 'ID Bidang', 'type' => 'Number'],
            ['key' => 'nama_bidang', 'label' => 'Bidang'],
            ['key' => 'kegiatan', 'label' => 'Kegiatan'],
            ['key' => 'sub_kegiatan', 'label' => 'Sub-kegiatan'],
            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'Number'],
            ['key' => 'anggaran', 'label' => 'Anggaran', 'type' => 'Number'],
            ['key' => 'realisasi', 'label' => 'Realisasi', 'type' => 'Number'],
            ['key' => 'created_by', 'label' => 'ID Pembuat', 'type' => 'Number'],
            ['key' => 'created_at', 'label' => 'Dibuat Pada'],
            ['key' => 'updated_at', 'label' => 'Diperbarui Pada'],
        ],
    ],
    'pengajuan' => [
        'name' => 'Pengajuan',
        'count' => 'SELECT COUNT(*) FROM pengajuan p',
        'date_column' => 'p.created_at',
        'query' => 'SELECT p.id, p.nomor, p.jenis, p.ref_id, p.bidang_id,
                           b.nama AS nama_bidang, p.submitted_by, u.nama AS nama_pengaju,
                           p.status, p.keterangan,
                           p.created_at, p.updated_at
                    FROM pengajuan p
                    JOIN bidang b ON b.id = p.bidang_id
                    JOIN users u ON u.id = p.submitted_by
                    ORDER BY p.id DESC',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'Number'],
            ['key' => 'nomor', 'label' => 'Nomor Pengajuan'],
            ['key' => 'jenis', 'label' => 'Jenis'],
            ['key' => 'ref_id', 'label' => 'ID Referensi', 'type' => 'Number'],
            ['key' => 'bidang_id', 'label' => 'ID Bidang', 'type' => 'Number'],
            ['key' => 'nama_bidang', 'label' => 'Bidang'],
            ['key' => 'submitted_by', 'label' => 'ID Pengaju', 'type' => 'Number'],
            ['key' => 'nama_pengaju', 'label' => 'Diajukan Oleh'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'keterangan', 'label' => 'Keterangan'],
            ['key' => 'created_at', 'label' => 'Dibuat Pada'],
            ['key' => 'updated_at', 'label' => 'Diperbarui Pada'],
        ],
    ],
    'persetujuan' => [
        'name' => 'Persetujuan',
        'count' => 'SELECT COUNT(*) FROM persetujuan a',
        'date_column' => 'a.decided_at',
        'query' => 'SELECT a.id, a.pengajuan_id, p.nomor AS nomor_pengajuan, a.tahap,
                           a.keputusan, a.approver_id, u.nama AS nama_penyetuju,
                           a.catatan, a.decided_at
                    FROM persetujuan a
                    JOIN pengajuan p ON p.id = a.pengajuan_id
                    JOIN users u ON u.id = a.approver_id
                    ORDER BY a.id DESC',
        'columns' => [
            ['key' => 'id', 'label' => 'ID', 'type' => 'Number'],
            ['key' => 'pengajuan_id', 'label' => 'ID Pengajuan', 'type' => 'Number'],
            ['key' => 'nomor_pengajuan', 'label' => 'Nomor Pengajuan'],
            ['key' => 'tahap', 'label' => 'Tahap'],
            ['key' => 'keputusan', 'label' => 'Keputusan'],
            ['key' => 'approver_id', 'label' => 'ID Penyetuju', 'type' => 'Number'],
            ['key' => 'nama_penyetuju', 'label' => 'Penyetuju'],
            ['key' => 'catatan', 'label' => 'Catatan'],
            ['key' => 'decided_at', 'label' => 'Diputuskan Pada'],
        ],
    ],
    'alur_pengajuan' => [
        'name' => 'Alur Pengajuan Disetujui',
        'count' => "SELECT COUNT(*)
                    FROM pengajuan p
                    JOIN persetujuan approval_acceptor
                      ON approval_acceptor.pengajuan_id = p.id
                     AND approval_acceptor.tahap = 'acceptor'
                     AND approval_acceptor.keputusan = 'setuju'
                    WHERE p.status = 'disetujui'",
        'date_column' => 'approval_acceptor.decided_at',
        'query' => "SELECT p.nomor AS nomor_pengajuan, p.jenis,
                           b.nama AS nama_bidang, submitter.nama AS nama_pengaju,
                           p.created_at AS tanggal_pengajuan, p.status, p.keterangan,
                           COALESCE(
                               NULLIF(CONCAT_WS(' — ', m.kode_bmd, m.nama_barang), ''),
                               NULLIF(CONCAT_WS(' — ', d.kode, d.nama), ''),
                               '-'
                           ) AS objek,
                           r.kegiatan, r.sub_kegiatan, r.tahun AS tahun_realisasi,
                           r.anggaran, r.realisasi,
                           verifier_1.nama AS nama_verifikator_1,
                           approval_1.keputusan AS keputusan_verifikator_1,
                           approval_1.decided_at AS waktu_verifikator_1,
                           approval_1.catatan AS catatan_verifikator_1,
                           verifier_2.nama AS nama_verifikator_2,
                           approval_2.keputusan AS keputusan_verifikator_2,
                           approval_2.decided_at AS waktu_verifikator_2,
                           approval_2.catatan AS catatan_verifikator_2,
                           acceptor.nama AS nama_acceptor,
                           approval_acceptor.keputusan AS keputusan_acceptor,
                           approval_acceptor.decided_at AS disetujui_pada,
                           approval_acceptor.catatan AS catatan_acceptor
                    FROM pengajuan p
                    JOIN bidang b ON b.id = p.bidang_id
                    JOIN users submitter ON submitter.id = p.submitted_by
                    LEFT JOIN BMD m
                      ON p.jenis IN ('bmd', 'pemeliharaan', 'realisasi') AND m.id = p.ref_id
                    LEFT JOIN dpa d ON p.jenis = 'dpa' AND d.id = p.ref_id
                    LEFT JOIN bmd_realisasi r ON r.pengajuan_id = p.id
                    LEFT JOIN persetujuan approval_1
                      ON approval_1.pengajuan_id = p.id
                     AND approval_1.tahap = 'verifikator_pertama'
                    LEFT JOIN users verifier_1 ON verifier_1.id = approval_1.approver_id
                    LEFT JOIN persetujuan approval_2
                      ON approval_2.pengajuan_id = p.id
                     AND approval_2.tahap = 'verifikator_kedua'
                    LEFT JOIN users verifier_2 ON verifier_2.id = approval_2.approver_id
                    JOIN persetujuan approval_acceptor
                      ON approval_acceptor.pengajuan_id = p.id
                     AND approval_acceptor.tahap = 'acceptor'
                     AND approval_acceptor.keputusan = 'setuju'
                    JOIN users acceptor ON acceptor.id = approval_acceptor.approver_id
                    WHERE p.status = 'disetujui'
                    ORDER BY approval_acceptor.decided_at DESC, p.id DESC",
        'columns' => [
            ['key' => 'nomor_pengajuan', 'label' => 'Nomor Pengajuan'],
            ['key' => 'jenis', 'label' => 'Jenis'],
            ['key' => 'nama_bidang', 'label' => 'Bidang'],
            ['key' => 'nama_pengaju', 'label' => 'Diajukan Oleh'],
            ['key' => 'tanggal_pengajuan', 'label' => 'Tanggal Pengajuan'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'objek', 'label' => 'BMD / DPA'],
            ['key' => 'keterangan', 'label' => 'Uraian Pengajuan'],
            ['key' => 'kegiatan', 'label' => 'Kegiatan'],
            ['key' => 'sub_kegiatan', 'label' => 'Kode DPA'],
            ['key' => 'tahun_realisasi', 'label' => 'Tahun'],
            ['key' => 'anggaran', 'label' => 'Anggaran', 'type' => 'Number'],
            ['key' => 'realisasi', 'label' => 'Realisasi', 'type' => 'Number'],
            ['key' => 'nama_verifikator_1', 'label' => 'Verifikator 1'],
            ['key' => 'keputusan_verifikator_1', 'label' => 'Keputusan Verifikator 1'],
            ['key' => 'waktu_verifikator_1', 'label' => 'Waktu Verifikator 1'],
            ['key' => 'catatan_verifikator_1', 'label' => 'Catatan Verifikator 1'],
            ['key' => 'nama_verifikator_2', 'label' => 'Verifikator 2'],
            ['key' => 'keputusan_verifikator_2', 'label' => 'Keputusan Verifikator 2'],
            ['key' => 'waktu_verifikator_2', 'label' => 'Waktu Verifikator 2'],
            ['key' => 'catatan_verifikator_2', 'label' => 'Catatan Verifikator 2'],
            ['key' => 'nama_acceptor', 'label' => 'Acceptor'],
            ['key' => 'keputusan_acceptor', 'label' => 'Keputusan Acceptor'],
            ['key' => 'disetujui_pada', 'label' => 'Disetujui Pada'],
            ['key' => 'catatan_acceptor', 'label' => 'Catatan Acceptor'],
        ],
    ],
];

$periodOptions = [
    'all' => 'Semua tanggal',
    'today' => 'Hari ini',
    'week' => '1 minggu terakhir',
    'month' => '1 bulan terakhir',
    'custom' => 'Custom',
];
$period = trim((string) ($_GET['period'] ?? 'all'));
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
$filterErrors = [];
$dateStart = null;
$dateEndExclusive = null;

if (!isset($periodOptions[$period])) {
    $filterErrors[] = 'Pilihan rentang tanggal tidak valid.';
    $period = 'all';
}

$validDate = static function (string $date): bool {
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches) !== 1) {
        return false;
    }

    return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
};

if ($period === 'today' || $period === 'week' || $period === 'month') {
    $today = new DateTimeImmutable('today');
    $start = match ($period) {
        'today' => $today,
        'week' => $today->modify('-6 days'),
        'month' => (static function () use ($today): DateTimeImmutable {
            $lastDayOfPreviousMonth = $today->modify('first day of this month')->modify('-1 day');
            $day = min((int) $today->format('d'), (int) $lastDayOfPreviousMonth->format('d'));

            return $lastDayOfPreviousMonth->setDate(
                (int) $lastDayOfPreviousMonth->format('Y'),
                (int) $lastDayOfPreviousMonth->format('m'),
                $day
            );
        })(),
    };
    $dateStart = $start->format('Y-m-d');
    $dateEndExclusive = $today->modify('+1 day')->format('Y-m-d');
} elseif ($period === 'custom') {
    if (!$validDate($dateFrom) || !$validDate($dateTo)) {
        $filterErrors[] = 'Isi tanggal mulai dan tanggal akhir dengan tanggal yang valid.';
    } elseif ($dateFrom > $dateTo) {
        $filterErrors[] = 'Tanggal mulai tidak boleh melewati tanggal akhir.';
    } else {
        $dateStart = $dateFrom;
        $dateEndExclusive = (new DateTimeImmutable($dateTo))->modify('+1 day')->format('Y-m-d');
    }
}

if ($filterErrors !== []) {
    $dateStart = null;
    $dateEndExclusive = null;
}

$appendDateFilter = static function (
    string $sql,
    ?string $dateColumn,
    ?string $dateStart,
    ?string $dateEndExclusive
): string {
    if ($dateColumn === null || $dateStart === null || $dateEndExclusive === null) {
        return $sql;
    }

    $orderPosition = stripos($sql, ' ORDER BY ');
    $baseQuery = $orderPosition === false ? $sql : substr($sql, 0, $orderPosition);
    $orderClause = $orderPosition === false ? '' : substr($sql, $orderPosition);
    $connector = stripos($baseQuery, ' WHERE ') === false ? ' WHERE ' : ' AND ';

    return $baseQuery . $connector . $dateColumn . ' >= ? AND ' . $dateColumn . ' < ?' . $orderClause;
};
$dateParameters = $dateStart === null
    ? []
    : [$dateStart . ' 00:00:00', $dateEndExclusive . ' 00:00:00'];
$parametersForDataset = static fn(array $dataset): array =>
    ($dataset['date_column'] ?? null) === null ? [] : $dateParameters;

$isExcelExport = ($_GET['format'] ?? '') === 'excel';
if ($isExcelExport && $filterErrors !== []) {
    http_response_code(400);
    exit(implode(' ', $filterErrors));
}

$pdo = Database::connection();

if ($isExcelExport) {
    if (!class_exists(XMLWriter::class)) {
        throw new RuntimeException('Ekspor Excel memerlukan ekstensi PHP XMLWriter.');
    }

    $filename = 'data-internal-dpa-' . date('Ymd-His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $writer = new XMLWriter();
    if (!$writer->openUri('php://output')) {
        throw new RuntimeException('File Excel tidak dapat dibuat.');
    }

    $writer->startDocument('1.0', 'UTF-8');
    $writer->startElement('Workbook');
    $writer->writeAttribute('xmlns', 'urn:schemas-microsoft-com:office:spreadsheet');
    $writer->writeAttribute('xmlns:o', 'urn:schemas-microsoft-com:office:office');
    $writer->writeAttribute('xmlns:x', 'urn:schemas-microsoft-com:office:excel');
    $writer->writeAttribute('xmlns:ss', 'urn:schemas-microsoft-com:office:spreadsheet');
    $writer->writeAttribute('xmlns:html', 'http://www.w3.org/TR/REC-html40');
    $writer->startElement('Styles');
    $writer->startElement('Style');
    $writer->writeAttribute('ss:ID', 'Header');
    $writer->startElement('Font');
    $writer->writeAttribute('ss:Bold', '1');
    $writer->endElement();
    $writer->startElement('Interior');
    $writer->writeAttribute('ss:Color', '#D9EAD3');
    $writer->writeAttribute('ss:Pattern', 'Solid');
    $writer->endElement();
    $writer->endElement();
    $writer->endElement();

    $writeWorksheetHeader = static function (XMLWriter $writer, string $name, array $columns): void {
        $writer->startElement('Worksheet');
        $writer->writeAttribute('ss:Name', $name);
        $writer->startElement('Table');
        $writer->startElement('Row');
        $writer->writeAttribute('ss:StyleID', 'Header');
        foreach ($columns as $column) {
            $writer->startElement('Cell');
            $writer->startElement('Data');
            $writer->writeAttribute('ss:Type', 'String');
            $writer->text($column['label']);
            $writer->endElement();
            $writer->endElement();
        }
        $writer->endElement();
    };

    foreach ($datasets as $dataset) {
        $sheetNumber = 1;
        $worksheetName = $dataset['name'];
        $worksheetDataRows = 0;
        $writeWorksheetHeader($writer, $worksheetName, $dataset['columns']);

        $query = $appendDateFilter(
            $dataset['query'],
            $dataset['date_column'] ?? null,
            $dateStart,
            $dateEndExclusive
        );
        $statement = $pdo->prepare($query);
        $statement->execute($parametersForDataset($dataset));
        while (($row = $statement->fetch()) !== false) {
            if ($worksheetDataRows === 65535) {
                $writer->endElement();
                $writer->endElement();
                $sheetNumber++;
                $worksheetName = $dataset['name'] . ' ' . $sheetNumber;
                $writeWorksheetHeader($writer, $worksheetName, $dataset['columns']);
                $worksheetDataRows = 0;
            }

            $writer->startElement('Row');
            foreach ($dataset['columns'] as $column) {
                $value = $row[$column['key']] ?? null;
                $writer->startElement('Cell');
                $writer->startElement('Data');
                $writer->writeAttribute('ss:Type', $column['type'] ?? 'String');
                if ($value !== null) {
                    $writer->text((string) $value);
                }
                $writer->endElement();
                $writer->endElement();
            }
            $writer->endElement();
            $worksheetDataRows++;
        }

        $writer->endElement();
        $writer->endElement();
    }

    $writer->endElement();
    $writer->endDocument();
    $writer->flush();
    exit;
}

$selectedDataset = (string) ($_GET['dataset'] ?? 'alur_pengajuan');
if (!isset($datasets[$selectedDataset])) {
    $selectedDataset = 'alur_pengajuan';
}

$technicalColumnKeys = [
    'id',
    'bidang_id',
    'created_by',
    'bmd_id',
    'pengajuan_id',
    'ref_id',
    'submitted_by',
    'approver_id',
];
$previewColumns = array_values(array_filter(
    $datasets[$selectedDataset]['columns'],
    static fn(array $column): bool => !in_array($column['key'], $technicalColumnKeys, true)
));

$datasetCounts = [];
foreach ($datasets as $key => $dataset) {
    $countQuery = $appendDateFilter(
        $dataset['count'],
        $dataset['date_column'] ?? null,
        $dateStart,
        $dateEndExclusive
    );
    $countStatement = $pdo->prepare($countQuery);
    $countStatement->execute($parametersForDataset($dataset));
    $datasetCounts[$key] = (int) $countStatement->fetchColumn();
}

$previewQuery = $appendDateFilter(
    $datasets[$selectedDataset]['query'],
    $datasets[$selectedDataset]['date_column'] ?? null,
    $dateStart,
    $dateEndExclusive
);
$previewStatement = $pdo->prepare($previewQuery . ' LIMIT 10');
$previewStatement->execute($parametersForDataset($datasets[$selectedDataset]));
$previewRows = $previewStatement->fetchAll();
$filterQuery = ['period' => $period];
if ($period === 'custom') {
    $filterQuery['date_from'] = $dateFrom;
    $filterQuery['date_to'] = $dateTo;
}
$base = '../';
$title = 'Export Data';
$active = 'export-data';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> / Export Data</div>
    <h1 class="page-title">Export Data</h1>
    <p class="page-desc">Tinjau laporan pengajuan beserta alur persetujuannya, lalu unduh data sesuai rentang tanggal.</p>
</div>

<div class="card">
    <?php if ($filterErrors !== []): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($filterErrors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="get" action="export-data.php" class="list-filters">
        <input type="hidden" name="dataset" value="<?= htmlspecialchars($selectedDataset, ENT_QUOTES, 'UTF-8') ?>">
        <div class="field list-page-size">
            <label for="period">Rentang tanggal</label>
            <select id="period" name="period">
                <?php foreach ($periodOptions as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $period === $value ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="custom-date-range" class="custom-date-range" <?= $period !== 'custom' ? 'hidden' : '' ?>>
            <div class="field">
                <label for="date_from">Dari tanggal</label>
                <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="field">
                <label for="date_to">Sampai tanggal</label>
                <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="actions" style="margin:0">
            <button type="submit" class="btn btn-secondary">Terapkan</button>
            <button type="submit" name="format" value="excel" class="btn btn-primary">Unduh Excel (.xls)</button>
        </div>
    </form>
    <p class="hint">“1 minggu” mencakup 7 hari kalender terakhir, “1 bulan” mencakup satu bulan terakhir, dan tanggal custom mencakup kedua tanggal yang dipilih. Filter memakai tanggal pembuatan, tanggal keputusan, atau tanggal persetujuan sesuai dataset. Master BMD tidak menyimpan tanggal pencatatan, sehingga selalu menampilkan seluruh data.</p>
    <p class="hint">Pratinjau menampilkan maksimal 10 baris. File Excel berisi satu lembar untuk setiap dataset dengan filter tanggal yang sama.</p>

    <h2 class="card-title">Dataset tersedia</h2>
    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>Dataset</th>
                <th>Jumlah Data</th>
                <th>Pratinjau</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($datasets as $key => $dataset): ?>
                <tr>
                    <td><?= htmlspecialchars($dataset['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= $datasetCounts[$key] ?></td>
                    <td>
                        <?php if ($selectedDataset === $key): ?>
                            <span class="badge">Sedang ditampilkan</span>
                        <?php else: ?>
                            <a href="export-data.php?<?= htmlspecialchars(http_build_query(array_merge($filterQuery, ['dataset' => $key])), ENT_QUOTES, 'UTF-8') ?>">Lihat data</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2 class="card-title">Pratinjau: <?= htmlspecialchars($datasets[$selectedDataset]['name'], ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <?php foreach ($previewColumns as $column): ?>
                    <th><?= htmlspecialchars($column['label'], ENT_QUOTES, 'UTF-8') ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php if ($previewRows === []): ?>
                <tr><td colspan="<?= count($previewColumns) ?>" class="empty">Belum ada data pada dataset ini.</td></tr>
            <?php else: ?>
                <?php foreach ($previewRows as $row): ?>
                    <tr>
                        <?php foreach ($previewColumns as $column): ?>
                            <td><?= htmlspecialchars((string) ($row[$column['key']] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="hint" style="margin-top:12px">
        Menampilkan <?= count($previewRows) ?> dari <?= $datasetCounts[$selectedDataset] ?> data.
        <?php if (($datasets[$selectedDataset]['date_column'] ?? null) === null && $period !== 'all'): ?>
            Master BMD tidak memiliki kolom tanggal dan tidak terpengaruh filter.
        <?php endif; ?>
    </p>
</div>

<script>
    const periodSelect = document.getElementById('period');
    const customDateRange = document.getElementById('custom-date-range');
    const dateFromInput = document.getElementById('date_from');
    const dateToInput = document.getElementById('date_to');
    const updateCustomDateRange = () => {
        const isCustom = periodSelect.value === 'custom';
        customDateRange.hidden = !isCustom;
        dateFromInput.required = isCustom;
        dateToInput.required = isCustom;
    };
    periodSelect.addEventListener('change', updateCustomDateRange);
    updateCustomDateRange();
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>
