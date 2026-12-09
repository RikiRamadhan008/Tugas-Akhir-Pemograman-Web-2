<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
requireAuth();

$pdo = getDB();

// Mode edit jika parameter ?edit=ID tersedia
$editPelanggan = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmtEdit = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ? LIMIT 1');
    $stmtEdit->execute([$editId]);
    $editPelanggan = $stmtEdit->fetch() ?: null;
    if ($editPelanggan === null) {
        setFlash('warning', 'Data pelanggan yang akan diedit tidak ditemukan.');
        redirect('pages/pelanggan/index.php');
    }
}

$isEdit = $editPelanggan !== null;
$kodeOtomatis = $isEdit ? (string) $editPelanggan['kode_pelanggan'] : generateKodePelanggan($pdo);

// Pencarian pelanggan
$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmtList = $pdo->prepare('
        SELECT
            p.id_pelanggan,
            p.kode_pelanggan,
            p.nama_pelanggan,
            p.no_hp,
            p.alamat,
            p.created_at,
            (SELECT COUNT(*) FROM transaksi t WHERE t.id_pelanggan = p.id_pelanggan) AS jumlah_transaksi
        FROM pelanggan p
        WHERE p.kode_pelanggan LIKE ?
           OR p.nama_pelanggan LIKE ?
           OR p.no_hp LIKE ?
           OR p.alamat LIKE ?
        ORDER BY p.id_pelanggan DESC
    ');
    $stmtList->execute([$like, $like, $like, $like]);
} else {
    $stmtList = $pdo->query('
        SELECT
            p.id_pelanggan,
            p.kode_pelanggan,
            p.nama_pelanggan,
            p.no_hp,
            p.alamat,
            p.created_at,
            (SELECT COUNT(*) FROM transaksi t WHERE t.id_pelanggan = p.id_pelanggan) AS jumlah_transaksi
        FROM pelanggan p
        ORDER BY p.id_pelanggan DESC
    ');
}
$pelangganList = $stmtList->fetchAll();

$pageTitle  = 'Data Pelanggan';
$activeMenu = 'pelanggan';

require __DIR__ . '/../../includes/header.php';
?>

<div class="row g-4">
    <!-- Form Tambah / Edit Pelanggan -->
    <div class="col-12 col-lg-4">
        <div class="card card-modern">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bi <?php echo $isEdit ? 'bi-pencil-square text-warning' : 'bi-person-plus-fill text-primary'; ?>"></i>
                    <?php echo $isEdit ? 'Edit Data Pelanggan' : 'Tambah Pelanggan Baru'; ?>
                </h2>
                <?php if ($isEdit): ?>
                    <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-lg me-1"></i>Batal
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <form action="<?php echo e(baseUrl('actions/pelanggan.php')); ?>" method="POST" id="pelangganForm">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'create'; ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id_pelanggan" value="<?php echo (int) $editPelanggan['id_pelanggan']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="kode_pelanggan" class="form-label">ID Pelanggan (Otomatis)</label>
                        <input type="text"
                               class="form-control"
                               id="kode_pelanggan"
                               value="<?php echo e($kodeOtomatis); ?>"
                               readonly>
                        <div class="form-text">Dibuat otomatis dan unik oleh sistem.</div>
                    </div>

                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                        <input type="text"
                               class="form-control"
                               id="nama_pelanggan"
                               name="nama_pelanggan"
                               value="<?php echo e($isEdit ? $editPelanggan['nama_pelanggan'] : ''); ?>"
                               placeholder="Masukkan nama lengkap"
                               maxlength="100"
                               required>
                    </div>

                    <div class="mb-3">
                        <label for="no_hp" class="form-label">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                        <input type="tel"
                               class="form-control"
                               id="no_hp"
                               name="no_hp"
                               value="<?php echo e($isEdit ? $editPelanggan['no_hp'] : ''); ?>"
                               placeholder="Contoh: 081234567890"
                               maxlength="20"
                               required>
                    </div>

                    <div class="mb-4">
                        <label for="alamat" class="form-label">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea class="form-control"
                                  id="alamat"
                                  name="alamat"
                                  rows="3"
                                  placeholder="Masukkan alamat lengkap pelanggan"
                                  required><?php echo e($isEdit ? $editPelanggan['alamat'] : ''); ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-ml-primary flex-fill">
                            <i class="bi bi-save2 me-1"></i><?php echo $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan'; ?>
                        </button>
                        <?php if ($isEdit): ?>
                            <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="btn btn-outline-secondary">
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

    <!-- Daftar Pelanggan -->
    <div class="col-12 col-lg-8">
        <div class="card card-modern">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="bi bi-people-fill text-primary"></i>
                    Daftar Pelanggan
                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary ms-1">
                        <?php echo count($pelangganList); ?>
                    </span>
                </h2>

                <form method="GET" action="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="d-flex gap-2" style="max-width: 320px; width: 100%;">
                    <div class="input-group input-group-sm">
                        <input type="text"
                               class="form-control"
                               name="q"
                               value="<?php echo e($search); ?>"
                               placeholder="Cari nama, kode, HP, alamat...">
                        <button class="btn btn-ml-navy" type="submit" title="Cari">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if ($search !== ''): ?>
                            <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="btn btn-outline-secondary" title="Reset Pencarian">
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
                            <th>ID Pelanggan</th>
                            <th>Nama Pelanggan</th>
                            <th>Nomor HP</th>
                            <th>Alamat</th>
                            <th class="text-center">Transaksi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pelangganList)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="bi bi-person-x"></i>
                                        <div class="fw-semibold mb-1">
                                            <?php echo $search !== '' ? 'Pelanggan tidak ditemukan' : 'Belum ada data pelanggan'; ?>
                                        </div>
                                        <div class="small">
                                            <?php echo $search !== '' ? 'Coba kata kunci pencarian yang lain.' : 'Tambahkan pelanggan baru menggunakan formulir di samping.'; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pelangganList as $plg): ?>
                                <tr>
                                    <td><span class="code-pill"><?php echo e($plg['kode_pelanggan']); ?></span></td>
                                    <td class="fw-semibold"><?php echo e($plg['nama_pelanggan']); ?></td>
                                    <td class="text-nowrap"><?php echo e($plg['no_hp']); ?></td>
                                    <td style="max-width: 240px;">
                                        <span class="d-inline-block text-wrap"><?php echo e($plg['alamat']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light border"><?php echo (int) $plg['jumlah_transaksi']; ?></span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?php echo e(baseUrl('pages/pelanggan/index.php?edit=' . (int) $plg['id_pelanggan'])); ?>"
                                           class="btn btn-sm btn-outline-primary btn-icon"
                                           title="Edit Pelanggan">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <?php if (isAdmin()): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger btn-icon"
                                                    title="Hapus Pelanggan"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteConfirmModal"
                                                    data-delete-url="<?php echo e(baseUrl('actions/pelanggan.php')); ?>"
                                                    data-delete-field="id_pelanggan"
                                                    data-delete-id="<?php echo (int) $plg['id_pelanggan']; ?>"
                                                    data-delete-label="<?php echo e($plg['kode_pelanggan'] . ' - ' . $plg['nama_pelanggan']); ?>">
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
