<?php
declare(strict_types=1);

$activeMenu = $activeMenu ?? 'dashboard';
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Navigasi Utama">
    <div class="d-flex align-items-center justify-content-between sidebar-brand">
        <a href="<?php echo e(baseUrl('pages/dashboard.php')); ?>" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <img src="<?php echo e(baseUrl('assets/images/logo.svg')); ?>" alt="MyLaundry Logo">
            <div>
                <div class="sidebar-brand-title">MyLaundry</div>
                <div class="sidebar-brand-subtitle"style="font-size: 8.5px; color: #94a3b8; line-height: 1.2;">
        Titip Cucian Bawa Pulang Senyuman</div>
            </div>
        </a>
        <button type="button" class="btn btn-sm text-white d-lg-none p-1" id="sidebarCloseBtn" aria-label="Tutup Menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Utama</div>
        <a href="<?php echo e(baseUrl('pages/dashboard.php')); ?>" class="sidebar-link <?php echo $activeMenu === 'dashboard' ? 'active' : ''; ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <div class="sidebar-section-label">Operasional</div>
        <a href="<?php echo e(baseUrl('pages/pelanggan/index.php')); ?>" class="sidebar-link <?php echo $activeMenu === 'pelanggan' ? 'active' : ''; ?>">
            <i class="bi bi-people-fill"></i>
            <span>Data Pelanggan</span>
        </a>
        <a href="<?php echo e(baseUrl('pages/transaksi/index.php')); ?>" class="sidebar-link <?php echo $activeMenu === 'transaksi' ? 'active' : ''; ?>">
            <i class="bi bi-basket2-fill"></i>
            <span>Transaksi Laundry</span>
        </a>
        <a href="<?php echo e(baseUrl('pages/pembayaran/index.php')); ?>" class="sidebar-link <?php echo $activeMenu === 'pembayaran' ? 'active' : ''; ?>">
            <i class="bi bi-credit-card-2-front-fill"></i>
            <span>Pembayaran</span>
        </a>

        <?php if (isAdmin()): ?>
            <div class="sidebar-section-label">Laporan</div>
            <a href="<?php echo e(baseUrl('pages/laporan/transaksi.php')); ?>" class="sidebar-link <?php echo $activeMenu === 'laporan_transaksi' ? 'active' : ''; ?>">
                <i class="bi bi-file-earmark-text-fill"></i>
                <span>Laporan Transaksi</span>
            </a>
            <a href="<?php echo e(baseUrl('pages/laporan/bulanan.php')); ?>" class="sidebar-link <?php echo $activeMenu === 'laporan_bulanan' ? 'active' : ''; ?>">
                <i class="bi bi-bar-chart-line-fill"></i>
                <span>Laporan Bulanan</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <form action="<?php echo e(baseUrl('logout.php')); ?>" method="POST" class="m-0">
            <?php echo csrfField(); ?>
            <button type="submit" class="btn-sidebar-logout">
                <i class="bi bi-box-arrow-right"></i>
                <span>Keluar / Logout</span>
            </button>
        </form>
        <div class="sidebar-watermark">
            <div>&copy;2026 Sistem Manajemen MyLaundry</div>
        </div>
    </div>
</aside>
