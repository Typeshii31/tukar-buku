<?php
$isAdminPage = true;
require_once '../config/database.php';

// FR-12: Hanya Admin
if (!$currentUser || $currentUser['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit;
}

// Proses POST Verifikasi atau Tolak (FR-15, FR-16, FR-18)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int)($_POST['user_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $alasan = trim($_POST['alasan_penolakan'] ?? '');

    if ($decision === 'approve') {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET status_akun = 'Terverifikasi', alasan_penolakan = NULL, verified_by = ?, verified_at = NOW()
            WHERE id = ? AND role = 'Member'
        ");
        $stmt->execute([$currentUser['id'], $userId]);
        $_SESSION['flash_success'] = 'Akun mahasiswa berhasil diverifikasi.';
    } elseif ($decision === 'reject') {
        if ($alasan === '') {
            $_SESSION['flash_error'] = 'Alasan penolakan wajib diisi.';
        } else {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET status_akun = 'Ditolak', alasan_penolakan = ?, verified_by = ?, verified_at = NOW()
                WHERE id = ? AND role = 'Member'
            ");
            $stmt->execute([$alasan, $currentUser['id'], $userId]);
            $_SESSION['flash_success'] = 'Pendaftaran akun mahasiswa telah ditolak.';
        }
    } elseif ($decision === 'make_admin') {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET role = 'Admin', status_akun = 'Terverifikasi', alasan_penolakan = NULL
            WHERE id = ? AND role = 'Member'
        ");
        $stmt->execute([$userId]);
        $_SESSION['flash_success'] = 'Akun berhasil dijadikan Administrator.';
    }
    header("Location: verifikasi_ktm.php");
    exit;
}

// FR-13: Daftar antrean Pending diurutkan dari pendaftar terlama (ASC)
$pendingUsers = $pdo->query("
    SELECT * FROM users 
    WHERE role = 'Member' AND status_akun = 'Pending' 
    ORDER BY created_at ASC
")->fetchAll();

// Riwayat akun yang sudah diproses
$processedUsers = $pdo->query("
    SELECT * FROM users 
    WHERE role = 'Member' AND status_akun != 'Pending' 
    ORDER BY verified_at DESC LIMIT 10
")->fetchAll();

$pageTitle = 'Verifikasi Akun & KTM - Admin TukarBuku';
include '../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="fw-bold mb-0">Manajemen & Persetujuan Akun Mahasiswa</h4>
    <a href="index.php" class="btn btn-light border btn-sm fw-semibold"><i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard</a>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0">Antrean Verifikasi KTM (Urutan Terlama)</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Nama & NPM</th>
                    <th>Program Studi</th>
                    <th>Tanggal Daftar</th>
                    <th>Lampiran KTM</th>
                    <th>Keputusan Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pendingUsers)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Tidak ada antrean akun berstatus Pending saat ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pendingUsers as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= e($u['nama_lengkap']) ?></div>
                                <div class="small text-muted">NPM: <?= e($u['npm']) ?> &bull; <?= e($u['email']) ?></div>
                            </td>
                            <td><?= e($u['program_studi']) ?></td>
                            <td class="small"><?= date('d M Y H:i', strtotime($u['created_at'])) ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalKtm<?= $u['id'] ?>">
                                    <i class="bi bi-card-image me-1"></i>Lihat KTM
                                </button>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <!-- FR-17: Konfirmasi sebelum menyimpan -->
                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalApprove<?= $u['id'] ?>">
                                        Verifikasi
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalReject<?= $u['id'] ?>">
                                        Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Pratinjau KTM Ukuran Besar (FR-14) -->
                        <div class="modal fade" id="modalKtm<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Verifikasi Foto KTM &mdash; <?= e($u['nama_lengkap']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body text-center">
                                        <div class="row text-start bg-light p-3 rounded mb-3 small">
                                            <div class="col-md-4"><strong>Nama:</strong> <?= e($u['nama_lengkap']) ?></div>
                                            <div class="col-md-4"><strong>NPM:</strong> <?= e($u['npm']) ?></div>
                                            <div class="col-md-4"><strong>Prodi:</strong> <?= e($u['program_studi']) ?></div>
                                        </div>
                                        <?php if ($u['foto_ktm'] && file_exists('../uploads/ktm/' . $u['foto_ktm'])): ?>
                                            <img src="../uploads/ktm/<?= e($u['foto_ktm']) ?>" class="img-fluid rounded shadow" alt="KTM <?= e($u['nama_lengkap']) ?>">
                                        <?php else: ?>
                                            <div class="alert alert-secondary">Berkas foto KTM tidak ditemukan di direktori peladen (/uploads/ktm/).</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Konfirmasi Setujui (FR-15 & FR-17) -->
                        <div class="modal fade" id="modalApprove<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold">Konfirmasi Verifikasi</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        Apakah Anda yakin identitas dan foto KTM milik <strong><?= e($u['nama_lengkap']) ?> (<?= e($u['npm']) ?>)</strong> valid dan ingin diverifikasi?
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                        <form method="POST" action="verifikasi_ktm.php">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="btn btn-success">Ya, Verifikasi Akun</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Tolak dengan Alasan Wajib (FR-16 & FR-17) -->
                        <div class="modal fade" id="modalReject<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="verifikasi_ktm.php">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold text-danger">Tolak Verifikasi KTM</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p class="small">Apakah Anda yakin ingin menolak pendaftaran <strong><?= e($u['nama_lengkap']) ?></strong>?</p>
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="decision" value="reject">
                                            <label class="form-label fw-semibold small">Alasan Penolakan <span class="text-danger">*</span></label>
                                            <textarea name="alasan_penolakan" class="form-control" rows="3" required placeholder="Contoh: Foto KTM buram atau NPM tidak sesuai."></textarea>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-danger">Simpan Penolakan</button>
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

<!-- Riwayat Akun Terverifikasi / Ditolak -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0">Riwayat Keputusan Terbaru</h6>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nama & NPM</th>
                    <th>Program Studi</th>
                    <th>Status Akun</th>
                    <th>Keterangan</th>
                    <th>Hak Akses</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($processedUsers as $pu): ?>
                    <tr>
                        <td><strong><?= e($pu['nama_lengkap']) ?></strong> (<?= e($pu['npm']) ?>)</td>
                        <td><?= e($pu['program_studi']) ?></td>
                        <td>
                            <?php if ($pu['status_akun'] === 'Terverifikasi'): ?>
                                <span class="badge bg-success">Terverifikasi</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Ditolak</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted"><?= e($pu['alasan_penolakan'] ?: 'KTM valid') ?></td>
                        <td>
                            <?php if ($pu['status_akun'] === 'Terverifikasi'): ?>
                                <form method="POST" action="verifikasi_ktm.php" onsubmit="return confirm('Jadikan <?= e($pu['nama_lengkap']) ?> sebagai Admin?');">
                                    <input type="hidden" name="user_id" value="<?= $pu['id'] ?>">
                                    <input type="hidden" name="decision" value="make_admin">
                                    <button type="submit" class="btn btn-outline-dark btn-sm">Jadikan Admin</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
