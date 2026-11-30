<?php
$basePath = $isAdminPage ?? false ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
$watchlistCount = isset($_SESSION['watchlist']) && is_array($_SESSION['watchlist']) ? count($_SESSION['watchlist']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'TukarBuku') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $basePath ?>assets/css/style.css?v=2" rel="stylesheet">
</head>
<body>

<nav class="bb-topbar sticky-top">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a class="bb-logo" href="<?= $basePath ?>index.php">
            <i class="bi bi-book-half bb-logo-icon"></i>
            <span>TukarBuku</span>
        </a>

        <form class="bb-search-pill d-none d-md-block" action="<?= $basePath ?>index.php" method="GET">
            <i class="bi bi-search"></i>
            <input type="text" name="q" class="form-control" placeholder="Cari judul, penulis, atau jurusan..." value="<?= e($_GET['q'] ?? '') ?>">
        </form>

        <div class="d-flex align-items-center gap-2">
            <a href="<?= $basePath ?>index.php" class="btn btn-sm fw-semibold <?= $currentPage === 'index.php' ? 'text-dark' : 'text-secondary' ?>">Beranda</a>
            <button type="button" class="btn btn-sm text-secondary fw-semibold d-none d-sm-inline-block" data-bs-toggle="modal" data-bs-target="#modalBantuan">Panduan</button>

            <?php if (!$currentUser): ?>
                <a href="<?= $basePath ?>incaran.php" class="bb-profile-btn position-relative" title="Daftar Incaran">
                    <i class="bi bi-bookmark"></i>
                    <?php if ($watchlistCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;"><?= $watchlistCount ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= $basePath ?>login.php" class="btn-tb-outline">Masuk</a>
                <a href="<?= $basePath ?>register.php" class="btn-bb-orange">Daftar</a>
            <?php elseif ($currentUser['role'] === 'Admin'): ?>
                <a href="<?= $basePath ?>admin/index.php" class="btn-bb-primary">
                    <i class="bi bi-shield-check"></i> Panel Admin
                </a>
                <a href="<?= $basePath ?>logout.php" class="bb-profile-btn text-danger" title="Keluar">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            <?php else: ?>
                <a href="<?= $basePath ?>pasang_buku.php" class="btn-bb-orange">
                    <i class="bi bi-plus-lg"></i> Posting Buku
                </a>
                <a href="<?= $basePath ?>incaran.php" class="bb-profile-btn position-relative" title="Daftar Incaran">
                    <i class="bi bi-bookmark"></i>
                    <?php if ($watchlistCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;"><?= $watchlistCount ?></span>
                    <?php endif; ?>
                </a>
                <div class="dropdown">
                    <button class="bb-profile-btn dropdown-toggle border" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Akun">
                        <i class="bi bi-person"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold text-dark"><?= e($currentUser['nama_lengkap']) ?></div>
                            <div class="text-muted" style="font-size: 0.72rem;"><?= e($currentUser['status_akun']) ?></div>
                        </li>
                        <li><a class="dropdown-item py-2" href="<?= $basePath ?>buku_saya.php"><i class="bi bi-journal-bookmark me-2"></i>Buku Saya</a></li>
                        <li>
                            <a class="dropdown-item py-2 d-flex justify-content-between align-items-center" href="<?= $basePath ?>incaran.php">
                                <span><i class="bi bi-bookmark me-2"></i>Daftar Incaran</span>
                                <?php if ($watchlistCount > 0): ?>
                                    <span class="badge bg-success-subtle text-success rounded-pill"><?= $watchlistCount ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="<?= $basePath ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show small" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= e($_SESSION['flash_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show small" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><?= e($_SESSION['flash_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
