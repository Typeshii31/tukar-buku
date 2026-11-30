<?php
$isAdminPage = true;
require_once '../config/database.php';

// FR-12 & FR-53: Batasi akses hanya untuk Admin
if (!$currentUser || $currentUser['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

// Statistik Dashboard (Sesuai Figma Home-Admin & PPT Slide 9)
$totalBukuTayang = (int)$pdo->query("SELECT COUNT(*) FROM books WHERE status_buku = 'Tersedia'")->fetchColumn();
$pendingKtm = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Member' AND status_akun = 'Pending'")->fetchColumn();
$mahasiswaTerdaftar = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Member' AND status_akun = 'Terverifikasi'")->fetchColumn();
$totalModerasiLog = (int)$pdo->query("SELECT COUNT(*) FROM moderation_logs")->fetchColumn();

$pageTitle = 'Dashboard Administrator - TukarBuku';
include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-0">Dashboard Administrator</h3>
        <p class="text-muted small mb-0">Panel verifikasi identitas KTM mahasiswa dan moderasi katalog buku kampus.</p>
    </div>
</div>

<!-- 4 Kartu Statistik Teal (Sesuai Video Frame home-admin) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card-teal shadow-sm">
            <div class="small opacity-75">Total Buku Tayang</div>
            <div class="stat-number mt-1"><?= $totalBukuTayang ?></div>
            <i class="bi bi-book position-absolute bottom-0 end-0 m-3 fs-3 opacity-50"></i>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card-teal shadow-sm">
            <div class="small opacity-75">Pendaftar Perlu Verifikasi</div>
            <div class="stat-number mt-1"><?= $pendingKtm ?></div>
            <i class="bi bi-person-badge position-absolute bottom-0 end-0 m-3 fs-3 opacity-50"></i>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card-teal shadow-sm">
            <div class="small opacity-75">Mahasiswa Terverifikasi</div>
            <div class="stat-number mt-1"><?= $mahasiswaTerdaftar ?></div>
            <i class="bi bi-people-fill position-absolute bottom-0 end-0 m-3 fs-3 opacity-50"></i>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card-teal shadow-sm">
            <div class="small opacity-75">Riwayat Moderasi</div>
            <div class="stat-number mt-1"><?= $totalModerasiLog ?></div>
            <i class="bi bi-shield-check position-absolute bottom-0 end-0 m-3 fs-3 opacity-50"></i>
        </div>
    </div>
</div>

<!-- Navigasi Cepat Modul Admin -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-person-check-fill text-success me-2"></i>Verifikasi Akun & KTM</h5>
                <span class="badge bg-warning text-dark"><?= $pendingKtm ?> Pending</span>
            </div>
            <p class="text-muted small">Tinjau foto Kartu Tanda Mahasiswa (KTM) pendaftar baru untuk menyetujui atau menolak aktivasi akun mahasiswa.</p>
            <a href="verifikasi_ktm.php" class="btn btn-tb-primary btn-sm align-self-start">Buka Antrean Verifikasi KTM</a>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-journal-check text-success me-2"></i>Moderasi Postingan Buku</h5>
                <span class="badge bg-light text-dark border"><?= $totalBukuTayang ?> Aktif</span>
            </div>
            <p class="text-muted small">Pantau seluruh buku aktif di katalog dan hapus postingan yang melanggar tata tertib atau etika kampus.</p>
            <a href="moderasi_buku.php" class="btn btn-tb-primary btn-sm align-self-start">Kelola & Moderasi Buku</a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
