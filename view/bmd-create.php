<?php

declare(strict_types=1);

use App\Database;
use App\Guard\AccessGuard;
use App\Session;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');
Session::start();

$pdo = Database::connection();
$bidangList = $pdo->query('SELECT id, nama FROM bidang ORDER BY nama')->fetchAll();

$errors = [];
$old = Session::pullOld();
$editing = false;
$editId = 0;

$fields = [
    'kode_bmd' => '',
    'nama_barang' => '',
    'tahun' => date('Y'),
    'merk' => '',
    'bahan' => '',
    'nomor' => 0,
    'lokasi' => '',
    'nilai_pembelian' => '0',
    'keterangan' => '',
    'pemda_id' => '',
    'bidang_id' => '',
    'pengguna' => '',
];

$validate = static function (array $input, PDO $pdo): array {
    $messages = [];

    if (trim((string) $input['kode_bmd']) === '') {
        $messages[] = 'Kode BMD wajib diisi.';
    } elseif (mb_strlen(trim((string) $input['kode_bmd'])) > 100) {
        $messages[] = 'Kode BMD maksimal 100 karakter.';
    }

    if (trim((string) $input['nama_barang']) === '') {
        $messages[] = 'Nama barang wajib diisi.';
    } elseif (mb_strlen(trim((string) $input['nama_barang'])) > 200) {
        $messages[] = 'Nama barang maksimal 200 karakter.';
    }

    $tahun = trim((string) $input['tahun']);
    if (!ctype_digit($tahun) || strlen($tahun) !== 4 || (int) $tahun < 1900 || (int) $tahun > 2100) {
        $messages[] = 'Tahun harus 4 digit angka antara 1900 dan 2100.';
    }

    $pemda = trim((string) $input['pemda_id']);
    if ($pemda === '' || !ctype_digit($pemda)) {
        $messages[] = 'Pemda ID wajib berupa angka.';
    } elseif (strlen($pemda) > 30) {
        $messages[] = 'Pemda ID maksimal 30 karakter.';
    }

    if (mb_strlen(trim((string) $input['lokasi'])) > 255) {
        $messages[] = 'Lokasi maksimal 255 karakter.';
    }

    if (!ctype_digit(trim((string) $input['bidang_id']))) {
        $messages[] = 'Bidang wajib dipilih.';
    } else {
        $check = $pdo->prepare('SELECT COUNT(*) FROM bidang WHERE id = ?');
        $check->execute([(int) $input['bidang_id']]);
        if ((int) $check->fetchColumn() === 0) {
            $messages[] = 'Bidang yang dipilih tidak ditemukan.';
        }
    }

    if (!ctype_digit(trim((string) $input['nomor']))) {
        $messages[] = 'Nomor wajib berupa angka.';
    }

    $nilai = trim((string) $input['nilai_pembelian']);
    if (!is_numeric($nilai) || (float) $nilai < 0) {
        $messages[] = 'Nilai pembelian harus berupa angka tidak negatif.';
    }

    if (mb_strlen(trim((string) $input['merk'])) > 100) {
        $messages[] = 'Merek maksimal 100 karakter.';
    }
    if (mb_strlen(trim((string) $input['bahan'])) > 50) {
        $messages[] = 'Bahan maksimal 50 karakter.';
    }
    if (mb_strlen(trim((string) $input['keterangan'])) > 150) {
        $messages[] = 'Keterangan maksimal 150 karakter.';
    }
    if (mb_strlen(trim((string) $input['pengguna'])) > 150) {
        $messages[] = 'Pengguna maksimal 150 karakter.';
    }

    return $messages;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);

        if ($deleteId <= 0) {
            Session::setFlash('error', 'Data BMD yang akan dihapus tidak valid.');
        } else {
            $realisasi = $pdo->prepare('SELECT COUNT(*) FROM bmd_realisasi WHERE bmd_id = ?');
            $realisasi->execute([$deleteId]);
            $pengajuan = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE jenis IN ('bmd', 'pemeliharaan') AND ref_id = ?");
            $pengajuan->execute([$deleteId]);

            if ((int) $realisasi->fetchColumn() > 0 || (int) $pengajuan->fetchColumn() > 0) {
                Session::setFlash('error', 'Data BMD tidak bisa dihapus karena masih memiliki data terkait.');
            } else {
                try {
                    $delete = $pdo->prepare('DELETE FROM BMD WHERE id = ?');
                    $delete->execute([$deleteId]);
                    Session::setFlash('success', 'Data BMD berhasil dihapus.');
                } catch (PDOException $exception) {
                    Session::setFlash('error', 'Gagal menghapus data BMD: ' . $exception->getMessage());
                }
            }
        }

        header('Location: bmd-list.php');
        exit;
    }

    $editId = (int) ($_POST['id'] ?? 0);
    $editing = $action === 'update' && $editId > 0;

    foreach ($fields as $key => $default) {
        $old[$key] = (string) ($_POST[$key] ?? $default);
    }

    $errors = $validate($old, $pdo);

    if ($errors === []) {
        $duplicateDpa = $pdo->prepare('SELECT COUNT(*) FROM dpa WHERE kode = ?');
        $duplicateDpa->execute([trim($old['kode_bmd'])]);

        if ((int) $duplicateDpa->fetchColumn() > 0) {
            $errors[] = 'Kode BMD sudah digunakan pada Master DPA.';
        }
    }

    if ($errors === []) {
        $params = [
            trim($old['pemda_id']),
            trim($old['kode_bmd']),
            trim($old['nama_barang']),
            (int) $old['tahun'],
            trim($old['merk']),
            trim($old['bahan']),
            (int) $old['nomor'],
            trim($old['lokasi']) === '' ? null : trim($old['lokasi']),
            (float) $old['nilai_pembelian'],
            trim($old['keterangan']),
            (int) $old['bidang_id'],
            trim($old['pengguna']),
        ];

        try {
            if ($editing) {
                $sql = 'UPDATE BMD SET
                            pemda_id = ?, kode_bmd = ?, nama_barang = ?, tahun = ?, merk = ?,
                            bahan = ?, nomor = ?, lokasi = ?, nilai_pembelian = ?,
                            keterangan = ?, bidang_id = ?, pengguna = ?
                        WHERE id = ?';
                $params[] = $editId;
            } else {
                $sql = 'INSERT INTO BMD
                            (pemda_id, kode_bmd, nama_barang, tahun, merk, bahan, nomor,
                             lokasi, nilai_pembelian, keterangan, bidang_id, pengguna)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            }

            $statement = $pdo->prepare($sql);
            $statement->execute($params);

            Session::setFlash('success', $editing ? 'Perubahan BMD berhasil disimpan.' : 'Data BMD berhasil ditambahkan.');
            header('Location: bmd-list.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = str_contains($exception->getMessage(), 'uq_bmd_kode_bmd')
                ? 'Kode BMD sudah digunakan.'
                : 'Gagal menyimpan data BMD: ' . $exception->getMessage();
        }
    }
} elseif (isset($_GET['id'])) {
    $editId = (int) $_GET['id'];
    $editing = $editId > 0;

    if ($editing) {
        $statement = $pdo->prepare('SELECT * FROM BMD WHERE id = ?');
        $statement->execute([$editId]);
        $row = $statement->fetch();

        if ($row === false) {
            Session::setFlash('error', 'Data BMD tidak ditemukan.');
            header('Location: bmd-list.php');
            exit;
        }

        foreach ($fields as $key => $default) {
            $old[$key] = (string) ($row[$key] ?? $default);
        }
    }
}

if (!is_array($old)) {
    $old = [];
}
foreach ($fields as $key => $default) {
    if (!isset($old[$key])) {
        $old[$key] = $default;
    }
}

$base = '../';
$title = $editing ? 'Ubah BMD' : 'Tambah BMD';
$active = 'bmd';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb">
        <a href="dashboard.php">Dashboard</a> / <a href="bmd-list.php">Master BMD</a> /
        <?= $editing ? 'Ubah' : 'Tambah' ?>
    </div>
    <h1 class="page-title"><?= $editing ? 'Ubah Data BMD' : 'Tambah Data BMD' ?></h1>
    <p class="page-desc">
        <?= $editing ? 'Perubahan disimpan ke data BMD dengan ID yang sama.' : 'Input data BMD sesuai struktur tabel terbaru.' ?>
    </p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <strong>Periksa kembali input Anda:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">Form BMD</h2>
    <form method="post" action="bmd-create.php">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <input type="hidden" name="id" value="<?= $editing ? (int) $editId : 0 ?>">

        <div class="form-grid">
            <div class="field">
                <label for="kode_bmd">Kode BMD <span class="req">*</span></label>
                <input type="text" id="kode_bmd" name="kode_bmd" maxlength="100" required
                       value="<?= htmlspecialchars((string) $old['kode_bmd'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="nama_barang">Nama Barang <span class="req">*</span></label>
                <input type="text" id="nama_barang" name="nama_barang" maxlength="200" required
                       value="<?= htmlspecialchars((string) $old['nama_barang'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="tahun">Tahun <span class="req">*</span></label>
                <input type="number" id="tahun" name="tahun" min="1900" max="2100" required
                       value="<?= htmlspecialchars((string) $old['tahun'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="merk">Merek</label>
                <input type="text" id="merk" name="merk" maxlength="100"
                       value="<?= htmlspecialchars((string) $old['merk'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="bahan">Bahan</label>
                <input type="text" id="bahan" name="bahan" maxlength="50"
                       value="<?= htmlspecialchars((string) $old['bahan'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="nomor">Nomor</label>
                <input type="number" id="nomor" name="nomor" min="0"
                       value="<?= htmlspecialchars((string) $old['nomor'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="pemda_id">ID Pemda <span class="req">*</span></label>
                <input type="text" id="pemda_id" name="pemda_id" maxlength="30" required
                       inputmode="numeric" placeholder="Contoh: 01010010012003627"
                       value="<?= htmlspecialchars((string) $old['pemda_id'], ENT_QUOTES, 'UTF-8') ?>">
                <span class="hint">Kode PEMDA berupa angka, bukan FK. Awalan nol tetap disimpan.</span>
            </div>

            <div class="field">
                <label for="bidang_id">Bidang <span class="req">*</span></label>
                <select id="bidang_id" name="bidang_id" required>
                    <option value="">-- Pilih bidang --</option>
                    <?php foreach ($bidangList as $bidang): ?>
                        <option value="<?= (int) $bidang['id'] ?>"
                            <?= (string) $bidang['id'] === (string) $old['bidang_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $bidang['nama'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($bidangList === []): ?>
                    <span class="hint">Belum ada data bidang.</span>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="nilai_pembelian">Nilai Pembelian (Rp)</label>
                <input type="number" id="nilai_pembelian" name="nilai_pembelian" min="0" step="0.01"
                       value="<?= htmlspecialchars((string) $old['nilai_pembelian'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="pengguna">Pengguna</label>
                <input type="text" id="pengguna" name="pengguna" maxlength="150"
                       value="<?= htmlspecialchars((string) $old['pengguna'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field">
                <label for="lokasi">Lokasi</label>
                <input type="text" id="lokasi" name="lokasi" maxlength="255"
                       placeholder="Contoh: Jl. Merdeka No. 1, Malang"
                       value="<?= htmlspecialchars((string) $old['lokasi'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="field full">
                <label for="keterangan">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="150"><?= htmlspecialchars((string) $old['keterangan'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">
                <?= $editing ? 'Simpan Perubahan' : 'Simpan BMD' ?>
            </button>
            <a href="bmd-list.php" class="btn btn-secondary">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
