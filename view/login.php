<?php

declare(strict_types=1);

use App\Auth;
use App\Session;

require __DIR__ . '/../bootstrap.php';

Session::start();

if (Auth::user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$base = '../';
$title = 'Login Admin';
$old = Session::pullOld();

require __DIR__ . '/layout/header.php';

?>
<div class="login-page">
    <div class="login-box">
        <div class="card">
            <h1 class="login-title">Login Admin</h1>
            <p class="login-sub">Masuk untuk menginput Master DPA dan Master BMD.</p>

            <form method="post" action="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>auth.php">
                <input type="hidden" name="action" value="login">

                <div class="field">
                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        autocomplete="username"
                        required
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <div class="actions">
                    <button type="submit" class="btn btn-primary">Masuk</button>
                </div>
            </form>

            <p class="login-note">Akun awal: <strong>admin@internaldpa.local</strong> / <strong>admin123</strong></p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
