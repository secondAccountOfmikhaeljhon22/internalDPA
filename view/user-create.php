<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Guard\AccessGuard;
use App\Session;

require __DIR__ . '/../bootstrap.php';

AccessGuard::requireAdmin('login.php');
Session::start();

$pdo = Database::connection();
$errors = [];
$old = Session::pullOld();
$roles = [
    'bidang' => 'Bidang',
    'verifikator_pertama' => 'Verifikator 1',
    'verifikator_kedua' => 'Verifikator 2',
    'acceptor' => 'Acceptor',
];
$csrfToken = Session::csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = trim((string) ($_POST['pegawai_id'] ?? ''));
    $role = trim((string) ($_POST['role'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
    $old['pegawai_id'] = $employeeId;
    $old['role'] = $role;

    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if (!isset($roles[$role])) {
        $errors[] = 'Pilih peran yang valid.';
    }
    if (!ctype_digit($employeeId) || (int) $employeeId <= 0) {
        $errors[] = 'Pegawai wajib dipilih.';
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        $errors[] = 'Password harus memiliki panjang 12 sampai 72 karakter.';
    }
    if ($password !== $passwordConfirmation) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if ($errors === []) {
        $employeeStatement = $pdo->prepare(
            'SELECT p.id, p.nama, p.email
             FROM pegawai p
             LEFT JOIN users u ON u.pegawai_id = p.id
             WHERE p.id = ? AND p.aktif = 1
               AND p.email IS NOT NULL AND CHAR_LENGTH(p.email) > 0
               AND u.id IS NULL
             LIMIT 1'
        );
        $employeeStatement->execute([(int) $employeeId]);
        $employee = $employeeStatement->fetch();

        if ($employee === false) {
            $errors[] = 'Pegawai tidak ditemukan, tidak aktif, atau sudah memiliki akun.';
        } else {
            try {
                $insert = $pdo->prepare(
                    'INSERT INTO users (nama, email, password_hash, role, pegawai_id, aktif)
                     VALUES (?, ?, ?, ?, ?, 1)'
                );
                $insert->execute([
                    (string) $employee['nama'],
                    (string) $employee['email'],
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    (int) $employee['id'],
                ]);

                Session::rotateCsrfToken();
                Session::setFlash(
                    'success',
                    'Akun ' . $roles[$role] . ' berhasil dibuat. Login menggunakan email pegawai tersebut.'
                );
                header('Location: user-create.php');
                exit;
            } catch (PDOException $exception) {
                if (str_contains($exception->getMessage(), 'uq_users_pegawai')) {
                    $errors[] = 'Pegawai tersebut sudah memiliki akun.';
                } elseif (str_contains($exception->getMessage(), 'uq_users_email')) {
                    $errors[] = 'Email login tersebut sudah digunakan.';
                } else {
                    $errors[] = 'Gagal membuat akun: ' . $exception->getMessage();
                }
            }
        }
    }
}

$employees = $pdo->query(
    'SELECT p.id, p.nip, p.nama, p.email, b.nama AS bidang
     FROM pegawai p
     JOIN bidang b ON b.id = p.bidang_id
     LEFT JOIN users u ON u.pegawai_id = p.id
     WHERE p.aktif = 1 AND p.email IS NOT NULL AND CHAR_LENGTH(p.email) > 0
       AND u.id IS NULL
     ORDER BY b.nama, p.nama'
)->fetchAll();

$accounts = $pdo->query(
    'SELECT u.nama AS akun, u.role, u.email AS akun_email, u.aktif,
            p.nama AS pegawai, p.nip, p.email AS pegawai_email, b.nama AS bidang
     FROM users u
     LEFT JOIN pegawai p ON p.id = u.pegawai_id
     LEFT JOIN bidang b ON b.id = p.bidang_id
     ORDER BY u.role, u.nama'
)->fetchAll();

$base = '../';
$title = 'Akun Pengguna';
$active = 'users';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="dashboard.php">Dashboard</a> / Akun Pengguna</div>
    <h1 class="page-title">Akun Pengguna</h1>
    <p class="page-desc">Buat akun Bidang, Verifikator 1, Verifikator 2, dan Acceptor yang terhubung ke pegawai.</p>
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
    <h2 class="card-title">Buat Akun</h2>
    <?php if ($employees === []): ?>
        <p class="hint">Tidak ada pegawai aktif dengan email yang belum memiliki akun.</p>
    <?php else: ?>
        <form method="post" action="user-create.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-grid">
                <div class="field full">
                    <label for="pegawai_id">Pegawai dan bidang <span class="req">*</span></label>
                    <select id="pegawai_id" name="pegawai_id" required>
                        <option value="">-- Pilih pegawai --</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int) $employee['id'] ?>"
                                <?= (string) $employee['id'] === (string) ($old['pegawai_id'] ?? '') ? 'selected' : '' ?>>
                                <?= htmlspecialchars(
                                    (string) $employee['nama'] . ' (' . (string) $employee['nip'] . ') — '
                                        . (string) $employee['bidang'] . ' — ' . (string) $employee['email'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="hint">Email login mengikuti email yang tersimpan di tabel pegawai.</span>
                </div>

                <div class="field full">
                    <label for="role">Peran akun <span class="req">*</span></label>
                    <select id="role" name="role" required>
                        <option value="">-- Pilih peran --</option>
                        <?php foreach ($roles as $value => $label): ?>
                            <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $value === ($old['role'] ?? '') ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="password">Password akun <span class="req">*</span></label>
                    <input type="password" id="password" name="password" minlength="12" maxlength="72" required
                           autocomplete="new-password">
                </div>

                <div class="field">
                    <label for="password_confirmation">Ulangi password <span class="req">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           minlength="12" maxlength="72" required autocomplete="new-password">
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Buat Akun Pengguna</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="card" style="margin-top:18px">
    <h2 class="card-title">Akun Terdaftar</h2>
    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr><th>Nama Akun</th><th>Peran</th><th>Pegawai</th><th>NIP</th><th>Bidang</th><th>Email Login</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php if ($accounts === []): ?>
                <tr><td colspan="7" class="empty">Belum ada akun pengguna.</td></tr>
            <?php else: ?>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $account['akun'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(Auth::roleLabel((string) $account['role']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($account['pegawai'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($account['nip'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($account['bidang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($account['pegawai_email'] ?? $account['akun_email']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $account['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
