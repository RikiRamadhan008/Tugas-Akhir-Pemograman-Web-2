<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
requireRole(['admin']);

$pdo = getDB();

// Filter tanggal (default bulan berjalan)
$defaultStart = date('Y-m-01');
$defaultEnd   = date('Y-m-d');

$startDate = trim((string) ($_GET['tanggal_mulai'] ?? $defaultStart));
$endDate   = trim((string) ($_GET['tanggal_selesai'] ?? $defaultEnd));
$status    = trim((string) ($_GET['status'] ?? ''));
$jenis     = trim((string) ($_GET['jenis_laundry'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = $defaultStart;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = $defaultEnd;
}
if ($endDate < $startDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$where  = ['t.tanggal_masuk BETWEEN ? AND ?'];
$params = [$startDate, $endDate];

if ($status !== '' && in_array($status, LAUNDRY_STATUSES, true)) {
    $where[]  = 't.status = ?';
    $params[] = $status;
}

if ($jenis !== '' && array_key_exists($jenis, LAUNDRY_TYPES)) {
    $where[]  = 't.jenis_laundry = ?';
    $params[] = $jenis;
}

$sql = '
    SELECT
        t.kode_transaksi,
        t.jenis_laundry,
        t.berat,
        t.harga_per_kg,
        t.total_harga,
        t.status,
        t.tanggal_masuk,
        t.tanggal_selesai,
        p.nama_pelanggan,
        p.kode_pelanggan,
        pb.id_pembayaran
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY t.tanggal_masuk DESC, t.id_transaksi DESC
';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Hitung ringkasan periode
$totalCount   = count($rows);
$totalBerat   = 0.0;
$totalNominal = 0.0;
$totalLunas   = 0.0;

foreach ($rows as $r) {
    $totalBerat   += (float) $r['berat'];
    $totalNominal += (float) $r['total_harga'];
    if (!empty($r['id_pembayaran'])) {
        $totalLunas += (float) $r['total_harga'];
    }
}

$pageTitle  = 'Laporan Transaksi';
$activeMenu = 'laporan_transaksi';

require __DIR__ . '/../../includes/header.php';
?>

<!-- Header Cetak Khusus Print -->
<div class="print-header">
    <div class="d-flex justify-content-between align-items-end">
        <div>
            <h3 class="fw-bold mb-1"><?php echo e(APP_NAME); ?></h3>
            <div class="fw-semibold">LAPORAN TRANSAKSI LAUNDRY</div>
            <div class="small text-muted">
                Periode: <?php echo e(formatTanggal($startDate)); ?> s/d <?php echo e(formatTanggal($endDate)); ?>
                <?php if ($status !== ''): ?> | Status: <?php echo e($status); ?><?php endif; ?>
                <?php if ($jenis !== ''): ?> | Jenis: <?php echo e($jenis); ?><?php endif; ?>
            </div>
        </div>
        <div class="text-end small text-muted">
            Dicetak pada:<br>
            <strong><?php echo e(formatDateTime(date('Y-m-d H:i:s'))); ?></strong>
        </div>
    </div>
</div>

<!-- Filter Laporan -->
<div class="card card-modern mb-4 no-print">
    <div class="card-header">
        <h2 class="card-title">
            <i class="bi bi-funnel-fill text-primary"></i>
            Filter Laporan Transaksi
        </h2>
        <button type="button" class="btn btn-ml-navy btn-sm" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i>Cetak Laporan
        </button>
    </div>
    <div class="card-body">
        <form method="GET" action="<?php echo e(baseUrl('pages/laporan/transaksi.php')); ?>" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label for="tanggal_mulai" class="form-label">Dari Tanggal</label>
                <input type="date" class="form-control" id="tanggal_mulai" name="tanggal_mulai" value="<?php echo e($startDate); ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label for="tanggal_selesai" class="form-label">Sampai Tanggal</label>
                <input type="date" class="form-control" id="tanggal_selesai" name="tanggal_selesai" value="<?php echo e($endDate); ?>" required>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="jenis_laundry" class="form-label">Jenis Laundry</label>
                <select class="form-select" id="jenis_laundry" name="jenis_laundry">
                    <option value="">Semua Jenis</option>
                    <?php foreach (array_keys(LAUNDRY_TYPES) as $j): ?>
                        <option value="<?php echo e($j); ?>" <?php echo $jenis === $j ? 'selected' : ''; ?>><?php echo e($j); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label for="status" class="form-label">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    <?php foreach (LAUNDRY_STATUSES as $st): ?>
                        <option value="<?php echo e($st); ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-ml-primary flex-fill">
                    <i class="bi bi-search me-1"></i>Tampilkan
                </button>
                <a href="<?php echo e(baseUrl('pages/laporan/transaksi.php')); ?>" class="btn btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Ringkasan -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-label">Jumlah Transaksi</div>
            <div class="stat-value"><?php echo number_format($totalCount, 0, ',', '.'); ?></div>
            <div class="stat-sub">Periode terpilih</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-label">Total Berat</div>
            <div class="stat-value"><?php echo e(formatBerat($totalBerat)); ?></div>
            <div class="stat-sub">Akumulasi cucian</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-label">Total Nilai Order</div>
            <div class="stat-value" style="font-size: 1.2rem;"><?php echo e(formatRupiah($totalNominal)); ?></div>
            <div class="stat-sub">Semua transaksi filter</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-label">Sudah Dibayar (Lunas)</div>
            <div class="stat-value text-success" style="font-size: 1.2rem;"><?php echo e(formatRupiah($totalLunas)); ?></div>
            <div class="stat-sub">Realisasi kas masuk</div>
        </div>
    </div>
</div>

<!-- Tabel Laporan Transaksi -->
<div class="card card-modern">
    <div class="card-header">
        <h2 class="card-title">
            <i class="bi bi-file-earmark-text-fill text-primary"></i>
            Data Laporan Transaksi
            <span class="small fw-normal text-muted ms-1">
                (<?php echo e(formatTanggal($startDate)); ?> &ndash; <?php echo e(formatTanggal($endDate)); ?>)
            </span>
        </h2>
    </div>
    <div class="table-responsive">
        <table class="table table-modern">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Transaksi</th>
                    <th>Nama Pelanggan</th>
                    <th>Jenis Laundry</th>
                    <th class="text-end">Berat</th>
                    <th class="text-end">Total Harga</th>
                    <th>Status Laundry</th>
                    <th>Pembayaran</th>
                    <th>Tanggal Transaksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="bi bi-file-earmark-x"></i>
                                <div class="fw-semibold mb-1">Tidak ada transaksi pada periode ini</div>
                                <div class="small">Ubah rentang tanggal atau kriteria filter untuk melihat data lain.</div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $index => $r): ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><span class="code-pill"><?php echo e($r['kode_transaksi']); ?></span></td>
                            <td>
                                <div class="fw-semibold"><?php echo e($r['nama_pelanggan']); ?></div>
                                <small class="text-muted"><?php echo e($r['kode_pelanggan']); ?></small>
                            </td>
                            <td><?php echo e($r['jenis_laundry']); ?></td>
                            <td class="text-end text-nowrap"><?php echo e(formatBerat($r['berat'])); ?></td>
                            <td class="text-end fw-semibold text-nowrap">
                                <?php echo e(formatRupiah($r['total_harga'])); ?>
                            </td>
                            <td><?php echo statusLaundryBadge($r['status']); ?></td>
                            <td><?php echo statusBayarBadge(!empty($r['id_pembayaran'])); ?></td>
                            <td class="text-nowrap"><?php echo e(formatTanggal($r['tanggal_masuk'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="4" class="text-end">TOTAL</td>
                        <td class="text-end text-nowrap"><?php echo e(formatBerat($totalBerat)); ?></td>
                        <td class="text-end text-nowrap"><?php echo e(formatRupiah($totalNominal)); ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
