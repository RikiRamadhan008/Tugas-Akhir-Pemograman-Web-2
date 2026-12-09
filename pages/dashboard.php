<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAuth();

$pdo = getDB();

// 1. Statistik Utama (Dinamis dari Database)
$totalPelanggan = (int) $pdo->query('SELECT COUNT(*) FROM pelanggan')->fetchColumn();

$trxSummary = $pdo->query("
    SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total_harga), 0) AS total_nilai_order,
        COALESCE(SUM(CASE WHEN status IN ('Proses', 'Dicuci') THEN 1 ELSE 0 END), 0) AS sedang_diproses,
        COALESCE(SUM(CASE WHEN status = 'Siap Diambil' THEN 1 ELSE 0 END), 0) AS siap_diambil,
        COALESCE(SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END), 0) AS sudah_diambil
    FROM transaksi
")->fetch();

$totalTransaksi  = (int) ($trxSummary['total_transaksi'] ?? 0);
$totalNilaiOrder = (float) ($trxSummary['total_nilai_order'] ?? 0);
$sedangDiproses  = (int) ($trxSummary['sedang_diproses'] ?? 0);
$siapDiambil     = (int) ($trxSummary['siap_diambil'] ?? 0);
$sudahDiambil    = (int) ($trxSummary['sudah_diambil'] ?? 0);

$paySummary = $pdo->query('SELECT COUNT(*) AS jumlah_lunas, COALESCE(SUM(total_tagihan), 0) AS total_lunas FROM pembayaran')->fetch();
$totalLunas  = (float) ($paySummary['total_lunas'] ?? 0);

// Daftar estimasi layanan dari master LAUNDRY_TYPES
$estimasiLayanan = [
    'Cuci Kering'  => 'Estimasi: 2 hari',
    'Cuci Setrika' => 'Estimasi: 2 hari',
    'Setrika'      => 'Estimasi: 1 hari',
    'Bed Cover'    => 'Estimasi: 3 hari',
    'Express'      => 'Estimasi: Selesai hari sama',
];
$featuredLayanan = ['Cuci Kering', 'Cuci Setrika', 'Setrika', 'Express'];

// 2. Tabel Transaksi Terbaru (10 data terakhir)
$recentTransactions = $pdo->query('
    SELECT
        t.id_transaksi,
        t.kode_transaksi,
        t.jenis_laundry,
        t.berat,
        t.total_harga,
        t.tanggal_masuk,
        t.tanggal_selesai,
        t.status,
        p.nama_pelanggan,
        p.no_hp,
        pb.id_pembayaran
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
    ORDER BY t.id_transaksi DESC
    LIMIT 10
')->fetchAll();

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<!-- Header Dashboard -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h2 class="dash-heading mb-1">Dashboard</h2>
        <p class="dash-subheading mb-0">Ringkasan data aktual MyLaundry</p>
    </div>
    <a href="<?php echo e(baseUrl('pages/dashboard.php')); ?>" class="btn btn-dash-refresh">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
    </a>
</div>

<!-- 6 Kartu Statistik (2x3 Grid) -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="dash-stat-card dash-accent-blue">
            <div class="dash-stat-top">
                <i class="bi bi-people"></i>
                <span>Total Pelanggan</span>
            </div>
            <div class="dash-stat-num"><?php echo number_format($totalPelanggan, 0, ',', '.'); ?></div>
            <div class="dash-stat-desc">Klik untuk kelola pelanggan</div>
        </a>
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="dash-stat-card dash-accent-cyan">
            <div class="dash-stat-top">
                <i class="bi bi-receipt"></i>
                <span>Total Transaksi</span>
            </div>
            <div class="dash-stat-num"><?php echo number_format($totalTransaksi, 0, ',', '.'); ?></div>
            <div class="dash-stat-desc">Klik untuk lihat transaksi</div>
        </a>
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?php echo e(baseUrl('pages/pembayaran/index.php')); ?>" class="dash-stat-card dash-accent-green">
            <div class="dash-stat-top">
                <i class="bi bi-coin"></i>
                <span>Total Pendapatan</span>
            </div>
            <div class="dash-stat-num"><?php echo e(formatRupiah($totalNilaiOrder)); ?></div>
            <div class="dash-stat-desc">Sudah dibayar (Lunas): <?php echo e(formatRupiah($totalLunas)); ?></div>
        </a>
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?php echo e(baseUrl('pages/transaksi/index.php?status=Proses')); ?>" class="dash-stat-card dash-accent-orange">
            <div class="dash-stat-top">
                <i class="bi bi-hourglass-split"></i>
                <span>Sedang Diproses</span>
            </div>
            <div class="dash-stat-num"><?php echo number_format($sedangDiproses, 0, ',', '.'); ?></div>
            <div class="dash-stat-desc">Status Proses / Dicuci</div>
        </a>
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?php echo e(baseUrl('pages/transaksi/index.php?status=' . urlencode('Siap Diambil'))); ?>" class="dash-stat-card dash-accent-purple">
            <div class="dash-stat-top">
                <i class="bi bi-check-circle"></i>
                <span>Selesai</span>
            </div>
            <div class="dash-stat-num"><?php echo number_format($siapDiambil, 0, ',', '.'); ?></div>
            <div class="dash-stat-desc">Laundry siap diambil</div>
        </a>
    </div>

    <div class="col-12 col-md-6 col-xl-4">
        <a href="<?php echo e(baseUrl('pages/transaksi/index.php?status=Selesai')); ?>" class="dash-stat-card dash-accent-slate">
            <div class="dash-stat-top">
                <i class="bi bi-box-seam"></i>
                <span>Sudah Diambil</span>
            </div>
            <div class="dash-stat-num"><?php echo number_format($sudahDiambil, 0, ',', '.'); ?></div>
            <div class="dash-stat-desc">Laundry yang sudah diambil pelanggan</div>
        </a>
    </div>
</div>

<!-- Informasi Harga Laundry & Akses Cepat -->
<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card card-modern h-100">
            <div class="card-header">
                <h2 class="card-title">Informasi Harga Laundry</h2>
                <button type="button" class="btn btn-sm btn-dash-refresh py-1 px-3" data-bs-toggle="modal" data-bs-target="#hargaLaundryModal">
                    Lihat Semua
                </button>
            </div>
            <div class="card-body">
                <?php foreach ($featuredLayanan as $nama): ?>
                    <div class="price-list-item">
                        <div>
                            <div class="price-item-name"><?php echo e($nama); ?></div>
                            <div class="price-item-est"><?php echo e($estimasiLayanan[$nama] ?? 'Estimasi: 2 hari'); ?></div>
                        </div>
                        <div class="price-item-val"><?php echo e(formatRupiah(LAUNDRY_TYPES[$nama] ?? 0)); ?>/Kg</div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card card-modern h-100">
            <div class="card-header">
                <h2 class="card-title">Akses Cepat</h2>
            </div>
            <div class="card-body d-flex align-items-center">
                <div class="row g-3 w-100">
                    <div class="col-12 col-sm-6">
                        <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="btn-quick-action qa-blue">
                            <i class="bi bi-plus-lg"></i>
                            <span>Pelanggan Baru</span>
                        </a>
                    </div>
                    <div class="col-12 col-sm-6">
                        <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="btn-quick-action qa-cyan">
                            <i class="bi bi-receipt"></i>
                            <span>Transaksi Baru</span>
                        </a>
                    </div>
                    <div class="col-12 col-sm-6">
                        <a href="<?php echo e(baseUrl('pages/pembayaran/index.php')); ?>" class="btn-quick-action qa-green">
                            <i class="bi bi-credit-card"></i>
                            <span>Pembayaran</span>
                        </a>
                    </div>
                    <div class="col-12 col-sm-6">
                        <?php if (isAdmin()): ?>
                            <a href="<?php echo e(baseUrl('pages/laporan/transaksi.php')); ?>" class="btn-quick-action qa-purple">
                                <i class="bi bi-bar-chart-fill"></i>
                                <span>Laporan</span>
                            </a>
                        <?php else: ?>
                            <span class="btn-quick-action qa-purple opacity-50" style="cursor: not-allowed;" title="Hanya dapat diakses oleh Administrator">
                                <i class="bi bi-lock-fill"></i>
                                <span>Laporan</span>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Transaksi Terbaru -->
<div class="card card-modern">
    <div class="card-header">
        <h2 class="card-title">
            <i class="bi bi-clock-history text-primary"></i>
            Transaksi Terbaru
        </h2>
        <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="btn btn-sm btn-outline-primary">
            Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-modern">
            <thead>
                <tr>
                    <th>Kode Transaksi</th>
                    <th>Pelanggan</th>
                    <th>Jenis Laundry</th>
                    <th>Berat</th>
                    <th>Total Harga</th>
                    <th>Tanggal Masuk</th>
                    <th>Pembayaran</th>
                    <th>Status Laundry</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentTransactions)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <div class="fw-semibold mb-1">Belum ada transaksi tercatat</div>
                                <div class="small">Mulai tambahkan pelanggan dan buat transaksi laundry pertama Anda.</div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentTransactions as $trx): ?>
                        <?php $isPaid = !empty($trx['id_pembayaran']); ?>
                        <tr>
                            <td><span class="code-pill"><?php echo e($trx['kode_transaksi']); ?></span></td>
                            <td>
                                <div class="fw-semibold"><?php echo e($trx['nama_pelanggan']); ?></div>
                                <small class="text-muted"><?php echo e($trx['no_hp']); ?></small>
                            </td>
                            <td><?php echo e($trx['jenis_laundry']); ?></td>
                            <td><?php echo e(formatBerat($trx['berat'])); ?></td>
                            <td class="fw-semibold"><?php echo e(formatRupiah($trx['total_harga'])); ?></td>
                            <td><?php echo e(formatTanggal($trx['tanggal_masuk'])); ?></td>
                            <td><?php echo statusBayarBadge($isPaid); ?></td>
                            <td><?php echo statusLaundryBadge($trx['status']); ?></td>
                            <td class="text-end text-nowrap">
                                <?php if (!$isPaid): ?>
                                    <a href="<?php echo e(baseUrl('pages/pembayaran/index.php?transaksi=' . (int) $trx['id_transaksi'])); ?>"
                                       class="btn btn-sm btn-outline-success" title="Proses Pembayaran">
                                        <i class="bi bi-cash-coin me-1"></i>Bayar
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo e(baseUrl('pages/transaksi/index.php?edit=' . (int) $trx['id_transaksi'])); ?>"
                                   class="btn btn-sm btn-outline-primary btn-icon" title="Edit Transaksi">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Daftar Harga Lengkap -->
<div class="modal fade" id="hargaLaundryModal" tabindex="-1" aria-labelledby="hargaLaundryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="hargaLaundryModalLabel">
                    <i class="bi bi-tags-fill me-2 text-primary"></i>Daftar Harga Layanan Laundry
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body py-3">
                <?php foreach (LAUNDRY_TYPES as $nama => $harga): ?>
                    <div class="price-list-item">
                        <div>
                            <div class="price-item-name"><?php echo e($nama); ?></div>
                            <div class="price-item-est"><?php echo e($estimasiLayanan[$nama] ?? 'Estimasi: 2 hari'); ?></div>
                        </div>
                        <div class="price-item-val"><?php echo e(formatRupiah($harga)); ?>/Kg</div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">Tutup</button>
                <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="btn btn-ml-primary px-4">
                    <i class="bi bi-plus-circle me-1"></i>Buat Transaksi
                </a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
