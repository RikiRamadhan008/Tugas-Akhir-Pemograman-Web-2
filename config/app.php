<?php
declare(strict_types=1);


date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

define('APP_NAME', 'MyLaundry Management System');
define('APP_SHORT_NAME', 'MyLaundry');
define('APP_VERSION', '1.0.0');
define('ROOT_PATH', dirname(__DIR__));


function detectBaseUrl(): string
{
    $appRoot = realpath(ROOT_PATH);
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;

    if ($docRoot !== false && $appRoot !== false) {
        $docRootNorm = str_replace('\\', '/', rtrim($docRoot, '/\\'));
        $appRootNorm = str_replace('\\', '/', rtrim($appRoot, '/\\'));

        if (stripos($appRootNorm, $docRootNorm) === 0) {
            $relative = '/' . trim(substr($appRootNorm, strlen($docRootNorm)), '/');
            return $relative === '/' ? '' : $relative;
        }
    }

    
    if ($appRoot !== false && !empty($_SERVER['SCRIPT_FILENAME']) && !empty($_SERVER['SCRIPT_NAME'])) {
        $scriptFile = realpath((string) $_SERVER['SCRIPT_FILENAME']);
        if ($scriptFile !== false) {
            $appRootNorm    = str_replace('\\', '/', rtrim($appRoot, '/\\'));
            $scriptFileNorm = str_replace('\\', '/', $scriptFile);
            $scriptNameNorm = str_replace('\\', '/', (string) $_SERVER['SCRIPT_NAME']);

            if (stripos($scriptFileNorm, $appRootNorm) === 0) {
                $relScript = substr($scriptFileNorm, strlen($appRootNorm));
                if ($relScript !== '' && str_ends_with($scriptNameNorm, $relScript)) {
                    $base = substr($scriptNameNorm, 0, -strlen($relScript));
                    return rtrim($base, '/');
                }
            }
        }
    }

    return '';
}

define('BASE_URL', detectBaseUrl());


const LAUNDRY_TYPES = [
    'Cuci Kering'  => 6000,
    'Cuci Setrika' => 8000,
    'Setrika'      => 5000,
    'Bed Cover'    => 25000,
    'Express'      => 12000,
];


const LAUNDRY_STATUSES = [
    'Proses',
    'Dicuci',
    'Siap Diambil',
    'Selesai',
];


const DEFAULT_ACCOUNTS = [
    ['nama' => 'Administrator', 'username' => 'admin', 'password' => 'admin123', 'role' => 'admin'],
    ['nama' => 'Kasir',         'username' => 'kasir', 'password' => 'kasir123', 'role' => 'kasir'],
];

require_once __DIR__ . '/database.php';


function baseUrl(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}


function redirect(string $path): never
{
    header('Location: ' . baseUrl($path));
    exit;
}


function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}


function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}


function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}


function verifyCsrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}


function requirePostCsrf(string $redirectPath): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        setFlash('danger', 'Metode permintaan tidak valid.');
        redirect($redirectPath);
    }

    $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    if (!verifyCsrf($token)) {
        setFlash('danger', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        redirect($redirectPath);
    }
}


function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}


function ensureDefaultAccounts(PDO $pdo): void
{
    $col = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if ($col && stripos((string) $col['Type'], 'kasir') === false) {
        $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir'");
    }

    $check  = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
    $insert = $pdo->prepare('INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)');

    foreach (DEFAULT_ACCOUNTS as $acc) {
        $check->execute([$acc['username']]);
        if ((int) $check->fetchColumn() === 0) {
            $insert->execute([
                $acc['nama'],
                $acc['username'],
                password_hash($acc['password'], PASSWORD_DEFAULT),
                $acc['role'],
            ]);
        }
    }
}


function isLoggedIn(): bool
{
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['id']);
}


function currentUser(): ?array
{
    return isLoggedIn() ? $_SESSION['user'] : null;
}


function currentRole(): string
{
    return isLoggedIn() ? (string) ($_SESSION['user']['role'] ?? '') : '';
}

function isAdmin(): bool
{
    return currentRole() === 'admin';
}


function roleLabel(?string $role = null): string
{
    $role = $role ?? currentRole();
    return $role === 'admin' ? 'Administrator' : 'Kasir';
}


function requireAuth(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses sistem.');
        redirect('login.php');
    }
}

function requireRole(array $roles): void
{
    requireAuth();
    if (!in_array(currentRole(), $roles, true)) {
        setFlash('danger', 'Anda tidak memiliki hak akses untuk fitur tersebut.');
        redirect('pages/dashboard.php');
    }
}


function formatRupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}


function formatBerat(float|int|string $berat): string
{
    $val = (float) $berat;
    $formatted = number_format($val, 2, ',', '.');
    $formatted = rtrim(rtrim($formatted, '0'), ',');
    return $formatted . ' kg';
}


function namaBulan(int $month): string
{
    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
    return $bulan[$month] ?? '-';
}


function formatTanggal(?string $date): string
{
    if (empty($date)) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . namaBulan($m) . ' ' . date('Y', $ts);
}


function formatDateTime(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return e($datetime);
    }
    $m = (int) date('n', $ts);
    return date('d', $ts) . ' ' . namaBulan($m) . ' ' . date('Y', $ts) . ', ' . date('H:i', $ts);
}


function statusLaundryBadge(string $status): string
{
    $map = [
        'Proses'       => ['class' => 'badge-status-proses', 'icon' => 'bi-hourglass-split'],
        'Dicuci'       => ['class' => 'badge-status-dicuci', 'icon' => 'bi-droplet-half'],
        'Siap Diambil' => ['class' => 'badge-status-siap', 'icon' => 'bi-bag-check'],
        'Selesai'      => ['class' => 'badge-status-selesai', 'icon' => 'bi-check-circle-fill'],
    ];

    $meta = $map[$status] ?? ['class' => 'bg-secondary text-white', 'icon' => 'bi-tag'];
    return sprintf(
        '<span class="status-badge %s"><i class="bi %s me-1"></i>%s</span>',
        $meta['class'],
        $meta['icon'],
        e($status)
    );
}


function statusBayarBadge(bool $isPaid): string
{
    if ($isPaid) {
        return '<span class="status-badge badge-pay-lunas"><i class="bi bi-check2-circle me-1"></i>Lunas</span>';
    }
    return '<span class="status-badge badge-pay-belum"><i class="bi bi-clock-history me-1"></i>Belum Lunas</span>';
}

function generateKodePelanggan(PDO $pdo): string
{
    $stmt = $pdo->query('SELECT COALESCE(MAX(id_pelanggan), 0) FROM pelanggan');
    $next = (int) $stmt->fetchColumn() + 1;

    do {
        $kode = sprintf('PLG-%04d', $next);
        $check = $pdo->prepare('SELECT COUNT(*) FROM pelanggan WHERE kode_pelanggan = ?');
        $check->execute([$kode]);
        $exists = (int) $check->fetchColumn() > 0;
        if ($exists) {
            $next++;
        }
    } while ($exists);

    return $kode;
}


function generateKodeTransaksi(PDO $pdo, ?string $tanggal = null): string
{
    $datePart = date('Ymd');
    if ($tanggal !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $datePart = str_replace('-', '', $tanggal);
    }

    $prefix = 'TRX-' . $datePart . '-';
    $stmt = $pdo->prepare('SELECT kode_transaksi FROM transaksi WHERE kode_transaksi LIKE ? ORDER BY kode_transaksi DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    $seq = 1;
    if (is_string($lastCode) && str_starts_with($lastCode, $prefix)) {
        $suffix = substr($lastCode, strlen($prefix));
        if (ctype_digit($suffix)) {
            $seq = (int) $suffix + 1;
        }
    }

    do {
        $kode = sprintf('%s%04d', $prefix, $seq);
        $check = $pdo->prepare('SELECT COUNT(*) FROM transaksi WHERE kode_transaksi = ?');
        $check->execute([$kode]);
        $exists = (int) $check->fetchColumn() > 0;
        if ($exists) {
            $seq++;
        }
    } while ($exists);

    return $kode;
}
