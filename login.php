<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

if (isLoggedIn()) {
    redirect('pages/dashboard.php');
}

$pdo = getDB();
ensureDefaultAccounts($pdo);

$error    = '';
$username = '';
$flash    = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token    = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verifyCsrf($token)) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama_lengkap, username, password, role FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string) $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'           => (int) $user['id'],
                'nama_lengkap' => (string) $user['nama_lengkap'],
                'username'     => (string) $user['username'],
                'role'         => (string) $user['role'],
            ];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            setFlash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
            redirect('pages/dashboard.php');
        } else {
            $error = 'Username atau password yang Anda masukkan salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo e(APP_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(baseUrl('assets/images/logo.svg')); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?php echo e(baseUrl('assets/css/style.css')); ?>" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="auth-header">
                <img src="<?php echo e(baseUrl('assets/images/logo.svg')); ?>" alt="MyLaundry Logo" class="auth-logo-img">
                <h1 class="auth-title">MyLaundry</h1>
                <p class="auth-tagline">Titip Cucian, Bawa Pulang Senyuman</p>
            </div>

            <?php if ($flash !== null): ?>
                <div class="auth-alert auth-alert-<?php echo e($flash['type']); ?>">
                    <?php echo e($flash['message']); ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="auth-alert auth-alert-danger">
                    <?php echo e($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(baseUrl('login.php')); ?>" novalidate>
                <?php echo csrfField(); ?>

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text"
                           class="form-control"
                           id="username"
                           name="username"
                           value="<?php echo e($username); ?>"
                           placeholder="Masukkan username..."
                           autocomplete="username"
                           required
                           autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="Masukkan password..."
                           autocomplete="current-password"
                           required>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="showPassword" data-toggle-password-checkbox="password">
                    <label class="form-check-label" for="showPassword">Tampilkan Password</label>
                </div>

                <button type="submit" class="btn btn-auth">Masuk</button>
            </form>
        </div>

        <?php require __DIR__ . '/includes/auth_footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo e(baseUrl('assets/js/script.js')); ?>"></script>
</body>
</html>
