<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) {
    if (isLoggedIn()) {
        setFlash('warning', 'Gunakan tombol Logout untuk keluar dari sistem.');
        redirect('pages/dashboard.php');
    }
    redirect('login.php');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}

session_destroy();

session_start();
setFlash('success', 'Anda telah berhasil keluar dari sistem.');
redirect('login.php');
