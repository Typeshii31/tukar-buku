<?php
session_start();

$host = 'localhost';
$dbname = 'db_tukar_buku';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
}

// Helper Sanitasi Output (SRS 6.3.c)
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper Normalisasi WhatsApp ke format 62xxxxxxxxxx (FR-06)
function normalize_wa($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    } elseif (substr($phone, 0, 2) !== '62') {
        $phone = '62' . $phone;
    }
    return $phone;
}

// Helper Validasi & Upload Foto JPG/PNG max 2MB (FR-05, FR-09, FR-33, FR-35)
function upload_image($file, $target_subdir) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'msg' => 'Berkas foto wajib diunggah.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['status' => false, 'msg' => 'Ukuran berkas maksimal 2 MB.'];
    }
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
    } elseif (function_exists('getimagesize')) {
        $imgInfo = @getimagesize($file['tmp_name']);
        $mime = $imgInfo['mime'] ?? '';
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!array_key_exists($mime, $allowed)) {
        return ['status' => false, 'msg' => 'Format foto wajib JPG atau PNG.'];
    }
    $ext = $allowed[$mime];
    $unique_name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest_dir = __DIR__ . '/../uploads/' . $target_subdir . '/';
    if (!is_dir($dest_dir)) {
        mkdir($dest_dir, 0755, true);
    }
    if (move_uploaded_file($file['tmp_name'], $dest_dir . $unique_name)) {
        return ['status' => true, 'filename' => $unique_name];
    }
    return ['status' => false, 'msg' => 'Gagal menyimpan berkas ke server.'];
}

// Cek Status Terbaru User dari DB saat sesi aktif
if (isset($_SESSION['user_id'])) {
    $stmtUser = $pdo->prepare("SELECT id, nama_lengkap, npm, program_studi, email, whatsapp, role, status_akun, alasan_penolakan FROM users WHERE id = ?");
    $stmtUser->execute([$_SESSION['user_id']]);
    $currentUser = $stmtUser->fetch();
    if ($currentUser) {
        $_SESSION['role'] = $currentUser['role'];
        $_SESSION['status_akun'] = $currentUser['status_akun'];
        $_SESSION['nama_lengkap'] = $currentUser['nama_lengkap'];
    } else {
        session_destroy();
        $loginPath = ($isAdminPage ?? false) ? '../login.php' : 'login.php';
        header("Location: " . $loginPath);
        exit;
    }
} else {
    $currentUser = null;
}
?>
