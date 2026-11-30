<?php
require_once 'config/database.php';
$pageTitle = 'Buku terbaru diposting - TukarBuku';

$categories = $pdo->query("SELECT * FROM categories ORDER BY nama_kategori ASC")->fetchAll();

$q = trim($_GET['q'] ?? '');
$cat_id = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? (int)$_GET['kategori'] : 0;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

// Kueri katalog publik (hanya buku Tersedia & pemilik Terverifikasi KTM; kompatibel dengan XAMPP maupun InfinityFree tanpa hak CREATE VIEW)
$where = ["b.status_buku = 'Tersedia'", "u.status_akun = 'Terverifikasi'"];
$params = [];

if ($q !== '') {
    $where[] = "(b.judul_buku LIKE :q1 OR b.penulis LIKE :q2 OR b.preferensi_tukar LIKE :q3 OR u.nama_lengkap LIKE :q4 OR u.program_studi LIKE :q5)";
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
    $params[':q4'] = '%' . $q . '%';
    $params[':q5'] = '%' . $q . '%';
}
if ($cat_id > 0) {
    $where[] = "b.category_id = :cat_id";
    $params[':cat_id'] = $cat_id;
}

$whereSql = implode(' AND ', $where);
$baseFrom = "
    FROM books b
    JOIN users u ON b.user_id = u.id
    JOIN categories c ON b.category_id = c.id
    WHERE $whereSql
";

$countStmt = $pdo->prepare("SELECT COUNT(*) " . $baseFrom);
$countStmt->execute($params);
$totalBooks = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalBooks / $perPage));

$sql = "
    SELECT 
        b.id,
        b.user_id,
        b.category_id,
        b.judul_buku,
        b.penulis,
        b.kondisi_buku,
        b.lokasi_kampus,
        b.preferensi_tukar,
        b.foto_buku,
        b.status_buku,
        b.created_at,
        c.nama_kategori,
        u.nama_lengkap AS nama_pemilik,
        u.program_studi AS prodi_pemilik,
        u.whatsapp
    " . $baseFrom . "
    ORDER BY b.id DESC, b.created_at DESC
    LIMIT :limit OFFSET :offset
";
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

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Buku terbaru diposting</h3>
        <p class="text-muted small mb-0">
            Solusi cerdas berbagi literatur perkuliahan tanpa harus membeli buku baru
            <?php if ($q !== ''): ?>
                &bull; Pencarian: "<strong><?= e($q) ?></strong>" (<?= $totalBooks ?> hasil)
                <a href="index.php" class="text-decoration-none ms-1">Reset</a>
            <?php endif; ?>
        </p>
    </div>

    <form method="GET" action="index.php" class="d-flex gap-2 align-items-center">
        <?php if ($q !== ''): ?>
            <input type="hidden" name="q" value="<?= e($q) ?>">
        <?php endif; ?>
        <select name="kategori" class="form-select form-select-sm" style="min-width: 200px;" onchange="this.form.submit()">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $cat_id === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($q !== '' || $cat_id > 0): ?>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Pencarian khusus Mobile -->
<form method="GET" action="index.php" class="d-md-none mb-3">
    <div class="input-group input-group-sm">
        <input type="text" name="q" class="form-control" placeholder="Cari judul, penulis, atau jurusan..." value="<?= e($q) ?>">
        <button type="submit" class="btn-bb-primary">Cari</button>
    </div>
</form>

<?php if (empty($books)): ?>
    <div class="bg-white border rounded-4 p-5 text-center mx-auto" style="max-width: 520px;">
        <i class="bi bi-journal-x fs-1 text-muted"></i>
        <h6 class="fw-bold mt-2">Belum ada buku yang cocok</h6>
        <p class="text-muted small mb-3">Coba kata kunci lain atau pilih semua kategori.</p>
        <a href="index.php" class="btn-bb-primary">Tampilkan Semua Buku</a>
    </div>
<?php else: ?>
    <div class="row g-3 g-md-4">
        <?php foreach ($books as $book): ?>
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
                        <span class="badge bg-success-subtle text-success" style="font-size: 0.65rem;"><?= e($book['nama_kategori']) ?></span>
                    </div>
                    <div class="bb-title-v" title="<?= e($book['judul_buku']) ?>"><?= e($book['judul_buku']) ?></div>
                    <div class="bb-meta-v mb-3 flex-grow-1">
                        <div>Pemilik: <strong><?= e($book['nama_pemilik']) ?></strong></div>
                        <div>Kondisi: <strong><?= e($book['kondisi_buku']) ?></strong></div>
                        <div>Ingin tukar: <strong><?= e(mb_strimwidth($book['preferensi_tukar'], 0, 34, '...')) ?></strong></div>
                    </div>

                    <a href="detail_buku.php?id=<?= $book['id'] ?>" class="btn-bb-primary w-100">Lihat detail</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination pagination-sm justify-content-center">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $p ?>&q=<?= urlencode($q) ?>&kategori=<?= $cat_id ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
