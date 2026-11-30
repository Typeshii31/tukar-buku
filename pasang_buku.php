<?php
require_once 'config/database.php';

// FR-29: Hanya pengguna berstatus Terverifikasi yang boleh mengakses
if (!$currentUser) {
    header("Location: login.php");
    exit;
}
if ($currentUser['status_akun'] !== 'Terverifikasi') {
    $_SESSION['flash_error'] = 'Akun Anda belum terverifikasi. Anda belum dapat memasang buku.';
    header("Location: index.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY nama_kategori ASC")->fetchAll();
$errors = [];
$old = [
    'judul_buku' => '',
    'penulis' => '',
    'category_id' => '',
    'kondisi_buku' => '',
    'lokasi_kampus' => '',
    'preferensi_tukar' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['judul_buku'] = trim($_POST['judul_buku'] ?? '');
    $old['penulis'] = trim($_POST['penulis'] ?? ''); // FR-31: Opsional
    $old['category_id'] = (int)($_POST['category_id'] ?? 0);
    $old['kondisi_buku'] = $_POST['kondisi_buku'] ?? '';
    $old['lokasi_kampus'] = trim($_POST['lokasi_kampus'] ?? '');
    $old['preferensi_tukar'] = trim($_POST['preferensi_tukar'] ?? '');

    // FR-31: Validasi wajib diisi
    if ($old['judul_buku'] === '') $errors['judul_buku'] = 'Kolom judul buku wajib diisi';
    if ($old['category_id'] <= 0) $errors['category_id'] = 'Silakan pilih kategori buku';
    if (!in_array($old['kondisi_buku'], ['Baru', 'Seperti Baru', 'Baik', 'Cukup'])) {
        $errors['kondisi_buku'] = 'Silakan pilih kondisi buku';
    }
    if ($old['lokasi_kampus'] === '') $errors['lokasi_kampus'] = 'Lokasi temu di kampus wajib diisi';
    if ($old['preferensi_tukar'] === '') {
        $errors['preferensi_tukar'] = 'Catatan ingin ditukar dengan wajib diisi';
    } elseif (mb_strlen($old['preferensi_tukar']) > 255) {
        // FR-32: Maksimal 255 karakter
        $errors['preferensi_tukar'] = 'Catatan maksimal 255 karakter';
    }

    // FR-33 & FR-35: Validasi Upload Foto Buku
    $bookFilename = null;
    if (empty($errors)) {
        $uploadRes = upload_image($_FILES['foto_buku'] ?? null, 'books');
        if (!$uploadRes['status']) {
            $errors['foto_buku'] = $uploadRes['msg'];
        } else {
            $bookFilename = $uploadRes['filename'];
        }
    }

    if (empty($errors)) {
        // FR-34 & FR-36: Simpan dengan status Tersedia dan langsung tampil
        $stmt = $pdo->prepare("
            INSERT INTO books (user_id, category_id, judul_buku, penulis, kondisi_buku, lokasi_kampus, preferensi_tukar, foto_buku, status_buku)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Tersedia')
        ");
        $stmt->execute([
            $currentUser['id'],
            $old['category_id'],
            $old['judul_buku'],
            $old['penulis'] !== '' ? $old['penulis'] : null,
            $old['kondisi_buku'],
            $old['lokasi_kampus'],
            $old['preferensi_tukar'],
            $bookFilename
        ]);
        $newBookId = $pdo->lastInsertId();

        $_SESSION['flash_success'] = 'Buku berhasil dipasang dan langsung tampil di katalog!';
        header("Location: detail_buku.php?id=" . $newBookId);
        exit;
    }
}

$pageTitle = 'Posting Buku Baru - TukarBuku';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
            <h3 class="fw-bold mb-1" style="color: #0F5C54;">Posting Buku Baru</h3>
            <p class="text-muted small mb-4">Lengkapi informasi buku fisik Anda agar mudah ditemukan mahasiswa lain.</p>

            <form method="POST" action="pasang_buku.php" enctype="multipart/form-data" novalidate>
                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Judul Buku <span class="text-danger">*</span></label>
                        <input type="text" name="judul_buku" class="form-control <?= isset($errors['judul_buku']) ? 'is-invalid' : '' ?>" value="<?= e($old['judul_buku']) ?>" placeholder="Contoh: Kalkulus Jilid 1">
                        <?php if (isset($errors['judul_buku'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['judul_buku']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Penulis / Pengarang <span class="text-muted small">(Opsional)</span></label>
                        <input type="text" name="penulis" class="form-control" value="<?= e($old['penulis']) ?>" placeholder="Contoh: Purcell">
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $old['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category_id'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['category_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kondisi Fisik Buku <span class="text-danger">*</span></label>
                        <select name="kondisi_buku" class="form-select <?= isset($errors['kondisi_buku']) ? 'is-invalid' : '' ?>">
                            <option value="">-- Pilih Kondisi --</option>
                            <?php foreach (['Baru', 'Seperti Baru', 'Baik', 'Cukup'] as $kondisi): ?>
                                <option value="<?= $kondisi ?>" <?= $old['kondisi_buku'] === $kondisi ? 'selected' : '' ?>>
                                    <?= $kondisi ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['kondisi_buku'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['kondisi_buku']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Lokasi Temu di Kampus (COD) <span class="text-danger">*</span></label>
                    <input type="text" name="lokasi_kampus" class="form-control <?= isset($errors['lokasi_kampus']) ? 'is-invalid' : '' ?>" value="<?= e($old['lokasi_kampus']) ?>" placeholder="Contoh: Perpustakaan Kampus D atau Kantin Gedung 4">
                    <?php if (isset($errors['lokasi_kampus'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['lokasi_kampus']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <label class="form-label fw-semibold">Buku yang Ingin Ditukar (Preferensi Barter) <span class="text-danger">*</span></label>
                        <span id="pref_counter" class="small text-muted">0/255 karakter</span>
                    </div>
                    <textarea id="preferensi_tukar" name="preferensi_tukar" rows="2" maxlength="255" class="form-control <?= isset($errors['preferensi_tukar']) ? 'is-invalid' : '' ?>" placeholder="Contoh: Buku Algoritma semester 3 atau novel fiksi"><?= e($old['preferensi_tukar']) ?></textarea>
                    <?php if (isset($errors['preferensi_tukar'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['preferensi_tukar']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Upload Foto Sampul Buku <span class="text-danger">*</span></label>
                    <div class="upload-box" onclick="document.getElementById('foto_buku').click()">
                        <i class="bi bi-image fs-1 text-muted"></i>
                        <p class="mb-1 fw-semibold">Klik untuk unggah foto fisik buku</p>
                        <span class="text-muted small">Format JPG atau PNG, maksimal 2 MB</span>
                        <div id="book_filename" class="text-success small fw-semibold mt-2"></div>
                        <img id="book_preview" src="#" alt="Pratinjau Buku" class="img-fluid rounded mt-2 d-none" style="max-height: 200px;">
                    </div>
                    <input type="file" id="foto_buku" name="foto_buku" accept=".jpg,.jpeg,.png" class="d-none js-image-input" data-preview="book_preview" data-error="book_error" data-filename="book_filename">
                    <div id="book_error" class="text-danger small mt-1"><?= e($errors['foto_buku'] ?? '') ?></div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-tb-primary px-4">Publikasikan Postingan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
