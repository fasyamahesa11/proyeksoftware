<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$id = (int)$_GET['id'];
$kelas_id = (int)$_GET['kelas_id'];

// Ambil data pertemuan
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pertemuan WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$p) { header("Location: kelas.php?kelas_id=$kelas_id"); exit; }

// Proses Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_pertemuan']);
    $tgl  = $_POST['tanggal'];
    
    $stmt = mysqli_prepare($koneksi, "UPDATE pertemuan SET nama_pertemuan = ?, tanggal = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $nama, $tgl, $id);
    mysqli_stmt_execute($stmt);
    
    $_SESSION['success'] = "Pertemuan berhasil diperbarui.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$page_title = 'Edit Pertemuan'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern animate-in">
                <h4 class="fw-bold mb-4">Edit Pertemuan</h4>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Pertemuan</label>
                        <input type="text" name="nama_pertemuan" class="form-control" value="<?= e($p['nama_pertemuan']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= e($p['tanggal']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Perubahan</button>
                    <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="btn btn-light">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>