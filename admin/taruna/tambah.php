<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$page_title  = 'Tambah Taruna';
$menu_active = 'taruna';
$branding    = require __DIR__ . '/../../config/branding.php';

$error = $_SESSION['error'] ?? ''; unset($_SESSION['error']);
$old   = $_SESSION['old'] ?? [];   unset($_SESSION['old']);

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
                    <a href="index.php">Taruna</a>
                    <span class="sep">/</span>
                    <span>Tambah</span>
                </div>
                <h1>Tambah Taruna Baru</h1>
                <p>Isi data di bawah ini. Akun akan langsung aktif.</p>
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
                        <form action="proses_tambah.php" method="POST">
                            
                            <h6 class="fw-bold mb-3 text-primary border-bottom pb-2">A. Akun Login</h6>
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_lengkap" class="form-control" placeholder="cth: Andi Pratama" value="<?= e($old['nama_lengkap'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" placeholder="cth: andi@email.com" value="<?= e($old['email'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Username <span class="text-danger">*</span></label>
                                    <input type="text" name="username" class="form-control" placeholder="cth: andi" value="<?= e($old['username'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Password Default <span class="text-danger">*</span></label>
                                    <input type="text" name="password" class="form-control" value="taruna123" readonly>
                                </div>
                            </div>

                            <h6 class="fw-bold mb-3 text-primary border-bottom pb-2">B. Data Taruna</h6>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">NPM <span class="text-danger">*</span></label>
                                    <input type="text" name="npm" class="form-control" placeholder="cth: 12345678" value="<?= e($old['npm'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Angkatan <span class="text-danger">*</span></label>
                                    <input type="text" name="angkatan" class="form-control" placeholder="cth: 2024" value="<?= e($old['angkatan'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Jurusan <span class="text-danger">*</span></label>
                                    <select name="jurusan" class="form-select" required>
                                        <option value="">-- Pilih Jurusan --</option>
                                        <option value="Penerbang" <?= (($old['jurusan'] ?? '')=='Penerbang'?'selected':'') ?>>Penerbang</option>
                                        <option value="Teknik Pesawat Udara" <?= (($old['jurusan'] ?? '')=='Teknik Pesawat Udara'?'selected':'') ?>>Teknik Pesawat Udara</option>
                                        <option value="Air Traffic Controller" <?= (($old['jurusan'] ?? '')=='Air Traffic Controller'?'selected':'') ?>>Air Traffic Controller</option>
                                        <option value="Manajemen Penerbangan" <?= (($old['jurusan'] ?? '')=='Manajemen Penerbangan'?'selected':'') ?>>Manajemen Penerbangan</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                                <button type="submit" class="btn-modern primary">
                                    <i class="bi bi-save"></i> Simpan Data Taruna
                                </button>
                                <a href="index.php" class="btn-modern ghost">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>