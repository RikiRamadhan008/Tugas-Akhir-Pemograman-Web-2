<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
requireAuth();

$pdo = getDB();

// Transaksi yang belum lunas untuk form pembayaran
$unpaidList = $pdo->query('
    SELECT
        t.id_transaksi,
        t.kode_transaksi,
        t.jenis_laundry,
        t.berat,
        t.total_harga,
        t.tanggal_masuk,
        t.status,
        p.nama_pelanggan
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
    WHERE pb.id_pembayaran IS NULL
    ORDER BY t.id_transaksi DESC
')->fetchAll();

// Pre-select transaksi jika berasal dari tombol "Bayar" (?transaksi=ID)
$preselectedId = isset($_GET['transaksi']) && ctype_digit((string) $_GET['transaksi'])
    ? (int) $_GET['transaksi']
    : 0;

// Filter status pembayaran pada daftar tagihan & riwayat
$filterBayar = trim((string) ($_GET['status_bayar'] ?? 'all'));
if (!in_array($filterBayar, ['all', 'lunas', 'belum'], true)) {
    $filterBayar = 'all';
}
$search = trim((string) ($_GET['q'] ?? ''));

$where  = [];
$params = [];

if ($filterBayar === 'lunas') {
    $where[] = 'pb.id_pembayaran IS NOT NULL';
} elseif ($filterBayar === 'belum') {
    $where[] = 'pb.id_pembayaran IS NULL';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[]  = '(t.kode_transaksi LIKE ? OR p.nama_pelanggan LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}

$sql = '
    SELECT
        t.id_transaksi,
        t.kode_transaksi,
        t.jenis_laundry,
        t.berat,
        t.total_harga,
        t.tanggal_masuk,
        t.status AS status_laundry,
        p.nama_pelanggan,
        pb.id_pembayaran,
        pb.total_tagihan,
        pb.uang_bayar,
        pb.kembalian,
        pb.tanggal_pembayaran
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY COALESCE(pb.tanggal_pembayaran, t.created_at) DESC, t.id_transaksi DESC';

$stmtRecords = $pdo->prepare($sql);
$stmtRecords->execute($params);
$records = $stmtRecords->fetchAll();

// Ringkasan pembayaran
$stats = $pdo->query('
    SELECT
        COUNT(t.id_transaksi) AS total_trx,
        COALESCE(SUM(CASE WHEN pb.id_pembayaran IS NOT NULL THEN 1 ELSE 0 END), 0) AS jumlah_lunas,
        COALESCE(SUM(CASE WHEN pb.id_pembayaran IS NULL THEN 1 ELSE 0 END), 0) AS jumlah_belum,
        COALESCE(SUM(pb.total_tagihan), 0) AS total_terbayar,
        COALESCE(SUM(CASE WHEN pb.id_pembayaran IS NULL THEN t.total_harga ELSE 0 END), 0) AS total_piutang
    FROM transaksi t
    LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
')->fetch();

$nowLocal = date('Y-m-d\TH:i');

$pageTitle  = 'Pembayaran';
$activeMenu = 'pembayaran';

require __DIR__ . '/../../includes/header.php';
?>

<!-- Ringkasan Pembayaran -->
<div class="row g-3 mb-4 no-print">
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Total Pendapatan Lunas</div>
                    <div class="stat-value" style="font-size: 1.28rem;"><?php echo e(formatRupiah($stats['total_terbayar'] ?? 0)); ?></div>
                    <div class="stat-sub"><?php echo (int) ($stats['jumlah_lunas'] ?? 0); ?> transaksi lunas</div>
                </div>
                <div class="stat-icon stat-icon-success"><i class="bi bi-check-circle-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Tagihan Belum Lunas</div>
                    <div class="stat-value" style="font-size: 1.28rem;"><?php echo e(formatRupiah($stats['total_piutang'] ?? 0)); ?></div>
                    <div class="stat-sub"><?php echo (int) ($stats['jumlah_belum'] ?? 0); ?> transaksi menunggu bayar</div>
                </div>
                <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Total Order Tercatat</div>
                    <div class="stat-value"><?php echo (int) ($stats['total_trx'] ?? 0); ?></div>
                    <div class="stat-sub">1 pembayaran maksimal per transaksi</div>
                </div>
                <div class="stat-icon stat-icon-accent"><i class="bi bi-credit-card-2-front-fill"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Form Pembayaran -->
    <div class="col-12 col-xl-4 no-print">
        <div class="card card-modern">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bi bi-cash-coin text-success"></i>
                    Proses Pembayaran
                </h2>
            </div>
            <div class="card-body">
                <?php if (empty($unpaidList)): ?>
                    <div class="alert alert-success small rounded-3 mb-0">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Seluruh transaksi saat ini sudah <strong>Lunas</strong>. Tidak ada tagihan yang menunggu pembayaran.
                    </div>
                <?php else: ?>
                    <form action="<?php echo e(baseUrl('actions/pembayaran.php')); ?>" method="POST" id="pembayaranForm">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="create">

                        <div class="mb-3">
                            <label for="id_transaksi_select" class="form-label">Pilih Transaksi Belum Lunas <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_transaksi_select" name="id_transaksi" required>
                                <option value="">-- Pilih Kode Transaksi --</option>
                                <?php foreach ($unpaidList as $u): ?>
                                    <option value="<?php echo (int) $u['id_transaksi']; ?>"
                                            data-kode="<?php echo e($u['kode_transaksi']); ?>"
                                            data-pelanggan="<?php echo e($u['nama_pelanggan']); ?>"
                                            data-total="<?php echo (float) $u['total_harga']; ?>"
                                            <?php echo $preselectedId === (int) $u['id_transaksi'] ? 'selected' : ''; ?>>
                                        <?php echo e($u['kode_transaksi'] . ' - ' . $u['nama_pelanggan'] . ' (' . formatRupiah($u['total_harga']) . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="pay_kode_transaksi" class="form-label">Kode Transaksi</label>
                                <input type="text" class="form-control" id="pay_kode_transaksi" readonly placeholder="-">
                            </div>
                            <div class="col-6">
                                <label for="pay_nama_pelanggan" class="form-label">Nama Pelanggan</label>
                                <input type="text" class="form-control" id="pay_nama_pelanggan" readonly placeholder="-">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="pay_total_tagihan_display" class="form-label">Total Tagihan</label>
                            <input type="text"
                                   class="form-control fw-bold"
                                   id="pay_total_tagihan_display"
                                   value="Rp 0"
                                   style="font-size: 1.05rem;"
                                   readonly>
                            <input type="hidden" id="pay_total_tagihan" value="0">
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="uang_bayar" class="form-label mb-0">Uang Pembayaran <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="btnUangPas">
                                    Isi Uang Pas
                                </button>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number"
                                       class="form-control"
                                       id="uang_bayar"
                                       name="uang_bayar"
                                       min="0"
                                       step="100"
                                       placeholder="Masukkan nominal uang diterima"
                                       required>
                            </div>
                            <div id="pay_kurang_warning" class="small text-danger mt-1 d-none"></div>
                        </div>

                        <div class="mb-3">
                            <label for="pay_kembalian_display" class="form-label">Kembalian</label>
                            <input type="text"
                                   class="form-control fw-bold"
                                   id="pay_kembalian_display"
                                   value="Rp 0"
                                   style="color: var(--ml-success);"
                                   readonly>
                            <div class="form-text">Rumus: Uang Pembayaran &minus; Total Tagihan.</div>
                        </div>

                        <div class="mb-4">
                            <label for="tanggal_pembayaran" class="form-label">Tanggal Pembayaran <span class="text-danger">*</span></label>
                            <input type="datetime-local"
                                   class="form-control"
                                   id="tanggal_pembayaran"
                                   name="tanggal_pembayaran"
                                   value="<?php echo e($nowLocal); ?>"
                                   required>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-ml-primary flex-fill" id="btnSubmitPembayaran">
                                <i class="bi bi-check2-circle me-1"></i>Simpan Pembayaran
                            </button>
                            <button type="reset" class="btn btn-outline-secondary" title="Reset Form">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Riwayat & Status Pembayaran -->
    <div class="col-12 col-xl-8">
        <div class="card card-modern">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bi bi-journal-check text-primary"></i>
                    Status & Riwayat Pembayaran
                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary ms-1">
                        <?php echo count($records); ?>
                    </span>
                </h2>

                <form method="GET" action="<?php echo e(baseUrl('pages/pembayaran/index.php')); ?>" class="d-flex flex-wrap gap-2 no-print">
                    <select name="status_bayar" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="all" <?php echo $filterBayar === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="belum" <?php echo $filterBayar === 'belum' ? 'selected' : ''; ?>>Belum Lunas</option>
                        <option value="lunas" <?php echo $filterBayar === 'lunas' ? 'selected' : ''; ?>>Lunas</option>
                    </select>
                    <div class="input-group input-group-sm" style="width: 220px;">
                        <input type="text"
                               class="form-control"
                               name="q"
                               value="<?php echo e($search); ?>"
                               placeholder="Cari kode / pelanggan...">
                        <button class="btn btn-ml-navy" type="submit" title="Cari">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if ($search !== '' || $filterBayar !== 'all'): ?>
                            <a href="<?php echo e(baseUrl('pages/pembayaran/index.php')); ?>" class="btn btn-outline-secondary" title="Reset">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-modern">
                    <thead>
                        <tr>
                            <th>Kode Transaksi</th>
                            <th>Pelanggan</th>
                            <th>Total Tagihan</th>
                            <th>Uang Bayar</th>
                            <th>Kembalian</th>
                            <th>Tgl Pembayaran</th>
                            <th>Status</th>
                            <th class="text-end no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="bi bi-wallet2"></i>
                                        <div class="fw-semibold mb-1">Belum ada data pembayaran</div>
                                        <div class="small">Data transaksi dan riwayat pembayaran akan tampil di sini.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($records as $row): ?>
                                <?php $isPaid = !empty($row['id_pembayaran']); ?>
                                <tr>
                                    <td><span class="code-pill"><?php echo e($row['kode_transaksi']); ?></span></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo e($row['nama_pelanggan']); ?></div>
                                        <small class="text-muted"><?php echo e($row['jenis_laundry']); ?> &middot; <?php echo e(formatBerat($row['berat'])); ?></small>
                                    </td>
                                    <td class="fw-semibold text-nowrap">
                                        <?php echo e(formatRupiah($row['total_harga'])); ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php echo $isPaid ? e(formatRupiah($row['uang_bayar'])) : '<span class="text-muted">-</span>'; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php echo $isPaid ? '<span class="text-success fw-medium">' . e(formatRupiah($row['kembalian'])) . '</span>' : '<span class="text-muted">-</span>'; ?>
                                    </td>
                                    <td class="text-nowrap small">
                                        <?php echo $isPaid ? e(formatDateTime($row['tanggal_pembayaran'])) : '<span class="text-muted">Belum dibayar</span>'; ?>
                                    </td>
                                    <td><?php echo statusBayarBadge($isPaid); ?></td>
                                    <td class="text-end text-nowrap no-print">
                                        <?php if ($isPaid): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#receiptModal"
                                                    data-kode="<?php echo e($row['kode_transaksi']); ?>"
                                                    data-pelanggan="<?php echo e($row['nama_pelanggan']); ?>"
                                                    data-jenis="<?php echo e($row['jenis_laundry']); ?>"
                                                    data-berat="<?php echo e(formatBerat($row['berat'])); ?>"
                                                    data-tagihan="<?php echo e(formatRupiah($row['total_tagihan'])); ?>"
                                                    data-bayar="<?php echo e(formatRupiah($row['uang_bayar'])); ?>"
                                                    data-kembalian="<?php echo e(formatRupiah($row['kembalian'])); ?>"
                                                    data-tanggal="<?php echo e(formatDateTime($row['tanggal_pembayaran'])); ?>">
                                                <i class="bi bi-printer me-1"></i>Struk
                                            </button>
                                        <?php else: ?>
                                            <a href="<?php echo e(baseUrl('pages/pembayaran/index.php?transaksi=' . (int) $row['id_transaksi'])); ?>"
                                               class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-cash-coin me-1"></i>Bayar
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Struk Pembayaran -->
<div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 no-print">
                <h5 class="modal-title fw-bold" id="receiptModalLabel">
                    <i class="bi bi-receipt me-2 text-primary"></i>Bukti Pembayaran
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center border-bottom pb-3 mb-3">
                    <h5 class="fw-bold mb-0">MYLAUNDRY</h5>
                    <small class="text-muted">Struk Pembayaran Resmi</small>
                </div>
                <table class="table table-sm table-borderless mb-0 small">
                    <tr>
                        <td class="text-muted">Kode Transaksi</td>
                        <td class="text-end fw-semibold" data-receipt="kode">-</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tanggal Bayar</td>
                        <td class="text-end" data-receipt="tanggal">-</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Pelanggan</td>
                        <td class="text-end fw-semibold" data-receipt="pelanggan">-</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Layanan</td>
                        <td class="text-end"><span data-receipt="jenis">-</span> (<span data-receipt="berat">-</span>)</td>
                    </tr>
                    <tr class="border-top">
                        <td class="pt-2 fw-semibold">Total Tagihan</td>
                        <td class="pt-2 text-end fw-bold" data-receipt="tagihan">-</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Uang Dibayar</td>
                        <td class="text-end" data-receipt="bayar">-</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Kembalian</td>
                        <td class="text-end fw-bold text-success" data-receipt="kembalian">-</td>
                    </tr>
                    <tr>
                        <td class="text-muted">Status</td>
                        <td class="text-end"><span class="badge bg-success">LUNAS</span></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer border-0 pt-0 no-print">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-ml-primary" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i>Cetak Struk
                </button>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
