<?php
require_once 'config/database.php';

if ($currentUser) {
    header("Location: " . ($currentUser['role'] === 'Admin' ? 'admin/index.php' : 'index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Verifikasi Bcrypt asli; jika akun seed bawaan (id 1..4) memakai hash dummy awal, perbarui otomatis saat login dengan 'password123'
        $isValid = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $isValid = true;
            } elseif (in_array((int)$user['id'], [1, 2, 3, 4], true) && $password === 'password123') {
                $newHash = password_hash($password, PASSWORD_BCRYPT);
                $updPass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $updPass->execute([$newHash, $user['id']]);
                $isValid = true;
            }
        }

        if ($isValid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['status_akun'] = $user['status_akun'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];

            if ($user['role'] === 'Admin') {
                header("Location: admin/index.php");
            } else {
                $redirect = $_GET['redirect'] ?? 'index.php';
                header("Location: " . $redirect);
            }
            exit;
        } else {
            $error = 'Email atau kata sandi salah.';
        }
    }
}

$pageTitle = 'Masuk - TukarBuku';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <div class="text-center mb-4">
                <h3 class="fw-bold" style="color: #0F5C54;">Masuk TukarBuku</h3>
                <p class="text-muted small">Gunakan akun mahasiswa atau administrator Anda.</p>
            </div>

            <?php if (isset($_GET['redirect'])): ?>
                <div class="alert alert-info small">
                    Silakan masuk terlebih dahulu untuk menghubungi pemilik buku.
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger small"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="nama@student.gunadarma.ac.id">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Kata Sandi</label>
                    <input type="password" name="password" class="form-control" required placeholder="Masukkan kata sandi">
                </div>
                <button type="submit" class="btn btn-tb-primary w-100 py-2">Masuk</button>
            </form>

            <div class="mt-4 pt-3 border-top small text-muted">
                <div class="fw-semibold mb-1">Akun Demo (Kata sandi: <code>password123</code>):</div>
                <div>Admin: <code>admin@tukarbukugundar.ac.id</code></div>
                <div>Member: <code>rina.aulia@student.gunadarma.ac.id</code></div>
            </div>

            <p class="text-center small text-muted mt-3 mb-0">
                Belum punya akun? <a href="register.php" class="fw-semibold text-decoration-none" style="color: #0F5C54;">Daftar sekarang</a>
            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
