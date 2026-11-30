<?php
require_once 'config/database.php';

if ($currentUser && $currentUser['role'] === 'Admin') {
    header("Location: admin/index.php");
    exit;
}

if (!isset($_SESSION['watchlist']) || !is_array($_SESSION['watchlist'])) {
    $_SESSION['watchlist'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookId = (int)($_POST['book_id'] ?? 0);

    if ($action === 'remove_watchlist' && $bookId > 0) {
        $_SESSION['watchlist'] = array_values(array_filter(
            $_SESSION['watchlist'],
            fn($id) => (int)$id !== $bookId
        ));
        $_SESSION['flash_success'] = 'Buku dihapus dari daftar incaran.';
    } elseif ($action === 'clear_watchlist') {
        $_SESSION['watchlist'] = [];
        $_SESSION['flash_success'] = 'Seluruh daftar incaran berhasil dikosongkan.';
    }

    header("Location: incaran.php");
    exit;
}

$watchlistIds = array_values(array_unique(array_filter(array_map('intval', $_SESSION['watchlist']), fn($v) => $v > 0)));
$savedBooks = [];

if (!empty($watchlistIds)) {
    $placeholders = implode(',', array_fill(0, count($watchlistIds), '?'));
    $stmt = $pdo->prepare("
        SELECT b.*, c.nama_kategori, u.nama_lengkap AS nama_pemilik, u.program_studi
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.id
        LEFT JOIN users u ON b.user_id = u.id
        WHERE b.id IN ($placeholders)
        ORDER BY b.id DESC
    ");
    $stmt->execute($watchlistIds);
    $savedBooks = $stmt->fetchAll();

    // Bersihkan ID yang mungkin sudah dihapus pemilik/admin
    $foundIds = array_map(fn($r) => (int)$r['id'], $savedBooks);
    $_SESSION['watchlist'] = $foundIds;
}

$pageTitle = 'Daftar Incaran - TukarBuku';
include 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Daftar Incaran (<?= count($savedBooks) ?>)</h4>
        <p class="text-muted small mb-0">Kumpulan buku yang Anda simpan untuk dipertimbangkan sebelum menghubungi pemilik.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (!empty($savedBooks)): ?>
            <form method="POST" action="incaran.php">
                <input type="hidden" name="action" value="clear_watchlist">
                <button type="submit" class="btn btn-outline-danger btn-sm">Kosongkan Incaran</button>
            </form>
        <?php endif; ?>
        <a href="index.php" class="btn-bb-primary btn-sm">Jelajahi Katalog</a>
    </div>
</div>

<?php if (empty($savedBooks)): ?>
    <div class="bg-white border rounded-4 p-5 text-center mx-auto" style="max-width: 520px;">
        <i class="bi bi-bookmark display-4 text-muted"></i>
        <h5 class="mt-3 fw-bold">Daftar incaran masih kosong</h5>
        <p class="text-muted small mb-3">Buka halaman detail buku yang Anda minati lalu tekan tombol <strong>"Simpan ke daftar incaran"</strong>.</p>
        <a href="index.php" class="btn-bb-primary">Cari Buku Sekarang</a>
    </div>
<?php else: ?>
    <div class="row g-3 g-md-4">
        <?php foreach ($savedBooks as $book): ?>
            <div class="col-6 col-md-3">
                <div class="bb-card-v">
                    <div class="bb-thumb-area">
                        <?php if ($book['foto_buku'] && file_exists('uploads/books/' . $book['foto_buku'])): ?>
                            <img src="uploads/books/<?= e($book['foto_buku']) ?>" alt="<?= e($book['judul_buku']) ?>">
                        <?php else: ?>
                            <div class="text-center text-muted p-2">
                                <i class="bi bi-book fs-1 text-secondary"></i>
                                <div style="font-size: 0.7rem;" class="mt-1">Sampul Buku</div>
                            </div>
                        <?php endif; ?>
                        <span class="bb-badge-tersedia <?= $book['status_buku'] !== 'Tersedia' ? 'done' : '' ?>">
                            <?= e($book['status_buku']) ?>
                        </span>
                    </div>

                    <div class="mb-1">
                        <span class="badge bg-success-subtle text-success" style="font-size: 0.65rem;"><?= e($book['nama_kategori'] ?? 'Umum') ?></span>
                    </div>
                    <div class="bb-title-v" title="<?= e($book['judul_buku']) ?>"><?= e($book['judul_buku']) ?></div>
                    <div class="bb-meta-v mb-3 flex-grow-1">
                        <div>Pemilik: <strong><?= e($book['nama_pemilik'] ?? '-') ?></strong></div>
                        <div>Kondisi: <strong><?= e($book['kondisi_buku']) ?></strong></div>
                        <div>Ingin tukar: <strong><?= e(mb_strimwidth($book['preferensi_tukar'], 0, 34, '...')) ?></strong></div>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="detail_buku.php?id=<?= $book['id'] ?>" class="btn-bb-primary flex-grow-1">Lihat detail</a>
                        <form method="POST" action="incaran.php">
                            <input type="hidden" name="action" value="remove_watchlist">
                            <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm h-100" title="Hapus dari incaran">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
