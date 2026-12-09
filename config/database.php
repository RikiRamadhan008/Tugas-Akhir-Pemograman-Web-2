<?php
declare(strict_types=1);

define('DB_HOST', getenv('MYLAUNDRY_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('MYLAUNDRY_DB_PORT') ?: '3306');
define('DB_NAME', getenv('MYLAUNDRY_DB_NAME') ?: 'db_mylaundry');
define('DB_USER', getenv('MYLAUNDRY_DB_USER') ?: 'root');
define('DB_PASS', getenv('MYLAUNDRY_DB_PASS') !== false ? (string) getenv('MYLAUNDRY_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[MyLaundry DB Error] ' . $e->getMessage());
        http_response_code(500);
        ?>
        <!DOCTYPE html>
        <html lang="id" data-bs-theme="dark">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Koneksi Database Gagal - MyLaundry</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body {
                    min-height: 100vh;
                    background: radial-gradient(ellipse at 50% 0%, #1F2A52 0%, #1A2040 40%, #181A33 100%);
                    color: #E6ECF7;
                }
                .db-err-card {
                    background: linear-gradient(180deg, #14264A 0%, #13213F 100%);
                    border: 1px solid rgba(57, 115, 200, 0.28);
                    border-radius: 14px;
                    max-width: 520px;
                    width: 100%;
                }
            </style>
        </head>
        <body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
            <div class="card db-err-card shadow-lg">
                <div class="card-body p-4 text-center">
                    <div class="mb-3 text-danger" style="font-size: 2.5rem;">&#9888;</div>
                    <h4 class="fw-bold mb-2 text-white">Koneksi Database Gagal</h4>
                    <p class="small mb-3" style="color: #9AA6C0;">
                        Aplikasi tidak dapat terhubung ke database <code><?php echo htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8'); ?></code>.
                        Pastikan layanan MySQL aktif dan file <code>database/db_mylaundry.sql</code> sudah diimpor.
                    </p>
                    <p class="small mb-0" style="color: #9AA6C0;">
                        Periksa konfigurasi koneksi pada <code>config/database.php</code>.
                    </p>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
