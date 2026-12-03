<?php

declare(strict_types=1);

use App\Auth;
use App\Database;
use App\Guard\AccessGuard;
use App\Session;

require __DIR__ . '/../bootstrap.php';

$user = AccessGuard::requireRoles([
    'admin',
    'superadmin',
    'bidang',
    'verifikator_pertama',
    'verifikator_kedua',
    'acceptor',
], 'login.php');
Session::start();

$errors = [];
$csrfToken = Session::csrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    }
    if ($currentPassword === '') {
        $errors[] = 'Password lama wajib diisi.';
    }
    if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
        $errors[] = 'Password baru harus memiliki panjang 12 sampai 72 karakter.';
    }
    if ($newPassword !== $passwordConfirmation) {
        $errors[] = 'Konfirmasi password baru tidak sama.';
    }

    if ($errors === []) {
        try {
            $statement = Database::connection()->prepare(
                'SELECT password_hash FROM users WHERE id = ? AND aktif = 1 LIMIT 1'
            );
            $statement->execute([$user['id']]);
            $account = $statement->fetch();

            if ($account === false) {
                $errors[] = 'Akun tidak ditemukan atau sudah tidak aktif.';
            } elseif (!password_verify($currentPassword, (string) $account['password_hash'])) {
                $errors[] = 'Password lama tidak sesuai.';
            } elseif (password_verify($newPassword, (string) $account['password_hash'])) {
                $errors[] = 'Password baru harus berbeda dari password lama.';
            } else {
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $update = Database::connection()->prepare(
                    'UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ? AND aktif = 1'
                );
                $update->execute([$newPasswordHash, $user['id'], $account['password_hash']]);

                if ($update->rowCount() !== 1) {
                    $errors[] = 'Password tidak berhasil diperbarui. Muat ulang halaman dan coba kembali.';
                } else {
                    session_regenerate_id(true);
                    Session::rotateCsrfToken();
                    Session::setFlash('success', 'Password berhasil diganti.');
                    header('Location: profile.php');
                    exit;
                }
            }
        } catch (PDOException $exception) {
            $errors[] = 'Gagal mengganti password: ' . $exception->getMessage();
        }
    }
}

$base = '../';
$title = 'Profil Akun';
$active = 'profile';

require __DIR__ . '/layout/header.php';

?>
<div class="page-head">
    <div class="breadcrumb"><a href="<?= htmlspecialchars(Auth::dashboardPathForRole($user['role']), ENT_QUOTES, 'UTF-8') ?>">Dashboard</a> / Profil Akun</div>
    <h1 class="page-title">Profil Akun</h1>
    <p class="page-desc">Kelola informasi akun dan keamanan password Anda.</p>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error">
        <strong>Password belum diganti:</strong>
        <ul style="margin:8px 0 0;padding-left:20px">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h2 class="card-title">Informasi Akun</h2>
    <div class="form-grid">
        <div class="field">
            <label for="profile-name">Nama pengguna</label>
            <input id="profile-name" type="text" value="<?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8') ?>" readonly>
        </div>
        <div class="field">
            <label for="profile-email">Email</label>
            <input id="profile-email" type="text" value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>" readonly>
        </div>
    </div>
</div>

<div class="card" id="change-password" style="margin-top:18px">
    <h2 class="card-title">Ganti Password</h2>
    <p class="hint">Masukkan password lama, lalu password baru sebanyak dua kali. Password harus terdiri dari 12 sampai 72 karakter.</p>
    <form method="post" action="profile.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-grid">
            <div class="field full">
                <label for="current_password">Password lama <span class="req">*</span></label>
                <input type="password" id="current_password" name="current_password" required
                       autocomplete="current-password">
            </div>
            <div class="field">
                <label for="new_password">Password baru <span class="req">*</span></label>
                <input type="password" id="new_password" name="new_password" minlength="12" maxlength="72" required
                       autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi password baru <span class="req">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       minlength="12" maxlength="72" required autocomplete="new-password">
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Password Baru</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
