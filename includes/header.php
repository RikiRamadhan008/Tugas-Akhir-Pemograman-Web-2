<?php
declare(strict_types=1);

$pageTitle  = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? 'dashboard';
$flash      = getFlash();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - <?php echo e(APP_NAME); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(baseUrl('assets/images/logo.svg')); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link href="<?php echo e(baseUrl('assets/css/style.css')); ?>" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-main">
        <?php require __DIR__ . '/navbar.php'; ?>

        <main class="app-content">
            <?php if ($flash !== null): ?>
                <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4 no-print" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <?php if ($flash['type'] === 'success'): ?>
                            <i class="bi bi-check-circle-fill fs-5"></i>
                        <?php elseif ($flash['type'] === 'danger'): ?>
                            <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                        <?php elseif ($flash['type'] === 'warning'): ?>
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <?php else: ?>
                            <i class="bi bi-info-circle-fill fs-5"></i>
                        <?php endif; ?>
                        <div><?php echo e($flash['message']); ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
