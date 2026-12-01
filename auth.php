<?php

declare(strict_types=1);

use App\Auth;
use App\Session;

require __DIR__ . '/bootstrap.php';

Auth::start();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'login') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (Auth::attempt($email, $password)) {
        $user = Auth::user();
        $roleLabel = $user === null ? 'pengguna' : Auth::roleLabel($user['role']);
        Session::setFlash('success', 'Selamat datang, ' . $roleLabel . '.');
        header('Location: view/' . Auth::dashboardPathForRole((string) ($user['role'] ?? '')));
        exit;
    }

    Session::setFlash('error', 'Email atau password tidak sesuai.');
    Session::setOld(['email' => $email]);
    header('Location: view/login.php');
    exit;
}

if ($action === 'logout') {
    Auth::logout();
    Session::setFlash('success', 'Anda telah keluar.');
    header('Location: view/login.php');
    exit;
}

http_response_code(400);
exit('Aksi tidak dikenal.');
