<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
requireAuth();

$pdo = getDB();

// Ambil semua pelanggan untuk dropdown
$pelangganOptions = $pdo->query('SELECT id_pelanggan, kode_pelanggan, nama_pelanggan, no_hp FROM pelanggan ORDER BY nama_pelanggan ASC')->fetchAll();

// Mode edit jika parameter ?edit=ID tersedia
$editTrx = null;
$editIsPaid = false;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = $pdo->prepare('
        SELECT t.*, pb.id_pembayaran
        FROM transaksi t
        LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
        WHERE t.id_transaksi = ?
        LIMIT 1
    ');
    $stmtEdit->execute([$editId]);
    $editTrx = $stmtEdit->fetch() ?: null;
    if ($editTrx === null) {
        setFlash('warning', 'Data transaksi yang akan diedit tidak ditemukan.');
        redirect('pages/transaksi/index.php');
    }
    $editIsPaid = !empty($editTrx['id_pembayaran']);
}

$isEdit = $editTrx !== null;
$today  = date('Y-m-d');
$defaultSelesai = date('Y-m-d', strtotime('+2 days'));
$kodeTransaksiPreview = $isEdit ? (string) $editTrx['kode_transaksi'] : generateKodeTransaksi($pdo, $today);

$selectedJenis = $isEdit ? (string) $editTrx['jenis_laundry'] : 'Cuci Setrika';
$defaultHarga  = $isEdit ? (float) $editTrx['harga_per_kg'] : (float) (LAUNDRY_TYPES[$selectedJenis] ?? 8000);
$defaultBerat  = $isEdit ? (float) $editTrx['berat'] : 1;

// Filter & pencarian daftar transaksi
$search       = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));

$where  = [];
$params = [];

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[]  = '(t.kode_transaksi LIKE ? OR p.nama_pelanggan LIKE ? OR t.jenis_laundry LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($filterStatus !== '' && in_array($filterStatus, LAUNDRY_STATUSES, true)) {
    $where[]  = 't.status = ?';
    $params[] = $filterStatus;
}

$sql = '
    SELECT
        t.*,
        p.kode_pelanggan,
        p.nama_pelanggan,
        p.no_hp,
        pb.id_pembayaran
    FROM transaksi t
    INNER JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
    LEFT JOIN pembayaran pb ON pb.id_transaksi = t.id_transaksi
';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY t.id_transaksi DESC';

$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$transaksiList = $stmtList->fetchAll();

$pageTitle  = 'Transaksi Laundry';
$activeMenu = 'transaksi';

require __DIR__ . '/../../includes/header.php';
?>

<div class="row g-4">
    <!-- Form Transaksi -->
    <div class="col-12 col-xl-4">
        <div class="card card-modern">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bi <?php echo $isEdit ? 'bi-pencil-square text-warning' : 'bi-plus-circle-fill text-primary'; ?>"></i>
                    <?php echo $isEdit ? 'Edit Transaksi' : 'Buat Transaksi Baru'; ?>
                </h2>
                <?php if ($isEdit): ?>
                    <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-lg me-1"></i>Batal
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($pelangganOptions)): ?>
                    <div class="alert alert-warning small rounded-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Belum ada data pelanggan. <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="fw-semibold">Tambahkan pelanggan terlebih dahulu</a> sebelum membuat transaksi.
                    </div>
                <?php endif; ?>

                <?php if ($isEdit && $editIsPaid): ?>
                    <div class="alert alert-info small rounded-3 py-2 px-3">
                        <i class="bi bi-lock-fill me-1"></i>
                        Transaksi ini sudah <strong>Lunas</strong>. Nominal dan pelanggan dikunci; Anda tetap dapat memperbarui <strong>Status Laundry</strong> dan <strong>Tanggal Selesai</strong>.
                    </div>
                <?php endif; ?>

                <form action="<?php echo e(baseUrl('actions/transaksi.php')); ?>"
                      method="POST"
                      id="transaksiForm"
                      data-mode="<?php echo $isEdit ? 'edit' : 'create'; ?>">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'create'; ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id_transaksi" value="<?php echo (int) $editTrx['id_transaksi']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="kode_transaksi" class="form-label">Kode Transaksi (Otomatis)</label>
                        <input type="text"
                               class="form-control"
                               id="kode_transaksi"
                               value="<?php echo e($kodeTransaksiPreview); ?>"
                               readonly>
                    </div>

                    <div class="mb-3">
                        <label for="id_pelanggan" class="form-label">Pilih Pelanggan <span class="text-danger">*</span></label>
                        <?php if ($editIsPaid): ?>
                            <input type="hidden" name="id_pelanggan" value="<?php echo (int) $editTrx['id_pelanggan']; ?>">
                        <?php endif; ?>
                        <select class="form-select" id="id_pelanggan" name="id_pelanggan" <?php echo $editIsPaid ? 'disabled' : 'required'; ?>>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($pelangganOptions as $plg): ?>
                                <option value="<?php echo (int) $plg['id_pelanggan']; ?>"
                                    <?php echo ($isEdit && (int) $editTrx['id_pelanggan'] === (int) $plg['id_pelanggan']) ? 'selected' : ''; ?>>
                                    <?php echo e($plg['kode_pelanggan'] . ' - ' . $plg['nama_pelanggan']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="jenis_laundry" class="form-label">Jenis Laundry <span class="text-danger">*</span></label>
                        <?php if ($editIsPaid): ?>
                            <input type="hidden" name="jenis_laundry" value="<?php echo e($selectedJenis); ?>">
                        <?php endif; ?>
                        <select class="form-select" id="jenis_laundry" name="jenis_laundry" <?php echo $editIsPaid ? 'disabled' : 'required'; ?>>
                            <?php foreach (LAUNDRY_TYPES as $jenis => $hargaDefault): ?>
                                <option value="<?php echo e($jenis); ?>"
                                        data-harga="<?php echo (int) $hargaDefault; ?>"
                                        <?php echo $selectedJenis === $jenis ? 'selected' : ''; ?>>
                                    <?php echo e($jenis); ?> (<?php echo e(formatRupiah($hargaDefault)); ?>/kg)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="berat" class="form-label">Berat (kg) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number"
                                       class="form-control"
                                       id="berat"
                                       name="berat"
                                       step="0.01"
                                       min="0.1"
                                       value="<?php echo e((string) $defaultBerat); ?>"
                                       <?php echo $editIsPaid ? 'readonly' : 'required'; ?>>
                                <span class="input-group-text">kg</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label for="harga_per_kg" class="form-label">Harga / kg <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number"
                                       class="form-control"
                                       id="harga_per_kg"
                                       name="harga_per_kg"
                                       step="100"
                                       min="500"
                                       value="<?php echo e((string) (int) $defaultHarga); ?>"
                                       <?php echo $editIsPaid ? 'readonly' : 'required'; ?>>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="total_harga_display" class="form-label">Total Harga (Otomatis)</label>
                        <input type="text"
                               class="form-control fw-bold"
                               id="total_harga_display"
                               value="<?php echo e(formatRupiah($defaultBerat * $defaultHarga)); ?>"
                               style="color: var(--ml-accent); font-size: 1.02rem;"
                               readonly>
                        <input type="hidden" id="total_harga" name="total_harga" value="<?php echo (int) round($defaultBerat * $defaultHarga); ?>">
                        <div class="form-text">Rumus: Berat Laundry &times; Harga per Kg.</div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="tanggal_masuk" class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                            <input type="date"
                                   class="form-control"
                                   id="tanggal_masuk"
                                   name="tanggal_masuk"
                                   value="<?php echo e($isEdit ? $editTrx['tanggal_masuk'] : $today); ?>"
                                   <?php echo $editIsPaid ? 'readonly' : 'required'; ?>>
                        </div>
                        <div class="col-6">
                            <label for="tanggal_selesai" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date"
                                   class="form-control"
                                   id="tanggal_selesai"
                                   name="tanggal_selesai"
                                   min="<?php echo e($isEdit ? $editTrx['tanggal_masuk'] : $today); ?>"
                                   value="<?php echo e($isEdit ? $editTrx['tanggal_selesai'] : $defaultSelesai); ?>"
                                   required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="status" class="form-label">Status Laundry <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <?php foreach (LAUNDRY_STATUSES as $st): ?>
                                <option value="<?php echo e($st); ?>"
                                    <?php echo (($isEdit ? $editTrx['status'] : 'Proses') === $st) ? 'selected' : ''; ?>>
                                    <?php echo e($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-ml-primary flex-fill" <?php echo empty($pelangganOptions) && !$isEdit ? 'disabled' : ''; ?>>
                            <i class="bi bi-save2 me-1"></i><?php echo $isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi'; ?>
                        </button>
                        <?php if ($isEdit): ?>
                            <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        <?php else: ?>
                            <button type="reset" class="btn btn-outline-secondary" title="Reset Form">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Transaksi -->
    <div class="col-12 col-xl-8">
        <div class="card card-modern">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bi bi-basket2-fill text-primary"></i>
                    Daftar Transaksi Laundry
                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary ms-1">
                        <?php echo count($transaksiList); ?>
                    </span>
                </h2>

                <form method="GET" action="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="d-flex flex-wrap gap-2">
                    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <?php foreach (LAUNDRY_STATUSES as $st): ?>
                            <option value="<?php echo e($st); ?>" <?php echo $filterStatus === $st ? 'selected' : ''; ?>>
                                <?php echo e($st); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="input-group input-group-sm" style="width: 230px;">
                        <input type="text"
                               class="form-control"
                               name="q"
                               value="<?php echo e($search); ?>"
                               placeholder="Cari kode / pelanggan...">
                        <button class="btn btn-ml-navy" type="submit" title="Cari">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if ($search !== '' || $filterStatus !== ''): ?>
                            <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="btn btn-outline-secondary" title="Reset Filter">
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
                            <th>Layanan & Berat</th>
                            <th>Total Harga</th>
                            <th>Tgl Masuk / Selesai</th>
                            <th>Status</th>
                            <th>Bayar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiList)): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="bi bi-basket"></i>
                                        <div class="fw-semibold mb-1">Belum ada transaksi ditemukan</div>
                                        <div class="small">Buat transaksi laundry baru melalui formulir di samping.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transaksiList as $trx): ?>
                                <?php $isPaid = !empty($trx['id_pembayaran']); ?>
                                <tr>
                                    <td><span class="code-pill"><?php echo e($trx['kode_transaksi']); ?></span></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo e($trx['nama_pelanggan']); ?></div>
                                        <small class="text-muted"><?php echo e($trx['kode_pelanggan']); ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?php echo e($trx['jenis_laundry']); ?></div>
                                        <small class="text-muted">
                                            <?php echo e(formatBerat($trx['berat'])); ?> &times; <?php echo e(formatRupiah($trx['harga_per_kg'])); ?>
                                        </small>
                                    </td>
                                    <td class="fw-bold text-nowrap">
                                        <?php echo e(formatRupiah($trx['total_harga'])); ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="small"><?php echo e(formatTanggal($trx['tanggal_masuk'])); ?></div>
                                        <div class="small text-muted">s/d <?php echo e(formatTanggal($trx['tanggal_selesai'])); ?></div>
                                    </td>
                                    <td><?php echo statusLaundryBadge($trx['status']); ?></td>
                                    <td><?php echo statusBayarBadge($isPaid); ?></td>
                                    <td class="text-end text-nowrap">
                                        <?php if (!$isPaid): ?>
                                            <a href="<?php echo e(baseUrl('pages/pembayaran/index.php?transaksi=' . (int) $trx['id_transaksi'])); ?>"
                                               class="btn btn-sm btn-outline-success btn-icon"
                                               title="Bayar Transaksi">
                                                <i class="bi bi-cash-coin"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo e(baseUrl('pages/transaksi/index.php?edit=' . (int) $trx['id_transaksi'])); ?>"
                                           class="btn btn-sm btn-outline-primary btn-icon"
                                           title="Edit Transaksi">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <?php if (!$isPaid): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-icon"
                                                    title="Hapus Transaksi"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteConfirmModal"
                                                    data-delete-url="<?php echo e(baseUrl('actions/transaksi.php')); ?>"
                                                    data-delete-field="id_transaksi"
                                                    data-delete-id="<?php echo (int) $trx['id_transaksi']; ?>"
                                                    data-delete-label="<?php echo e($trx['kode_transaksi'] . ' - ' . $trx['nama_pelanggan']); ?>">
                                                <i class="bi bi-trash3"></i>
                                            </button>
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

<?php require __DIR__ . '/../../includes/footer.php'; ?>
