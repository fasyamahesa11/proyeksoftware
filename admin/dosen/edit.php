<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['error'] = "ID Dosen tidak valid.";
    header("Location: index.php");
    exit;
}

// Ambil data dosen & user
$stmt = mysqli_prepare($koneksi, 
    "SELECT d.id, d.nip, d.jabatan, d.bidang_keahlian, 
            u.nama_lengkap, u.email, u.username, u.status
     FROM dosen d
     JOIN users u ON u.id = d.user_id
     WHERE d.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$dosen) {
    $_SESSION['error'] = "Data dosen tidak ditemukan.";
    header("Location: index.php");
    exit;
}

$page_title  = 'Edit Dosen';
$menu_active = 'dosen';
$branding    = require __DIR__ . '/../../config/branding.php';

$error = $_SESSION['error'] ?? ''; unset($_SESSION['error']);
$old   = $_SESSION['old'] ?? [];   unset($_SESSION['old']);

// Gabungkan data lama dengan input error (jika ada)
$val = array_merge($dosen, $old);

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="app-content">
            
            <div class="page-header animate-in">
                <div class="breadcrumb-modern">
                    <a href="<?= baseUrl() ?>/admin/dashboard.php">Beranda</a>
                    <span class="sep">/</span>
                    <a href="index.php">Dosen</a>
                    <span class="sep">/</span>
                    <span>Edit</span>
                </div>
                <h1>Edit Data Dosen</h1>
                <p>Perbarui informasi profil dosen di bawah ini.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert-modern danger animate-in">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card-modern animate-in animate-delay-1">
                        <form action="proses_edit.php" method="POST">
                            <!-- Kirim ID tersembunyi -->
                            <input type="hidden" name="id" value="<?= $id ?>">
                            
                            <h6 class="fw-bold mb-3 text-primary border-bottom pb-2">A. Akun Login</h6>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_lengkap" class="form-control" value="<?= e($val['nama_lengkap']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" value="<?= e($val['email']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Username <span class="text-danger">*</span></label>
                                    <input type="text" name="username" class="form-control" value="<?= e($val['username']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Status Akun</label>
                                    <select name="status" class="form-select">
                                        <option value="aktif" <?= $val['status']=='aktif'?'selected':'' ?>>Aktif</option>
                                        <option value="nonaktif" <?= $val['status']=='nonaktif'?'selected':'' ?>>Nonaktif</option>
                                    </select>
                                </div>
                            </div>

                            <h6 class="fw-bold mb-3 text-primary border-bottom pb-2">B. Data Dosen</h6>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">NIP <span class="text-danger">*</span></label>
                                    <input type="text" name="nip" class="form-control" value="<?= e($val['nip']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Jabatan</label>
                                    <input type="text" name="jabatan" class="form-control" value="<?= e($val['jabatan']) ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Bidang Keahlian</label>
                                    <input type="text" name="bidang_keahlian" class="form-control" value="<?= e($val['bidang_keahlian']) ?>">
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                                <button type="submit" class="btn-modern primary">
                                    <i class="bi bi-save"></i> Simpan Perubahan
                                </button>
                                <a href="index.php" class="btn-modern ghost">
                                    Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>