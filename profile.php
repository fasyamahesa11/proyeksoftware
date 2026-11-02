<?php
require_once __DIR__ . '/koneksi.php';
cekLogin(); // Bisa diakses semua role

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// Ambil data user
$stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Ambil data tambahan (NIP untuk Dosen, NIT/Angkatan untuk Taruna)
$data_tambahan = [];
if ($role == 'dosen') {
    $q = mysqli_query($koneksi, "SELECT * FROM dosen WHERE user_id = $user_id");
    $data_tambahan = mysqli_fetch_assoc($q);
} elseif ($role == 'taruna') {
    $q = mysqli_query($koneksi, "SELECT * FROM taruna WHERE user_id = $user_id");
    $data_tambahan = mysqli_fetch_assoc($q);
}

$page_title = 'Profil Saya'; $menu_active = 'profile';
$branding = require __DIR__ . '/config/branding.php';
include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Profil Saya</h1>
                <p>Kelola informasi akun dan data pribadi Anda.</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show animate-in">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Kolom Kiri: Kartu Identitas -->
                <div class="col-lg-4 animate-in animate-delay-1">
                    <div class="card-modern text-center">
                        <?php 
                        // Tampilkan foto profil atau huruf depan jika belum ada foto
                        if (!empty($user['foto_profil']) && file_exists('uploads/profil/' . $user['foto_profil'])): 
                        ?>
                            <img src="<?= baseUrl() ?>/uploads/profil/<?= e($user['foto_profil']) ?>" alt="Foto Profil" class="rounded-circle mx-auto mb-3" style="width: 120px; height: 120px; object-fit: cover; border: 4px solid var(--primary);">
                        <?php else: ?>
                            <div class="rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 120px; height: 120px; background: linear-gradient(135deg, var(--primary), var(--primary-light)); color: #fff; font-size: 3rem; font-weight: 700;">
                                <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>

                        <h4 class="fw-bold mb-1"><?= e($user['nama_lengkap']) ?></h4>
                        <span class="badge bg-primary mb-3 text-uppercase"><?= e($user['role']) ?></span>
                        <p class="text-muted small mb-4"><?= e($user['email']) ?></p>

                        <div class="text-start bg-light p-3 rounded-3 small">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Username:</span>
                                <strong><?= e($user['username']) ?></strong>
                            </div>
                            <?php if ($role == 'dosen'): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">NIP:</span>
                                    <strong><?= e($data_tambahan['nip'] ?? '-') ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Bidang:</span>
                                    <strong><?= e($data_tambahan['bidang_keahlian'] ?? '-') ?></strong>
                                </div>
                            <?php elseif ($role == 'taruna'): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">NPM:</span>
                                    <strong><?= e($data_tambahan['nit'] ?? '-') ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Angkatan:</span>
                                    <strong><?= e($data_tambahan['angkatan'] ?? '-') ?></strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Jurusan:</span>
                                    <strong><?= e($data_tambahan['jurusan'] ?? '-') ?></strong>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Form Edit Profil -->
                <div class="col-lg-8 animate-in animate-delay-2">
                    <div class="card-modern">
                        <h5 class="fw-bold mb-4 border-bottom pb-2">Edit Informasi Profil</h5>
                        
                        <form action="proses_profil.php" method="POST" enctype="multipart/form-data">
                            
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_lengkap" class="form-control" value="<?= e($user['nama_lengkap']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">No. Telepon / WhatsApp</label>
                                    <input type="text" name="no_telepon" class="form-control" value="<?= e($user['no_telepon']) ?>" placeholder="cth: 08123456789">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Foto Profil (Opsional)</label>
                                    <input type="file" name="foto_profil" class="form-control" accept="image/jpeg, image/png, image/jpg">
                                    <small class="text-muted" style="font-size: 0.7rem;">Format: JPG/PNG. Maks 2MB.</small>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold small">Biodata Singkat</label>
                                <textarea name="biodata" class="form-control" rows="3" placeholder="Ceritakan sedikit tentang diri Anda..."><?= e($user['biodata']) ?></textarea>
                            </div>

                            <hr>
                            <h6 class="fw-bold mb-3">Ganti Password (Opsional)</h6>
                            <div class="alert alert-info py-2 small">
                                <i class="bi bi-info-circle"></i> Biarkan kosong jika tidak ingin mengganti password.
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Password Baru</label>
                                    <input type="password" name="password_baru" class="form-control" minlength="6" placeholder="Minimal 6 karakter">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Konfirmasi Password</label>
                                    <input type="password" name="konfirmasi_password" class="form-control" minlength="6">
                                </div>
                            </div>

                            <button type="submit" class="btn-modern primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                        </form>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>