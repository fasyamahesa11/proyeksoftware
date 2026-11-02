<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$page_title  = 'Tambah Dosen';
$menu_active = 'dosen';
$branding    = require __DIR__ . '/../../config/branding.php';

// Ambil error & input lama dari session (jika ada)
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
                    <a href="index.php">Dosen</a>
                    <span class="sep">/</span>
                    <span>Tambah</span>
                </div>
                <h1>Tambah Dosen Baru</h1>
                <p>Isi data di bawah ini untuk membuat akun dan profil dosen.</p>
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
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_lengkap" class="form-control" placeholder="cth: Capt. Budi Santoso" value="<?= e($old['nama_lengkap'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control" placeholder="cth: budi@muliaangkasa.sch.id" value="<?= e($old['email'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Username <span class="text-danger">*</span></label>
                                    <input type="text" name="username" class="form-control" placeholder="cth: budi" value="<?= e($old['username'] ?? '') ?>" required>
                                    <small class="text-muted" style="font-size:0.75rem;">Tanpa spasi, huruf kecil disarankan.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Password Default <span class="text-danger">*</span></label>
                                    <input type="text" name="password" class="form-control" value="dosen123" readonly>
                                    <small class="text-muted" style="font-size:0.75rem;">Dosen bisa mengganti password nanti.</small>
                                </div>
                            </div>

                            <h6 class="fw-bold mb-3 text-primary border-bottom pb-2">B. Data Dosen</h6>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">NIP <span class="text-danger">*</span></label>
                                    <input type="text" name="nip" class="form-control" placeholder="cth: NIP-001" value="<?= e($old['nip'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Jabatan</label>
                                    <input type="text" name="jabatan" class="form-control" placeholder="cth: Instruktur Senior" value="<?= e($old['jabatan'] ?? '') ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Bidang Keahlian</label>
                                    <input type="text" name="bidang_keahlian" class="form-control" placeholder="cth: Aerodinamika" value="<?= e($old['bidang_keahlian'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                                <button type="submit" class="btn-modern primary">
                                    <i class="bi bi-save"></i> Simpan Data Dosen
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