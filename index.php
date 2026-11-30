<?php
require_once 'config/database.php';
$pageTitle = 'Katalog Buku - TukarBuku';

// Ambil semua kategori untuk filter
$categories = $pdo->query("SELECT * FROM categories ORDER BY nama_kategori ASC")->fetchAll();

// Parameter Pencarian & Filter (GET - SRS 5.4.2)
$q = trim($_GET['q'] ?? '');
$cat_id = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? (int)$_GET['kategori'] : 0;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12; // FR-25: Usulan 12 buku per halaman
$offset = ($page - 1) * $perPage;

// Bangun Query Dinamis menggunakan View v_katalog_tersedia (FR-20, FR-22, FR-23)
$where = ["1=1"];
$params = [];

if ($q !== '') {
    $where[] = "judul_buku LIKE :q";
    $params[':q'] = '%' . $q . '%';
}
if ($cat_id > 0) {
    $where[] = "category_id = :cat_id";
    $params[':cat_id'] = $cat_id;
}

$whereSql = implode(' AND ', $where);

// Hitung Total Data untuk Pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM v_katalog_tersedia WHERE $whereSql");
$countStmt->execute($params);
$totalBooks = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalBooks / $perPage));

// Ambil Data Buku Terbaru
$sql = "SELECT * FROM v_katalog_tersedia WHERE $whereSql ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$books = $stmt->fetchAll();

include 'includes/header.php';
?>

<!-- Hero Banner Ringkas -->
<div class="p-4 p-md-5 mb-4 rounded-4 text-white" style="background: linear-gradient(135deg, #0F5C54 0%, #157A6E 100%);">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <span class="badge bg-warning text-dark mb-2">Barter Buku Mahasiswa Kampus</span>
            <h1 class="fw-bold mb-2">Tukar Literatur Kuliah Tanpa Beli Baru</h1>
            <p class="mb-3 opacity-90">Temukan buku referensi kuliah, novel, hingga modul praktikum dari sesama mahasiswa. Tukar langsung di area kampus tanpa biaya transaksi.</p>
            <?php if (!$currentUser): ?>
                <a href="register.php" class="btn btn-tb-orange">Mulai Daftar dengan KTM</a>
            <?php elseif ($currentUser['role'] === 'Member' && $currentUser['status_akun'] === 'Terverifikasi'): ?>
                <a href="pasang_buku.php" class="btn btn-tb-orange"><i class="bi bi-plus-lg me-1"></i>Pasang Buku Sekarang</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Bar Pencarian & Filter Kategori -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari judul buku..." value="<?= e($q) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="kategori" class="form-select">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $cat_id === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-tb-primary w-100">Cari & Filter</button>
                <?php if ($q !== '' || $cat_id > 0): ?>
                    <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Buku Terbaru Diposting</h5>
    <span class="text-muted small">Menampilkan <?= count($books) ?> dari <?= $totalBooks ?> buku tersedia</span>
</div>

<?php if (empty($books)): ?>
    <!-- FR-24: Pesan jika tidak ditemukan -->
    <div class="text-center py-5 bg-white rounded-4 border">
        <i class="bi bi-journal-x display-4 text-muted"></i>
        <h5 class="mt-3 fw-bold">Buku tidak ditemukan</h5>
        <p class="text-muted small">Coba ubah kata kunci pencarian atau pilih kategori lainnya.</p>
        <a href="index.php" class="btn btn-tb-outline btn-sm">Lihat Semua Buku</a>
    </div>
<?php else: ?>
    <div class="row g-3 g-md-4">
        <?php foreach ($books as $book): ?>
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <div class="book-card">
                    <div class="book-cover-wrap">
                        <?php if ($book['foto_buku'] && file_exists('uploads/books/' . $book['foto_buku'])): ?>
                            <img src="uploads/books/<?= e($book['foto_buku']) ?>" alt="<?= e($book['judul_buku']) ?>">
                        <?php else: ?>
                            <div class="text-center text-muted p-3">
                                <i class="bi bi-book display-5"></i>
                                <div class="small mt-1">Sampul Buku</div>
                            </div>
                        <?php endif; ?>
                        <span class="badge-status-tersedia position-absolute top-0 end-0 m-2">
                            <?= e($book['status_buku']) ?>
                        </span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="mb-1">
                            <span class="badge badge-kategori"><?= e($book['nama_kategori']) ?></span>
                        </div>
                        <h6 class="fw-bold mb-1 text-truncate" title="<?= e($book['judul_buku']) ?>">
                            <?= e($book['judul_buku']) ?>
                        </h6>
                        <p class="text-muted small mb-2">
                            Kondisi: <strong class="text-dark"><?= e($book['kondisi_buku']) ?></strong>
                        </p>
                        <div class="bg-light p-2 rounded small mb-3 flex-grow-1">
                            <span class="text-muted d-block" style="font-size: 0.72rem;">Ingin ditukar dengan:</span>
                            <span class="fw-semibold text-dark"><?= e(mb_strimwidth($book['preferensi_tukar'], 0, 55, '...')) ?></span>
                        </div>
                        <a href="detail_buku.php?id=<?= $book['id'] ?>" class="btn btn-tb-primary btn-sm w-100">
                            Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination (FR-25) -->
    <?php if ($totalPages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?>&q=<?= urlencode($q) ?>&kategori=<?= $cat_id ?>">
                            <?= $p ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
