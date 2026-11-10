<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id = (int)$_GET['id'];
$stmt = mysqli_prepare($koneksi, "SELECT * FROM mata_pelajaran WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$mp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mp) { header("Location: index.php"); exit; }

$page_title = 'Edit Mapel'; $menu_active = 'mapel';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="page-header animate-in">
                <h1>Edit Mata Pelajaran</h1>
            </div>
            <div class="card-modern animate-in">
                <form action="proses_edit.php" method="POST">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Kode Mapel</label>
                        <input type="text" name="kode_mapel" class="form-control" value="<?= e($mp['kode_mapel']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Nama Mapel</label>
                        <input type="text" name="nama_mapel" class="form-control" value="<?= e($mp['nama_mapel']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?= e($mp['deskripsi']) ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small">Jurusan</label>
                        <select name="jurusan" class="form-select">
                            <option value="Semua" <?= $mp['jurusan']=='Semua'?'selected':'' ?>>Semua Jurusan</option>
                            <option value="AVSEC" <?= $mp['jurusan']=='AVSEC'?'selected':'' ?>>AVSEC</option>
                            <option value="Airlines Crew" <?= $mp['jurusan']=='Airlines Crew'?'selected':'' ?>>Airlines Crew</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Perubahan</button>
                    <a href="index.php" class="btn btn-light">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
