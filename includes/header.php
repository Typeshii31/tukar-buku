<?php
$basePath = $isAdminPage ?? false ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'TukarBuku') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $basePath ?>assets/css/style.css" rel="stylesheet">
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
                <a href="<?= $basePath ?>buku_saya.php" class="bb-profile-btn" title="Buku Saya - <?= e($currentUser['nama_lengkap']) ?>">
                    <i class="bi bi-person"></i>
                </a>
                <a href="<?= $basePath ?>logout.php" class="btn btn-sm btn-outline-secondary">Keluar</a>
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
