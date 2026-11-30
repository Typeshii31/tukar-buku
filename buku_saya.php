<?php
require_once 'config/database.php';

if (!$currentUser || $currentUser['role'] !== 'Member') {
    header("Location: login.php");
    exit;
}

// Aksi POST: Tandai Sudah Ditukar (FR-45, FR-47) atau Hapus Buku (FR-50, FR-51)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bookId = (int)($_POST['book_id'] ?? 0);

    // FR-51: Verifikasi kepemilikan buku di sisi server
    $ownerCheck = $pdo->prepare("SELECT * FROM books WHERE id = ? AND user_id = ?");
    $ownerCheck->execute([$bookId, $currentUser['id']]);
    $targetBook = $ownerCheck->fetch();

    if (!$targetBook) {
        $_SESSION['flash_error'] = 'Akses ditolak atau buku tidak ditemukan.';
        header("Location: buku_saya.php");
        exit;
    }

    if ($action === 'mark_swapped' && $targetBook['status_buku'] === 'Tersedia') {
        $upd = $pdo->prepare("UPDATE books SET status_buku = 'Sudah Ditukar' WHERE id = ? AND user_id = ?");
        $upd->execute([$bookId, $currentUser['id']]);
        $_SESSION['flash_success'] = 'Status buku berhasil diubah menjadi "Sudah Ditukar" dan dikeluarkan dari katalog aktif.';
    } elseif ($action === 'delete_book') {
        if ($targetBook['foto_buku'] && file_exists('uploads/books/' . $targetBook['foto_buku'])) {
            unlink('uploads/books/' . $targetBook['foto_buku']);
        }
        $del = $pdo->prepare("DELETE FROM books WHERE id = ? AND user_id = ?");
        $del->execute([$bookId, $currentUser['id']]);
        $_SESSION['flash_success'] = 'Postingan buku berhasil dihapus.';
    }

    header("Location: buku_saya.php");
    exit;
}

// FR-44: Ambil semua buku milik user yang sedang login
$stmt = $pdo->prepare("
    SELECT b.*, c.nama_kategori 
    FROM books b 
    JOIN categories c ON b.category_id = c.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$stmt->execute([$currentUser['id']]);
$myBooks = $stmt->fetchAll();

$pageTitle = 'Buku Saya - TukarBuku';
include 'includes/header.php';
?>

<div class="row g-4">
    <!-- Sidebar Profil Mahasiswa (Sesuai Figma Frame 14 / Home 3) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 56px; height: 56px; background: #0F5C54;">
                    <?= strtoupper(substr($currentUser['nama_lengkap'], 0, 1)) ?>
                </div>
                <div>
                    <h5 class="fw-bold mb-0"><?= e($currentUser['nama_lengkap']) ?></h5>
                    <span class="text-muted small">NPM: <?= e($currentUser['npm']) ?></span>
                </div>
            </div>

            <div class="mb-3">
                <?php if ($currentUser['status_akun'] === 'Terverifikasi'): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                        <i class="bi bi-patch-check-fill me-1"></i>Akun Terverifikasi
                    </span>
                <?php elseif ($currentUser['status_akun'] === 'Pending'): ?>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                        <i class="bi bi-hourglass-split me-1"></i>Menunggu Verifikasi KTM
                    </span>
                <?php else: ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
                        <i class="bi bi-x-circle-fill me-1"></i>Verifikasi Ditolak
                    </span>
                <?php endif; ?>
            </div>

            <ul class="list-group list-group-flush small mb-3">
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">Program Studi</span>
                    <span class="fw-semibold"><?= e($currentUser['program_studi']) ?></span>
                </li>
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">Email</span>
                    <span class="fw-semibold"><?= e($currentUser['email']) ?></span>
                </li>
                <li class="list-group-item px-0 d-flex justify-content-between">
                    <span class="text-muted">WhatsApp</span>
                    <span class="fw-semibold">+<?= e($currentUser['whatsapp']) ?></span>
                </li>
            </ul>

            <?php if ($currentUser['status_akun'] === 'Terverifikasi'): ?>
                <a href="pasang_buku.php" class="btn btn-tb-orange w-100 mb-3">
                    <i class="bi bi-plus-circle me-1"></i>Posting Buku Baru
                </a>
            <?php endif; ?>

            <div class="list-group list-group-flush small border-top pt-2">
                <a href="buku_saya.php" class="list-group-item list-group-item-action px-2 py-2 rounded fw-semibold text-dark bg-light">
                    <i class="bi bi-journal-bookmark me-2 text-success"></i>Postingan Buku Saya (<?= count($myBooks) ?>)
                </a>
                <a href="incaran.php" class="list-group-item list-group-item-action px-2 py-2 rounded d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bookmark me-2 text-secondary"></i>Daftar Incaran</span>
                    <span class="badge bg-secondary-subtle text-dark rounded-pill"><?= count($_SESSION['watchlist'] ?? []) ?></span>
                </a>
            </div>
        </div>
    </div>

    <!-- Daftar Postingan Buku Saya -->
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Postingan Buku Saya (<?= count($myBooks) ?>)</h4>
        </div>

        <?php if (empty($myBooks)): ?>
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <i class="bi bi-journal-plus display-4 text-muted"></i>
                <h5 class="mt-3 fw-bold">Belum ada buku yang diposting</h5>
                <p class="text-muted small">Unggah buku kuliah bekas yang sudah tidak terpakai untuk ditukar dengan mahasiswa lain.</p>
                <?php if ($currentUser['status_akun'] === 'Terverifikasi'): ?>
                    <div><a href="pasang_buku.php" class="btn btn-tb-primary btn-sm">Pasang Buku Pertama</a></div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($myBooks as $book): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-sm-3">
                                <?php if ($book['foto_buku'] && file_exists('uploads/books/' . $book['foto_buku'])): ?>
                                    <img src="uploads/books/<?= e($book['foto_buku']) ?>" class="img-fluid rounded-3" style="height: 120px; width: 100%; object-fit: cover;" alt="<?= e($book['judul_buku']) ?>">
                                <?php else: ?>
                                    <div class="bg-light rounded-3 d-flex align-items-center justify-content-center text-muted" style="height: 120px;">
                                        <i class="bi bi-book fs-2"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-sm-9">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h6 class="fw-bold mb-0"><?= e($book['judul_buku']) ?></h6>
                                    <?php if ($book['status_buku'] === 'Tersedia'): ?>
                                        <span class="badge-status-tersedia">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge-status-ditukar">Sudah Ditukar (Arsip)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted mb-2">
                                    <?= e($book['nama_kategori']) ?> &bull; Kondisi: <strong><?= e($book['kondisi_buku']) ?></strong> &bull; COD: <?= e($book['lokasi_kampus']) ?>
                                </div>
                                <div class="small bg-light p-2 rounded mb-3">
                                    <strong>Ingin ditukar dengan:</strong> <?= e($book['preferensi_tukar']) ?>
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    <?php if ($book['status_buku'] === 'Tersedia'): ?>
                                        <!-- FR-45 & FR-46: Tandai Sudah Ditukar dengan Modal Konfirmasi -->
                                        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalSwap<?= $book['id'] ?>">
                                            <i class="bi bi-check2-circle me-1"></i>Tandai Sudah Ditukar
                                        </button>
                                        <!-- FR-49: Ubah Data Buku -->
                                        <a href="edit_buku.php?id=<?= $book['id'] ?>" class="btn btn-tb-outline btn-sm">
                                            <i class="bi bi-pencil me-1"></i>Ubah
                                        </a>
                                    <?php endif; ?>

                                    <!-- FR-50: Hapus Buku dengan Modal Konfirmasi -->
                                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalDelete<?= $book['id'] ?>">
                                        <i class="bi bi-trash me-1"></i>Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Konfirmasi Tandai Sudah Ditukar (FR-46 & SRS 5.1.6) -->
                    <div class="modal fade" id="modalSwap<?= $book['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Konfirmasi Status Barter</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    Apakah Anda yakin buku <strong><?= e($book['judul_buku']) ?></strong> sudah selesai ditukar? Buku akan otomatis dihapus dari katalog publik dan disimpan sebagai arsip.
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                    <form method="POST" action="buku_saya.php">
                                        <input type="hidden" name="action" value="mark_swapped">
                                        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                        <button type="submit" class="btn btn-success">Ya, Tandai Sudah Ditukar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Konfirmasi Hapus Buku (FR-50 & SRS 5.1.6) -->
                    <div class="modal fade" id="modalDelete<?= $book['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold text-danger">Hapus Postingan Buku</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    Apakah Anda yakin ingin menghapus permanen buku <strong><?= e($book['judul_buku']) ?></strong>? Tindakan ini tidak dapat dibatalkan.
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                    <form method="POST" action="buku_saya.php">
                                        <input type="hidden" name="action" value="delete_book">
                                        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                        <button type="submit" class="btn btn-danger">Ya, Hapus Buku</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
