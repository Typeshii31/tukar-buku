<?php
require_once 'config/database.php';

if ($currentUser) {
    header("Location: index.php");
    exit;
}

$errors = [];
$old = [
    'nama_lengkap' => '',
    'npm' => '',
    'program_studi' => '',
    'email' => '',
    'whatsapp' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['npm'] = trim($_POST['npm'] ?? '');
    $old['program_studi'] = trim($_POST['program_studi'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['whatsapp'] = trim($_POST['whatsapp'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // FR-02: Wajib diisi
    if ($old['nama_lengkap'] === '') $errors['nama_lengkap'] = 'Kolom ini wajib diisi';
    if ($old['npm'] === '') $errors['npm'] = 'Kolom ini wajib diisi';
    if ($old['program_studi'] === '') $errors['program_studi'] = 'Kolom ini wajib diisi';
    if ($old['email'] === '') $errors['email'] = 'Kolom ini wajib diisi';
    if ($old['whatsapp'] === '') $errors['whatsapp'] = 'Kolom ini wajib diisi';
    if ($password === '') $errors['password'] = 'Kolom ini wajib diisi';
    if ($confirm_password === '') $errors['confirm_password'] = 'Kolom ini wajib diisi';

    // Validasi Format Email
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format alamat email tidak valid';
    }

    // FR-06: Validasi Nomor WhatsApp (hanya angka, simpan format 62xxxxxxxxxx)
    $waClean = preg_replace('/[^0-9]/', '', $old['whatsapp']);
    if ($old['whatsapp'] !== '' && (!ctype_digit($waClean) || strlen($waClean) < 10 || strlen($waClean) > 15)) {
        $errors['whatsapp'] = 'Nomor WhatsApp hanya boleh angka (10-15 digit)';
    }

    // FR-04: Password minimal 8 karakter & sama dengan konfirmasi
    if ($password !== '' && strlen($password) < 8) {
        $errors['password'] = 'Kata sandi minimal 8 karakter';
    }
    if ($confirm_password !== '' && $password !== $confirm_password) {
        $errors['confirm_password'] = 'Konfirmasi kata sandi tidak cocok';
    }

    // FR-03: Cek Email atau NPM sudah terdaftar
    if (empty($errors['email']) && empty($errors['npm'])) {
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR npm = ?");
        $checkStmt->execute([$old['email'], $old['npm']]);
        if ($checkStmt->fetch()) {
            $errors['email'] = 'Email atau NPM sudah terdaftar';
            $errors['npm'] = 'Email atau NPM sudah terdaftar';
        }
    }

    // FR-05 & FR-09: Validasi Upload KTM sebelum simpan user
    $ktmFilename = null;
    if (empty($errors)) {
        $uploadRes = upload_image($_FILES['foto_ktm'] ?? null, 'ktm');
        if (!$uploadRes['status']) {
            $errors['foto_ktm'] = $uploadRes['msg'];
        } else {
            $ktmFilename = $uploadRes['filename'];
        }
    }

    if (empty($errors)) {
        // FR-07: Hash Bcrypt, FR-08: Status Pending & Role Member
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $waNormalized = normalize_wa($waClean);

        $insertStmt = $pdo->prepare("
            INSERT INTO users (nama_lengkap, npm, program_studi, email, whatsapp, password, foto_ktm, role, status_akun)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Member', 'Pending')
        ");
        $insertStmt->execute([
            $old['nama_lengkap'],
            $old['npm'],
            $old['program_studi'],
            $old['email'],
            $waNormalized,
            $hashedPassword,
            $ktmFilename
        ]);

        // FR-04 (Urutan aksi 3.1.2 poin 4)
        $_SESSION['flash_success'] = 'Pendaftaran berhasil. Akun Anda sedang menunggu verifikasi Admin.';
        header("Location: login.php");
        exit;
    }
}

$pageTitle = 'Daftar Akun Mahasiswa - TukarBuku';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
            <div class="text-center mb-4">
                <h3 class="fw-bold" style="color: #0F5C54;">Daftar Akun TukarBuku</h3>
                <p class="text-muted small">Lengkapi identitas mahasiswa dan unggah foto KTM untuk verifikasi komunitas kampus.</p>
            </div>

            <!-- Stepper Visual (Sesuai Figma Daftar1 - Daftar3) -->
            <div class="step-indicator px-3">
                <div class="text-center">
                    <div class="step-circle active mx-auto">1</div>
                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Data Diri</div>
                </div>
                <div class="step-line active mb-3"></div>
                <div class="text-center">
                    <div class="step-circle active mx-auto">2</div>
                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Foto KTM</div>
                </div>
                <div class="step-line mb-3"></div>
                <div class="text-center">
                    <div class="step-circle mx-auto">3</div>
                    <div class="text-muted mt-1" style="font-size: 0.72rem;">Verifikasi Admin</div>
                </div>
            </div>

            <form method="POST" action="register.php" enctype="multipart/form-data" novalidate>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control <?= isset($errors['nama_lengkap']) ? 'is-invalid' : '' ?>" value="<?= e($old['nama_lengkap']) ?>" placeholder="Sesuai KTM">
                    <?php if (isset($errors['nama_lengkap'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['nama_lengkap']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">NPM <span class="text-danger">*</span></label>
                        <input type="text" name="npm" class="form-control <?= isset($errors['npm']) ? 'is-invalid' : '' ?>" value="<?= e($old['npm']) ?>" placeholder="Contoh: 10124624">
                        <?php if (isset($errors['npm'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['npm']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Program Studi <span class="text-danger">*</span></label>
                        <input type="text" name="program_studi" class="form-control <?= isset($errors['program_studi']) ? 'is-invalid' : '' ?>" value="<?= e($old['program_studi']) ?>" placeholder="Contoh: Sistem Informasi">
                        <?php if (isset($errors['program_studi'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['program_studi']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Email Aktif <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= e($old['email']) ?>" placeholder="nama@student.gunadarma.ac.id">
                    <?php if (isset($errors['email'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                    <input type="text" name="whatsapp" class="form-control <?= isset($errors['whatsapp']) ? 'is-invalid' : '' ?>" value="<?= e($old['whatsapp']) ?>" placeholder="Contoh: 081234567890 atau 6281234567890">
                    <div class="form-text">Akan otomatis disimpan dalam format internasional 62xxxxxxxxxx.</div>
                    <?php if (isset($errors['whatsapp'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['whatsapp']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" placeholder="Minimal 8 karakter">
                        <?php if (isset($errors['password'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" placeholder="Ulangi kata sandi">
                        <?php if (isset($errors['confirm_password'])): ?>
                            <div class="text-danger small mt-1"><?= e($errors['confirm_password']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upload Foto KTM (Sesuai Figma Daftar2) -->
                <div class="mb-4">
                    <label class="form-label fw-semibold">Unggah Foto KTM (Kartu Tanda Mahasiswa) <span class="text-danger">*</span></label>
                    <div class="upload-box" onclick="document.getElementById('foto_ktm').click()">
                        <i class="bi bi-card-image fs-1 text-muted"></i>
                        <p class="mb-1 fw-semibold">Klik untuk memilih foto KTM</p>
                        <span class="text-muted small">Format JPG atau PNG, maksimal 2 MB</span>
                        <div id="ktm_filename" class="text-success small fw-semibold mt-2"></div>
                        <img id="ktm_preview" src="#" alt="Pratinjau KTM" class="img-fluid rounded mt-2 d-none" style="max-height: 180px;">
                    </div>
                    <input type="file" id="foto_ktm" name="foto_ktm" accept=".jpg,.jpeg,.png" class="d-none js-image-input" data-preview="ktm_preview" data-error="ktm_error" data-filename="ktm_filename">
                    <div id="ktm_error" class="text-danger small mt-1"><?= e($errors['foto_ktm'] ?? '') ?></div>
                </div>

                <button type="submit" class="btn btn-tb-primary w-100 py-2">Selesaikan Pendaftaran</button>
            </form>

            <p class="text-center small text-muted mt-3 mb-0">
                Sudah punya akun? <a href="login.php" class="fw-semibold text-decoration-none" style="color: #0F5C54;">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
