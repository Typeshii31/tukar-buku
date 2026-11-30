<?php
$basePath = $isAdminPage ?? false ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'TukarBuku - Pertukaran Buku Bekas Antar-Mahasiswa') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $basePath ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg tb-navbar sticky-top">
    <div class="container">
        <a class="tb-brand" href="<?= $basePath ?>index.php">
            <span class="tb-brand-icon"><i class="bi bi-book-half"></i></span>
            <span>TukarBuku</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <!-- Pencarian Cepat di Navbar (Sesuai Desain Figma) -->
            <?php if (!$currentUser || $currentUser['role'] !== 'Admin'): ?>
            <form class="d-flex mx-lg-auto my-2 my-lg-0" style="max-width: 380px; width: 100%;" action="<?= $basePath ?>index.php" method="GET">
                <div class="input-group">
                    <input type="text" name="q" class="form-control" placeholder="Cari judul buku..." value="<?= e($_GET['q'] ?? '') ?>">
                    <button class="btn btn-tb-primary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </form>
            <?php endif; ?>

            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <?php if (!$currentUser): ?>
                    <!-- Menu Guest (SRS 5.1.3) -->
                    <li class="nav-item">
                        <a class="nav-link fw-semibold <?= $currentPage === 'index.php' ? 'text-success' : '' ?>" href="<?= $basePath ?>index.php">Katalog</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-tb-outline btn-sm px-3" href="<?= $basePath ?>login.php">Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-tb-orange btn-sm px-3" href="<?= $basePath ?>register.php">Daftar</a>
                    </li>
                <?php elseif ($currentUser['role'] === 'Admin'): ?>
                    <!-- Menu Admin (SRS 5.1.3 & Desain Figma Admin) -->
                    <li class="nav-item">
                        <a class="nav-link fw-semibold <?= $currentPage === 'index.php' ? 'text-success' : '' ?>" href="<?= $basePath ?>admin/index.php">Dashboard Admin</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold <?= $currentPage === 'verifikasi_ktm.php' ? 'text-success' : '' ?>" href="<?= $basePath ?>admin/verifikasi_ktm.php">Verifikasi KTM</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold <?= $currentPage === 'moderasi_buku.php' ? 'text-success' : '' ?>" href="<?= $basePath ?>admin/moderasi_buku.php">Moderasi Buku</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-danger btn-sm" href="<?= $basePath ?>logout.php">Keluar</a>
                    </li>
                <?php else: ?>
                    <!-- Menu Member (SRS 5.1.3) -->
                    <li class="nav-item">
                        <a class="nav-link fw-semibold <?= $currentPage === 'index.php' ? 'text-success' : '' ?>" href="<?= $basePath ?>index.php">Katalog</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold <?= $currentPage === 'buku_saya.php' ? 'text-success' : '' ?>" href="<?= $basePath ?>buku_saya.php">Buku Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-tb-orange btn-sm" href="<?= $basePath ?>pasang_buku.php">
                            <i class="bi bi-plus-circle me-1"></i> Pasang Buku
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle fw-semibold" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?= e(explode(' ', $currentUser['nama_lengkap'])[0]) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-muted">Status: <strong><?= e($currentUser['status_akun']) ?></strong></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= $basePath ?>buku_saya.php">Profil & Buku Saya</a></li>
                            <li><a class="dropdown-item text-danger" href="<?= $basePath ?>logout.php">Keluar</a></li>
                        </ul>
                    </li>
                <?php endif; ?>

                <!-- Tombol Bantuan di pojok kanan atas (SRS 5.1.4) -->
                <li class="nav-item">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#modalBantuan" title="Panduan Penggunaan">
                        <i class="bi bi-question-circle me-1"></i>Bantuan
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?php if ($currentUser && $currentUser['role'] === 'Member'): ?>
    <?php if ($currentUser['status_akun'] === 'Pending'): ?>
        <!-- FR-10: Pemberitahuan akun Pending -->
        <div class="bg-warning-subtle border-bottom border-warning py-2">
            <div class="container d-flex align-items-center justify-content-between small">
                <span><i class="bi bi-hourglass-split me-1 text-warning-emphasis"></i><strong>Akun Anda belum diverifikasi.</strong> Anda dapat menelusuri katalog, namun fitur pasang buku dan kontak WhatsApp aktif setelah Admin menyetujui KTM Anda.</span>
            </div>
        </div>
    <?php elseif ($currentUser['status_akun'] === 'Ditolak'): ?>
        <!-- FR-19: Pemberitahuan akun Ditolak beserta alasan -->
        <div class="bg-danger-subtle border-bottom border-danger py-2">
            <div class="container small text-danger-emphasis">
                <i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Verifikasi KTM Anda ditolak.</strong> Alasan: <?= e($currentUser['alasan_penolakan'] ?: 'Foto KTM tidak valid/tidak terbaca.') ?>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<main class="container py-4">
    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= e($_SESSION['flash_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><?= e($_SESSION['flash_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
