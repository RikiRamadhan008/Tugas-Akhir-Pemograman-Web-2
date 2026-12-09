<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
requireRole(['admin']);

$pdo = getDB();

$currentYear = (int) date('Y');
$selectedYear = isset($_GET['tahun']) && ctype_digit((string) $_GET['tahun'])
    ? (int) $_GET['tahun']
    : $currentYear;
if ($selectedYear < 2000 || $selectedYear > 2100) {
    $selectedYear = $currentYear;
}

$selectedMonth = isset($_GET['bulan']) && ctype_digit((string) $_GET['bulan'])
    ? (int) $_GET['bulan']
    : 0; // 0 = Semua bulan
if ($selectedMonth < 0 || $selectedMonth > 12) {
    $selectedMonth = 0;
}

// Tahun tersedia dari database
$yearsStmt = $pdo->query("
    SELECT DISTINCT yr FROM (
        SELECT YEAR(tanggal_masuk) AS yr FROM transaksi
        UNION
        SELECT YEAR(tanggal_pembayaran) AS yr FROM pembayaran
    ) AS y
    WHERE yr IS NOT NULL
    ORDER BY yr DESC
");
$availableYears = array_map('intval', $yearsStmt->fetchAll(PDO::FETCH_COLUMN));
if (!in_array($currentYear, $availableYears, true)) {
    $availableYears[] = $currentYear;
}
if (!in_array($selectedYear, $availableYears, true)) {
    $availableYears[] = $selectedYear;
}
rsort($availableYears);

// 1. Agregasi transaksi per bulan
$stmtTrx = $pdo->prepare("
    SELECT
        MONTH(tanggal_masuk) AS bulan,
        COUNT(*) AS total_transaksi,
        COUNT(DISTINCT id_pelanggan) AS total_pelanggan,
        COALESCE(SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END), 0) AS jumlah_selesai,
        COALESCE(SUM(CASE WHEN status IN ('Proses', 'Dicuci', 'Siap Diambil') THEN 1 ELSE 0 END), 0) AS jumlah_proses
    FROM transaksi
    WHERE YEAR(tanggal_masuk) = ?
    GROUP BY MONTH(tanggal_masuk)
");
$stmtTrx->execute([$selectedYear]);
$trxByMonth = [];
foreach ($stmtTrx->fetchAll() as $row) {
    $trxByMonth[(int) $row['bulan']] = $row;
}

// 2. Agregasi pendapatan pembayaran lunas per bulan
$stmtPay = $pdo->prepare("
    SELECT
        MONTH(tanggal_pembayaran) AS bulan,
        COALESCE(SUM(total_tagihan), 0) AS total_pendapatan
    FROM pembayaran
    WHERE YEAR(tanggal_pembayaran) = ?
    GROUP BY MONTH(tanggal_pembayaran)
");
$stmtPay->execute([$selectedYear]);
$payByMonth = [];
foreach ($stmtPay->fetchAll() as $row) {
    $payByMonth[(int) $row['bulan']] = (float) $row['total_pendapatan'];
}

// 3. Total pelanggan unik pada periode filter (agar grand total akurat)
if ($selectedMonth > 0) {
    $stmtDistinct = $pdo->prepare('SELECT COUNT(DISTINCT id_pelanggan) FROM transaksi WHERE YEAR(tanggal_masuk) = ? AND MONTH(tanggal_masuk) = ?');
    $stmtDistinct->execute([$selectedYear, $selectedMonth]);
} else {
    $stmtDistinct = $pdo->prepare('SELECT COUNT(DISTINCT id_pelanggan) FROM transaksi WHERE YEAR(tanggal_masuk) = ?');
    $stmtDistinct->execute([$selectedYear]);
}
$grandPelangganUnik = (int) $stmtDistinct->fetchColumn();

// Susun baris laporan (1 bulan jika difilter, atau 12 bulan untuk tahun terpilih)
$monthsToShow = $selectedMonth > 0 ? [$selectedMonth] : range(1, 12);
$monthlyRows  = [];

$grandTransaksi  = 0;
$grandPendapatan = 0.0;
$grandSelesai    = 0;
$grandProses     = 0;

foreach ($monthsToShow as $m) {
    $tData = $trxByMonth[$m] ?? null;
    $trxCount   = $tData ? (int) $tData['total_transaksi'] : 0;
    $plgCount   = $tData ? (int) $tData['total_pelanggan'] : 0;
    $selesai    = $tData ? (int) $tData['jumlah_selesai'] : 0;
    $proses     = $tData ? (int) $tData['jumlah_proses'] : 0;
    $pendapatan = $payByMonth[$m] ?? 0.0;

    $monthlyRows[] = [
        'bulan_num'        => $m,
        'bulan_nama'       => namaBulan($m),
        'total_transaksi'  => $trxCount,
        'total_pelanggan'  => $plgCount,
        'total_pendapatan' => $pendapatan,
        'jumlah_selesai'   => $selesai,
        'jumlah_proses'    => $proses,
    ];

    $grandTransaksi  += $trxCount;
    $grandPendapatan += $pendapatan;
    $grandSelesai    += $selesai;
    $grandProses     += $proses;
}

$periodeLabel = $selectedMonth > 0
    ? namaBulan($selectedMonth) . ' ' . $selectedYear
    : 'Tahun ' . $selectedYear . ' (Januari – Desember)';

$pageTitle  = 'Laporan Bulanan';
$activeMenu = 'laporan_bulanan';

require __DIR__ . '/../../includes/header.php';
?>

<!-- Header Cetak Khusus Print -->
<div class="print-header">
    <div class="d-flex justify-content-between align-items-end">
        <div>
            <h3 class="fw-bold mb-1"><?php echo e(APP_NAME); ?></h3>
            <div class="fw-semibold">LAPORAN REKAPITULASI BULANAN</div>
            <div class="small text-muted">Periode: <?php echo e($periodeLabel); ?></div>
        </div>
        <div class="text-end small text-muted">
            Dicetak pada:<br>
            <strong><?php echo e(formatDateTime(date('Y-m-d H:i:s'))); ?></strong>
        </div>
    </div>
</div>

<!-- Filter Bulan & Tahun -->
<div class="card card-modern mb-4 no-print">
    <div class="card-header">
        <h2 class="card-title">
            <i class="bi bi-calendar2-range-fill text-primary"></i>
            Filter Laporan Bulanan
        </h2>
        <button type="button" class="btn btn-ml-navy btn-sm" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i>Cetak Laporan
        </button>
    </div>
    <div class="card-body">
        <form method="GET" action="<?php echo e(baseUrl('pages/laporan/bulanan.php')); ?>" class="row g-3 align-items-end">
            <div class="col-12 col-sm-5 col-md-4">
                <label for="bulan" class="form-label">Bulan</label>
                <select class="form-select" id="bulan" name="bulan">
                    <option value="0" <?php echo $selectedMonth === 0 ? 'selected' : ''; ?>>Semua Bulan (Januari – Desember)</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo $selectedMonth === $m ? 'selected' : ''; ?>>
                            <?php echo e(namaBulan($m)); ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-12 col-sm-4 col-md-3">
                <label for="tahun" class="form-label">Tahun</label>
                <select class="form-select" id="tahun" name="tahun">
                    <?php foreach ($availableYears as $yr): ?>
                        <option value="<?php echo $yr; ?>" <?php echo $selectedYear === $yr ? 'selected' : ''; ?>>
                            <?php echo $yr; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-3 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-ml-primary flex-fill">
                    <i class="bi bi-search me-1"></i>Tampilkan
                </button>
                <a href="<?php echo e(baseUrl('pages/laporan/bulanan.php')); ?>" class="btn btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Ringkasan Periode -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl">
        <div class="stat-card">
            <div class="stat-label">Total Transaksi</div>
            <div class="stat-value"><?php echo number_format($grandTransaksi, 0, ',', '.'); ?></div>
            <div class="stat-sub"><?php echo e($periodeLabel); ?></div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="stat-card">
            <div class="stat-label">Pelanggan Aktif</div>
            <div class="stat-value"><?php echo number_format($grandPelangganUnik, 0, ',', '.'); ?></div>
            <div class="stat-sub">Pelanggan unik bertransaksi</div>
        </div>
    </div>
    <div class="col-12 col-xl">
        <div class="stat-card">
            <div class="stat-label">Total Pendapatan</div>
            <div class="stat-value text-success" style="font-size: 1.22rem;"><?php echo e(formatRupiah($grandPendapatan)); ?></div>
            <div class="stat-sub">Total pembayaran lunas</div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="stat-card">
            <div class="stat-label">Laundry Selesai</div>
            <div class="stat-value"><?php echo number_format($grandSelesai, 0, ',', '.'); ?></div>
            <div class="stat-sub">Berstatus Selesai</div>
        </div>
    </div>
    <div class="col-6 col-xl">
        <div class="stat-card">
            <div class="stat-label">Dalam Proses</div>
            <div class="stat-value"><?php echo number_format($grandProses, 0, ',', '.'); ?></div>
            <div class="stat-sub">Proses / Dicuci / Siap</div>
        </div>
    </div>
</div>

<!-- Tabel Laporan Bulanan -->
<div class="card card-modern">
    <div class="card-header">
        <h2 class="card-title">
            <i class="bi bi-bar-chart-line-fill text-primary"></i>
            Rekapitulasi Bulanan &mdash; <?php echo e($periodeLabel); ?>
        </h2>
    </div>
    <div class="table-responsive">
        <table class="table table-modern">
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th class="text-center">Total Transaksi</th>
                    <th class="text-center">Total Pelanggan</th>
                    <th class="text-end">Total Pendapatan</th>
                    <th class="text-center">Laundry Selesai</th>
                    <th class="text-center">Dalam Proses</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($monthlyRows as $row): ?>
                    <tr>
                        <td class="fw-semibold">
                            <?php echo e($row['bulan_nama'] . ' ' . $selectedYear); ?>
                        </td>
                        <td class="text-center">
                            <span class="fw-semibold"><?php echo number_format($row['total_transaksi'], 0, ',', '.'); ?></span>
                        </td>
                        <td class="text-center">
                            <?php echo number_format($row['total_pelanggan'], 0, ',', '.'); ?>
                        </td>
                        <td class="text-end fw-semibold text-nowrap" style="color: var(--ml-success);">
                            <?php echo e(formatRupiah($row['total_pendapatan'])); ?>
                        </td>
                        <td class="text-center">
                            <span class="status-badge badge-status-selesai">
                                <?php echo number_format($row['jumlah_selesai'], 0, ',', '.'); ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="status-badge badge-status-proses">
                                <?php echo number_format($row['jumlah_proses'], 0, ',', '.'); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td>TOTAL KESELURUHAN</td>
                    <td class="text-center"><?php echo number_format($grandTransaksi, 0, ',', '.'); ?></td>
                    <td class="text-center" title="Jumlah pelanggan unik selama periode terpilih">
                        <?php echo number_format($grandPelangganUnik, 0, ',', '.'); ?> <small class="fw-normal text-muted">(unik)</small>
                    </td>
                    <td class="text-end text-nowrap" style="color: var(--ml-success);"><?php echo e(formatRupiah($grandPendapatan)); ?></td>
                    <td class="text-center"><?php echo number_format($grandSelesai, 0, ',', '.'); ?></td>
                    <td class="text-center"><?php echo number_format($grandProses, 0, ',', '.'); ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
