<?php
require_once 'config/database.php';

if (!$currentUser) {
    $_SESSION['flash_error'] = 'Silakan masuk terlebih dahulu untuk memposting buku.';
    header("Location: login.php");
    exit;
}

if ($currentUser['role'] === 'Admin') {
    $_SESSION['flash_error'] = 'Akun Admin khusus moderasi dan verifikasi KTM.';
    header("Location: admin/index.php");
    exit;
}

$isVerified = ($currentUser['status_akun'] === 'Terverifikasi');

$categories = $pdo->query("SELECT * FROM categories ORDER BY nama_kategori ASC")->fetchAll();
$errors = [];

$judul = '';
$penulis = '';
$category_id = 0;
$kondisi = '';
$lokasi = '';
$preferensi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isVerified) {
        $errors[] = 'Akun Anda belum terverifikasi KTM oleh Admin. Silakan tunggu verifikasi sebelum memposting buku.';
    } else {
        $judul = trim($_POST['judul_buku'] ?? '');
        $penulis = trim($_POST['penulis'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $kondisi = trim($_POST['kondisi_buku'] ?? '');
        $lokasi = trim($_POST['lokasi_kampus'] ?? '');
        $preferensi = trim($_POST['preferensi_tukar'] ?? '');

        if ($judul === '') {
            $errors[] = 'Judul buku wajib diisi.';
        }
        if ($category_id <= 0) {
            $errors[] = 'Kategori buku wajib dipilih.';
        }
        if (!in_array($kondisi, ['Baru', 'Seperti Baru', 'Baik', 'Cukup'], true)) {
            $errors[] = 'Kondisi fisik buku wajib dipilih.';
        }
        if ($lokasi === '') {
            $errors[] = 'Lokasi kampus pertemuan (COD) wajib diisi.';
        }
        if ($preferensi === '' || mb_strlen($preferensi) > 255) {
            $errors[] = 'Preferensi buku yang diinginkan wajib diisi (maksimal 255 karakter).';
        }

        $uploadRes = upload_image($_FILES['foto_buku'] ?? [], 'books');
        if (!$uploadRes['status']) {
            $errors[] = $uploadRes['msg'];
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO books (user_id, category_id, judul_buku, penulis, kondisi_buku, lokasi_kampus, preferensi_tukar, foto_buku, status_buku)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Tersedia')
            ");
            $stmt->execute([
                $currentUser['id'],
                $category_id,
                $judul,
                $penulis !== '' ? $penulis : null,
                $kondisi,
                $lokasi,
                $preferensi,
                $uploadRes['filename']
            ]);

            $_SESSION['flash_success'] = 'Buku "' . $judul . '" berhasil diposting dan langsung tampil di katalog!';
            header("Location: index.php");
            exit;
        }
    }
}

$pageTitle = 'Posting Buku Baru - TukarBuku';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="bg-white border rounded-4 p-4 p-lg-5 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Posting Buku Baru</h4>
                    <p class="text-muted small mb-0">Lengkapi detail buku yang ingin Anda tukarkan di area kampus.</p>
                </div>
                <a href="buku_saya.php" class="btn btn-light border btn-sm fw-semibold">Buku Saya</a>
            </div>

            <?php if (!$isVerified): ?>
                <div class="alert alert-warning small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Akun Belum Terverifikasi:</strong> Status akun Anda saat ini adalah <strong><?= e($currentUser['status_akun']) ?></strong>. Hanya mahasiswa yang foto KTM-nya telah diverifikasi oleh Admin yang dapat memposting buku.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger small">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="pasang_buku.php" enctype="multipart/form-data">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Judul Buku <span class="text-danger">*</span></label>
                    <input type="text" name="judul_buku" class="form-control" required value="<?= e($judul) ?>" placeholder="Contoh: Pemrograman Web Dasar" <?= !$isVerified ? 'disabled' : '' ?>>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Penulis</label>
                        <input type="text" name="penulis" class="form-control" value="<?= e($penulis) ?>" placeholder="Contoh: Abdul Kadir" <?= !$isVerified ? 'disabled' : '' ?>>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select" required <?= !$isVerified ? 'disabled' : '' ?>>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category_id === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kondisi Fisik <span class="text-danger">*</span></label>
                        <select name="kondisi_buku" class="form-select" required <?= !$isVerified ? 'disabled' : '' ?>>
                            <option value="">-- Pilih Kondisi --</option>
                            <?php foreach (['Baru', 'Seperti Baru', 'Baik', 'Cukup'] as $k): ?>
                                <option value="<?= $k ?>" <?= $kondisi === $k ? 'selected' : '' ?>><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Lokasi Kampus (COD) <span class="text-danger">*</span></label>
                        <input type="text" name="lokasi_kampus" class="form-control" required value="<?= e($lokasi) ?>" placeholder="Contoh: Perpustakaan Kampus D" <?= !$isVerified ? 'disabled' : '' ?>>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Ingin Ditukar Dengan <span class="text-danger">*</span></label>
                    <textarea id="preferensi_tukar" name="preferensi_tukar" rows="2" maxlength="255" class="form-control" required placeholder="Contoh: Buku Basis Data, Algoritma, atau novel fiksi" <?= !$isVerified ? 'disabled' : '' ?>><?= e($preferensi) ?></textarea>
                    <div id="pref_counter" class="form-text text-end"><?= mb_strlen($preferensi) ?>/255 karakter</div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Foto Sampul Buku (JPG/PNG, maks. 2 MB) <span class="text-danger">*</span></label>
                    <input type="file" name="foto_buku" class="form-control js-image-input" data-preview="book_preview" data-error="book_error" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required <?= !$isVerified ? 'disabled' : '' ?>>
                    <div id="book_error" class="text-danger small mt-1"></div>
                    <img id="book_preview" src="#" class="img-fluid rounded mt-2 d-none" style="max-height: 180px;" alt="Pratinjau Foto Buku">
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn-bb-orange px-4" <?= !$isVerified ? 'disabled' : '' ?>>Publikasikan Buku</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
