<?php
$isAdminPage = true;
require_once '../config/database.php';

// FR-53: Hanya Admin
if (!$currentUser || $currentUser['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

// FR-55, FR-56, FR-57: Hapus postingan buku oleh Admin beserta log & hapus file foto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'moderate_delete') {
    $bookId = (int)($_POST['book_id'] ?? 0);
    $alasan = trim($_POST['alasan'] ?? '');

    if ($alasan === '') {
        $_SESSION['flash_error'] = 'Alasan penghapusan wajib diisi.';
    } else {
        $stmt = $pdo->prepare("
            SELECT b.*, u.nama_lengkap AS owner_name 
            FROM books b JOIN users u ON b.user_id = u.id 
            WHERE b.id = ?
        ");
        $stmt->execute([$bookId]);
        $book = $stmt->fetch();

        if ($book) {
            // FR-56: Hapus file foto dari /uploads/books/
            if ($book['foto_buku'] && file_exists('../uploads/books/' . $book['foto_buku'])) {
                unlink('../uploads/books/' . $book['foto_buku']);
            }
            // FR-57: Catat log moderasi
            $logStmt = $pdo->prepare("INSERT INTO moderation_logs (admin_id, book_title, owner_name, alasan) VALUES (?, ?, ?, ?)");
            $logStmt->execute([$currentUser['id'], $book['judul_buku'], $book['owner_name'], $alasan]);

            // Hapus buku dari database
            $delStmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
            $delStmt->execute([$bookId]);

            $_SESSION['flash_success'] = 'Postingan buku berhasil dihapus dan dicatat dalam log moderasi.';
        }
    }
    header("Location: moderasi_buku.php");
    exit;
}

// FR-54: Pencarian berdasarkan judul atau nama pemilik
$search = trim($_GET['q'] ?? '');
$sql = "
    SELECT b.*, c.nama_kategori, u.nama_lengkap AS owner_name, u.email AS owner_email, u.whatsapp AS owner_wa
    FROM books b
    JOIN categories c ON b.category_id = c.id
    JOIN users u ON b.user_id = u.id
";
$params = [];
if ($search !== '') {
    $sql .= " WHERE b.judul_buku LIKE ? OR u.nama_lengkap LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allBooks = $stmt->fetchAll();

$pageTitle = 'Moderasi Postingan Buku - Admin TukarBuku';
include '../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <a href="index.php" class="btn btn-light border btn-sm fw-semibold"><i class="bi bi-arrow-left"></i></a>
        <h4 class="fw-bold mb-0">Daftar Moderasi Buku</h4>
    </div>
    <form method="GET" action="moderasi_buku.php" class="d-flex gap-2" style="max-width: 380px;">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul buku atau pemilik..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-tb-primary btn-sm">Cari</button>
    </form>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Buku & Penulis</th>
                    <th>Pemilik</th>
                    <th>Ingin Tukar</th>
                    <th>Status</th>
                    <th>Detail</th>
                    <th>Aksi Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allBooks)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data buku ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($allBooks as $b): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= e($b['judul_buku']) ?></div>
                                <div class="small text-muted"><?= e($b['penulis'] ?: '-') ?> &bull; <?= e($b['nama_kategori']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($b['owner_name']) ?></div>
                                <div class="small text-muted"><?= e($b['owner_email']) ?></div>
                            </td>
                            <td class="small"><?= e(mb_strimwidth($b['preferensi_tukar'], 0, 45, '...')) ?></td>
                            <td>
                                <?php if ($b['status_buku'] === 'Tersedia'): ?>
                                    <span class="badge-status-tersedia">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge-status-ditukar">Sudah Ditukar</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDetailAdmin<?= $b['id'] ?>">
                                    Detail Buku
                                </button>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalModDel<?= $b['id'] ?>">
                                    <i class="bi bi-trash me-1"></i>Hapus
                                </button>
                            </td>
                        </tr>

                        <!-- Modal Detail Buku Admin (Sesuai Figma Frame 25) -->
                        <div class="modal fade" id="modalDetailAdmin<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Detail Postingan Buku</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-5 text-center">
                                                <?php if ($b['foto_buku'] && file_exists('../uploads/books/' . $b['foto_buku'])): ?>
                                                    <img src="../uploads/books/<?= e($b['foto_buku']) ?>" class="img-fluid rounded" alt="Sampul">
                                                <?php else: ?>
                                                    <div class="bg-light p-5 rounded text-muted">Tidak ada foto</div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-7 small">
                                                <h5 class="fw-bold"><?= e($b['judul_buku']) ?></h5>
                                                <p class="text-muted"><?= e($b['penulis'] ?: '-') ?> &bull; Kondisi: <?= e($b['kondisi_buku']) ?></p>
                                                <table class="table table-sm table-borderless">
                                                    <tr><td class="text-muted">Pemilik</td><td>: <strong><?= e($b['owner_name']) ?></strong></td></tr>
                                                    <tr><td class="text-muted">Email</td><td>: <?= e($b['owner_email']) ?></td></tr>
                                                    <tr><td class="text-muted">No. Telp</td><td>: +<?= e($b['owner_wa']) ?></td></tr>
                                                    <tr><td class="text-muted">Lokasi COD</td><td>: <?= e($b['lokasi_kampus']) ?></td></tr>
                                                    <tr><td class="text-muted">Ingin ditukar</td><td>: <?= e($b['preferensi_tukar']) ?></td></tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Hapus Moderasi Admin (Sesuai Figma Frame 20 & FR-55) -->
                        <div class="modal fade" id="modalModDel<?= $b['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="moderasi_buku.php">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold text-danger">Tolak / Hapus Postingan Buku</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="small">Apakah Anda yakin ingin menghapus postingan <strong><?= e($b['judul_buku']) ?></strong> milik <strong><?= e($b['owner_name']) ?></strong>?</p>
                                            <input type="hidden" name="action" value="moderate_delete">
                                            <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                                            <label class="form-label fw-semibold small">Alasan Penghapusan <span class="text-danger">*</span></label>
                                            <textarea name="alasan" class="form-control" rows="3" required placeholder="Contoh: Foto buku kurang jelas atau bukan literatur buku."></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-danger">Hapus Postingan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
