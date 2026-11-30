<?php
require_once 'config/database.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, c.nama_kategori, u.nama_lengkap AS nama_pemilik, u.program_studi, u.whatsapp, u.status_akun AS status_pemilik
    FROM books b
    JOIN categories c ON b.category_id = c.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ?
");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    $_SESSION['flash_error'] = 'Buku tidak ditemukan.';
    header("Location: index.php");
    exit;
}

$pageTitle = e($book['judul_buku']) . ' - Detail Buku';
include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Katalog</a></li>
        <li class="breadcrumb-item active"><?= e($book['judul_buku']) ?></li>
    </ol>
</nav>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="row g-0">
        <div class="col-md-5 bg-light d-flex align-items-center justify-content-center p-4">
            <?php if ($book['foto_buku'] && file_exists('uploads/books/' . $book['foto_buku'])): ?>
                <img src="uploads/books/<?= e($book['foto_buku']) ?>" class="img-fluid rounded-3 shadow-sm" style="max-height: 400px;" alt="<?= e($book['judul_buku']) ?>">
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-book display-1"></i>
                    <p class="mt-2">Foto Sampul Buku</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-7 p-4 p-lg-5">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="badge badge-kategori px-3 py-2"><?= e($book['nama_kategori']) ?></span>
                <?php if ($book['status_buku'] === 'Tersedia'): ?>
                    <span class="badge-status-tersedia">Tersedia</span>
                <?php else: ?>
                    <span class="badge-status-ditukar">Sudah Ditukar</span>
                <?php endif; ?>
            </div>

            <h2 class="fw-bold mb-1"><?= e($book['judul_buku']) ?></h2>
            <p class="text-muted mb-4">Penulis: <strong><?= e($book['penulis'] ?: 'Tidak dicantumkan') ?></strong></p>

            <div class="row g-3 mb-4 small">
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded-3">
                        <span class="text-muted d-block">Kondisi Fisik</span>
                        <strong class="fs-6"><?= e($book['kondisi_buku']) ?></strong>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-light rounded-3">
                        <span class="text-muted d-block">Lokasi Temu Kampus (COD)</span>
                        <strong class="fs-6"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= e($book['lokasi_kampus']) ?></strong>
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-3 mb-4" style="background-color: #E6F2F0; border-left: 4px solid #0F5C54;">
                <span class="small fw-bold text-uppercase" style="color: #0F5C54;">Catatan "Ingin Ditukar Dengan":</span>
                <p class="mb-0 mt-1 fw-semibold text-dark"><?= e($book['preferensi_tukar']) ?></p>
            </div>

            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                    <?= strtoupper(substr($book['nama_pemilik'], 0, 1)) ?>
                </div>
                <div>
                    <div class="fw-bold"><?= e($book['nama_pemilik']) ?></div>
                    <div class="text-muted small">Mahasiswa <?= e($book['program_studi']) ?></div>
                </div>
            </div>

            <!-- Logika Tombol Kontak WhatsApp (FR-27, FR-28, FR-38 s/d FR-43) -->
            <div class="d-flex flex-wrap gap-2">
                <?php if ($book['status_buku'] !== 'Tersedia'): ?>
                    <button class="btn btn-secondary" disabled>Buku Sudah Ditukar</button>
                <?php elseif (!$currentUser): ?>
                    <!-- FR-27: Guest melihat tombol Login untuk Menghubungi -->
                    <a href="login.php?redirect=detail_buku.php?id=<?= $book['id'] ?>" class="btn btn-tb-primary px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login untuk Menghubungi
                    </a>
                <?php elseif ($currentUser['id'] == $book['user_id']): ?>
                    <!-- FR-28: Sembunyikan tombol WA pada buku milik sendiri -->
                    <a href="buku_saya.php" class="btn btn-tb-outline">Kelola Buku Ini di Buku Saya</a>
                <?php elseif ($currentUser['status_akun'] !== 'Terverifikasi'): ?>
                    <!-- FR-10 & FR-27: Member Pending melihat pemberitahuan menunggu verifikasi -->
                    <div class="alert alert-warning mb-0 w-100 small">
                        <i class="bi bi-hourglass-split me-1"></i>Akun Anda masih menunggu verifikasi KTM oleh Admin sebelum dapat menghubungi pemilik buku via WhatsApp.
                    </div>
                <?php else: ?>
                    <?php
                    $waNumber = normalize_wa($book['whatsapp']);
                    if (empty($waNumber) || strlen($waNumber) < 10):
                    ?>
                        <!-- FR-43 -->
                        <span class="text-danger small fw-semibold">Kontak pemilik tidak tersedia</span>
                    <?php else:
                        // FR-38, FR-39, FR-40
                        $pesanWa = 'Halo, saya melihat buku "' . $book['judul_buku'] . '" milik Anda di TukarBuku. Saya tertarik untuk menukarnya, apakah masih tersedia?';
                        $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($pesanWa);
                    ?>
                        <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success px-4 fw-semibold">
                            <i class="bi bi-whatsapp me-2"></i>Hubungi via WhatsApp
                        </a>
                    <?php endif; ?>
                <?php endif; ?>

                <a href="index.php" class="btn btn-light border">Kembali ke Katalog</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
