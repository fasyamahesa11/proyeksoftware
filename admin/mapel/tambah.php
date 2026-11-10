<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$page_title  = 'Tambah Mapel';
$menu_active = 'mapel';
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
                    <a href="index.php">Mapel</a>
                    <span class="sep">/</span>
                    <span>Tambah</span>
                </div>
                <h1>Tambah Mata Pelajaran</h1>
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
                            
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold small">Kode Mapel <span class="text-danger">*</span></label>
                                    <input type="text" name="kode_mapel" class="form-control" placeholder="cth: AER-101" value="<?= e($old['kode_mapel'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold small">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_mapel" class="form-control" placeholder="cth: Dasar Aerodinamika" value="<?= e($old['nama_mapel'] ?? '') ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold small">Deskripsi (Opsional)</label>
                                    <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan secara singkat tentang mapel ini..."><?= e($old['deskripsi'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <label class="form-label fw-semibold small">Khusus Jurusan <span class="text-danger">*</span></label>
                                    <select name="jurusan" class="form-select" required>
                                        <option value="Semua">Semua Jurusan (Umum)</option>
                                        <option value="AVSEC">AVSEC (Aviation Security)</option>
                                        <option value="Airlines Crew">Airlines Crew</option>
                                    </select>
                                    <small class="text-muted">Pilih jurusan yang berhak mengambil mapel ini.</small>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                                <button type="submit" class="btn-modern primary">
                                    <i class="bi bi-save"></i> Simpan Mapel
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
