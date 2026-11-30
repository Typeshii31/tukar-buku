<?php
require_once 'config/database.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT b.*, c.nama_kategori, u.nama_lengkap AS nama_pemilik, u.program_studi, u.whatsapp, u.status_akun AS status_pemilik
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN users u ON b.user_id = u.id
    WHERE b.id = ?
");
$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book) {
    $_SESSION['flash_error'] = 'Buku tidak ditemukan.';
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['watchlist'])) {
    $_SESSION['watchlist'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_incaran'])) {
    if (!in_array((int)$book['id'], $_SESSION['watchlist'], true)) {
        $_SESSION['watchlist'][] = (int)$book['id'];
    }
    $_SESSION['flash_success'] = 'Berhasil tersimpan ke daftar incaran!';
    header("Location: detail_buku.php?id=" . $book['id']);
    exit;
}

$isSaved = in_array((int)$book['id'], $_SESSION['watchlist'], true);
$canContactOwner = $currentUser && ($currentUser['role'] === 'Admin' || $currentUser['status_akun'] === 'Terverifikasi');

$pageTitle = e($book['judul_buku']) . ' - TukarBuku';
include 'includes/header.php';
?>

<div class="mb-3 small text-muted">
    <a href="index.php" class="text-decoration-none text-secondary">Beranda</a>
    <span class="mx-1">/</span>
    <span class="text-dark fw-semibold"><?= e($book['judul_buku']) ?></span>
</div>

<div class="bg-white border rounded-4 p-4 p-lg-5 shadow-sm">
    <div class="row g-4 align-items-start">
        <div class="col-md-4">
            <div class="bb-thumb-area" style="height: 300px;">
                <?php if ($book['foto_buku'] && file_exists('uploads/books/' . $book['foto_buku'])): ?>
                    <img src="uploads/books/<?= e($book['foto_buku']) ?>" alt="<?= e($book['judul_buku']) ?>">
                <?php else: ?>
                    <div class="text-center text-muted p-3">
                        <i class="bi bi-book display-4 text-secondary"></i>
                        <div class="small mt-2">Foto buku dari pemilik</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <span class="badge bg-success-subtle text-success mb-2"><?= e($book['nama_kategori']) ?></span>
                    <h2 class="fw-bold mb-1"><?= e($book['judul_buku']) ?></h2>
                    <div class="text-muted small mb-3">Penulis: <?= e($book['penulis'] ?: '-') ?></div>
                </div>
                <span class="badge rounded-pill px-3 py-2 <?= $book['status_buku'] === 'Tersedia' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                    <?= e($book['status_buku']) ?>
                </span>
            </div>

            <div class="row g-2 small mb-3" style="max-width: 540px;">
                <div class="col-5 text-muted">Pemilik</div>
                <div class="col-7 fw-semibold text-dark text-end"><?= e($book['nama_pemilik']) ?></div>

                <div class="col-5 text-muted">Program Studi</div>
                <div class="col-7 fw-semibold text-dark text-end"><?= e($book['program_studi']) ?></div>

                <div class="col-5 text-muted">No. WhatsApp</div>
                <div class="col-7 fw-semibold text-dark text-end">
                    <?php if ($canContactOwner): ?>
                        +<?= e(normalize_wa($book['whatsapp'] ?: '6281234567890')) ?>
                    <?php else: ?>
                        <span class="text-muted fst-italic">Khusus Member Terverifikasi</span>
                    <?php endif; ?>
                </div>

                <div class="col-5 text-muted">Kondisi Buku</div>
                <div class="col-7 fw-semibold text-dark text-end"><?= e($book['kondisi_buku']) ?></div>

                <div class="col-5 text-muted">Ingin ditukar dengan</div>
                <div class="col-7 fw-semibold text-dark text-end"><?= e($book['preferensi_tukar']) ?></div>
            </div>

            <div class="p-3 rounded-3 mb-4 small" style="background: #F4F7F6;">
                <div class="fw-bold mb-1">Catatan Serah Terima (COD Kampus)</div>
                <div class="text-muted">Buku siap ditukar secara tatap muka di area publik kampus (<strong><?= e($book['lokasi_kampus']) ?></strong>). Hubungi pemilik melalui WhatsApp untuk menyepakati jadwal pertemuan.</div>
            </div>

            <div class="d-flex flex-wrap gap-2 align-items-center">
                <?php if ($book['status_buku'] !== 'Tersedia'): ?>
                    <span class="badge bg-secondary py-2 px-3">Buku ini sudah ditukar</span>
                <?php elseif ($canContactOwner): ?>
                    <?php
                    $waNumber = normalize_wa($book['whatsapp'] ?: '6281234567890');
                    $pesanWa = 'Halo ' . $book['nama_pemilik'] . ', saya melihat buku "' . $book['judul_buku'] . '" di TukarBuku. Apakah masih tersedia untuk ditukar?';
                    $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($pesanWa);
                    ?>
                    <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn-bb-primary px-4 py-2">
                        <i class="bi bi-whatsapp"></i> Hubungi via WhatsApp
                    </a>
                <?php elseif (!$currentUser): ?>
                    <a href="login.php?redirect=<?= urlencode('detail_buku.php?id=' . $book['id']) ?>" class="btn-bb-orange px-4 py-2">
                        <i class="bi bi-lock-fill"></i> Masuk untuk Hubungi Pemilik
                    </a>
                <?php else: ?>
                    <button type="button" class="btn btn-secondary px-4 py-2" disabled>
                        <i class="bi bi-hourglass-split me-1"></i>Menunggu Verifikasi KTM Admin
                    </button>
                <?php endif; ?>

                <form method="POST" class="d-inline">
                    <button type="submit" name="simpan_incaran" class="btn btn-outline-secondary px-3 py-2 small fw-semibold">
                        <i class="bi <?= $isSaved ? 'bi-bookmark-check-fill text-success' : 'bi-bookmark' ?> me-1"></i>
                        <?= $isSaved ? 'Tersimpan di daftar incaran' : 'Simpan ke daftar incaran' ?>
                    </button>
                </form>
                <a href="incaran.php" class="btn btn-light border px-3 py-2 small fw-semibold">
                    Lihat Daftar Incaran
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
