<?php
require_once 'config/database.php';

if (!$currentUser || $currentUser['role'] !== 'Member') {
    header("Location: login.php");
    exit;
}

$bookId = (int)($_GET['id'] ?? 0);

// FR-51 & FR-49: Pastikan milik user aktif dan berstatus Tersedia
$stmt = $pdo->prepare("SELECT * FROM books WHERE id = ? AND user_id = ?");
$stmt->execute([$bookId, $currentUser['id']]);
$book = $stmt->fetch();

if (!$book || $book['status_buku'] !== 'Tersedia') {
    $_SESSION['flash_error'] = 'Buku tidak ditemukan atau sudah tidak dapat diubah.';
    header("Location: buku_saya.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY nama_kategori ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul_buku'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $kondisi = $_POST['kondisi_buku'] ?? '';
    $lokasi = trim($_POST['lokasi_kampus'] ?? '');
    $preferensi = trim($_POST['preferensi_tukar'] ?? '');

    if ($judul === '') $errors['judul_buku'] = 'Kolom judul buku wajib diisi';
    if ($categoryId <= 0) $errors['category_id'] = 'Silakan pilih kategori buku';
    if (!in_array($kondisi, ['Baru', 'Seperti Baru', 'Baik', 'Cukup'])) $errors['kondisi_buku'] = 'Pilih kondisi buku';
    if ($lokasi === '') $errors['lokasi_kampus'] = 'Lokasi temu wajib diisi';
    if ($preferensi === '' || mb_strlen($preferensi) > 255) {
        $errors['preferensi_tukar'] = 'Preferensi tukar wajib diisi (maks 255 karakter)';
    }

    $fotoFilename = $book['foto_buku'];
    if (empty($errors) && isset($_FILES['foto_buku']) && $_FILES['foto_buku']['error'] === UPLOAD_ERR_OK) {
        $uploadRes = upload_image($_FILES['foto_buku'], 'books');
        if (!$uploadRes['status']) {
            $errors['foto_buku'] = $uploadRes['msg'];
        } else {
            if ($fotoFilename && file_exists('uploads/books/' . $fotoFilename)) {
                unlink('uploads/books/' . $fotoFilename);
            }
            $fotoFilename = $uploadRes['filename'];
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE books 
            SET category_id = ?, judul_buku = ?, penulis = ?, kondisi_buku = ?, lokasi_kampus = ?, preferensi_tukar = ?, foto_buku = ?
            WHERE id = ? AND user_id = ?
        ");
        $upd->execute([
            $categoryId,
            $judul,
            $penulis !== '' ? $penulis : null,
            $kondisi,
            $lokasi,
            $preferensi,
            $fotoFilename,
            $bookId,
            $currentUser['id']
        ]);

        $_SESSION['flash_success'] = 'Data buku berhasil diperbarui.';
        header("Location: buku_saya.php");
        exit;
    }
}

$pageTitle = 'Ubah Data Buku - TukarBuku';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
            <h3 class="fw-bold mb-3" style="color: #0F5C54;">Ubah Data Buku</h3>
            <form method="POST" action="edit_buku.php?id=<?= $book['id'] ?>" enctype="multipart/form-data">
                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Judul Buku <span class="text-danger">*</span></label>
                        <input type="text" name="judul_buku" class="form-control" value="<?= e($_POST['judul_buku'] ?? $book['judul_buku']) ?>">
                        <?php if (isset($errors['judul_buku'])): ?><div class="text-danger small mt-1"><?= e($errors['judul_buku']) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Penulis</label>
                        <input type="text" name="penulis" class="form-control" value="<?= e($_POST['penulis'] ?? $book['penulis']) ?>">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($book['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= e($cat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kondisi Fisik <span class="text-danger">*</span></label>
                        <select name="kondisi_buku" class="form-select">
                            <?php foreach (['Baru', 'Seperti Baru', 'Baik', 'Cukup'] as $k): ?>
                                <option value="<?= $k ?>" <?= ($book['kondisi_buku'] === $k) ? 'selected' : '' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Lokasi Temu Kampus <span class="text-danger">*</span></label>
                    <input type="text" name="lokasi_kampus" class="form-control" value="<?= e($_POST['lokasi_kampus'] ?? $book['lokasi_kampus']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Ingin Ditukar Dengan <span class="text-danger">*</span></label>
                    <textarea name="preferensi_tukar" rows="2" maxlength="255" class="form-control"><?= e($_POST['preferensi_tukar'] ?? $book['preferensi_tukar']) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Ganti Foto Sampul (Opsional)</label>
                    <input type="file" name="foto_buku" accept=".jpg,.jpeg,.png" class="form-control js-image-input" data-preview="edit_preview" data-error="edit_error">
                    <div id="edit_error" class="text-danger small mt-1"><?= e($errors['foto_buku'] ?? '') ?></div>
                    <img id="edit_preview" src="#" class="img-fluid rounded mt-2 d-none" style="max-height: 150px;">
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="buku_saya.php" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-tb-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
