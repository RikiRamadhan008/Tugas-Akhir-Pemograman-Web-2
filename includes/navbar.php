<?php
declare(strict_types=1);

$user        = currentUser();
$displayName = $user['nama_lengkap'] ?? 'User';
$initials    = strtoupper(substr(trim($displayName), 0, 1) ?: 'U');
$todayLabel  = formatTanggal(date('Y-m-d'));
?>
<header class="app-navbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-light border d-lg-none px-2 py-1" id="sidebarToggleBtn" aria-label="Buka Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <h1 class="navbar-page-title"><?php echo e($pageTitle ?? 'Dashboard'); ?></h1>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <span class="navbar-date-pill d-none d-md-inline-flex">
            <i class="bi bi-calendar3 text-primary"></i>
            <span><?php echo e($todayLabel); ?></span>
        </span>

        <div class="dropdown">
            <button class="btn btn-link text-decoration-none d-flex align-items-center gap-2 p-0 dropdown-toggle text-white"
                    type="button" id="adminProfileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="user-avatar-circle"><?php echo e($initials); ?></span>
                <span class="d-none d-sm-block text-start lh-sm">
                    <span class="d-block fw-semibold" style="font-size: 0.85rem;"><?php echo e($displayName); ?></span>
                    <span class="d-block text-muted" style="font-size: 0.72rem;"><?php echo e(roleLabel()); ?></span>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2 p-2" aria-labelledby="adminProfileDropdown" style="min-width: 210px;">
                <li class="px-2 py-1 border-bottom mb-1">
                    <div class="fw-semibold small"><?php echo e($displayName); ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;"><?php echo e(roleLabel()); ?></div>
                </li>
                <li>
                    <a class="dropdown-item rounded-2 py-2 small" href="<?php echo e(baseUrl('pages/dashboard.php')); ?>">
                        <i class="bi bi-speedometer2 me-2 text-primary"></i>Dashboard
                    </a>
                </li>
                <li>
                    <form action="<?php echo e(baseUrl('logout.php')); ?>" method="POST" class="m-0">
                        <?php echo csrfField(); ?>
                        <button type="submit" class="dropdown-item rounded-2 py-2 small text-danger">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
