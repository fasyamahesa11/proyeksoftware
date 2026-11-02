<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$dosen_id = isset($_GET['dosen_id']) ? (int)$_GET['dosen_id'] : 0;
if ($dosen_id <= 0) { header("Location: index.php"); exit; }

// Ambil data dosen
$stmt = mysqli_prepare($koneksi, "SELECT u.nama_lengkap FROM dosen d JOIN users u ON u.id = d.user_id WHERE d.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$dosen) { header("Location: index.php"); exit; }

// Ambil SEMUA mapel
$mapels = mysqli_query($koneksi, "SELECT id, kode_mapel, nama_mapel FROM mata_pelajaran ORDER BY nama_mapel ASC");

// Ambil mapel yang SUDAH diampu oleh dosen ini (untuk dicentang)
$stmt = mysqli_prepare($koneksi, "SELECT mapel_id FROM pengampu WHERE dosen_id = ?");
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$res_terpilih = mysqli_stmt_get_result($stmt);
$terpilih = [];
while ($r = mysqli_fetch_assoc($res_terpilih)) { $terpilih[] = $r['mapel_id']; }
mysqli_stmt_close($stmt);

$page_title  = 'Atur Pengampu';
$menu_active = 'pengampu';
$branding    = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <div class="breadcrumb-modern">
                    <a href="index.php">Pengampu</a> <span class="sep">/</span> <span>Atur</span>
                </div>
                <h1>Atur Mapel: <?= e($dosen['nama_lengkap']) ?></h1>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card-modern animate-in animate-delay-1">
                        <form action="proses_atur.php" method="POST">
                            <input type="hidden" name="dosen_id" value="<?= $dosen_id ?>">
                            
                            <div class="alert alert-info small py-2">
                                <i class="bi bi-info-circle-fill"></i> Centang mata pelajaran yang diampu oleh dosen ini.
                            </div>

                            <div class="row g-2 mb-4">
                                <?php while ($mp = mysqli_fetch_assoc($mapels)): ?>
                                    <div class="col-md-6">
                                        <label class="border p-3 rounded w-100 d-flex align-items-center gap-2" style="cursor:pointer; transition:all 0.2s;">
                                            <input type="checkbox" name="mapel_ids[]" value="<?= $mp['id'] ?>" 
                                                <?= in_array($mp['id'], $terpilih) ? 'checked' : '' ?> 
                                                class="form-check-input mt-0">
                                            <div>
                                                <div class="fw-bold small"><?= e($mp['nama_mapel']) ?></div>
                                                <small class="text-muted" style="font-size:0.7rem;"><?= e($mp['kode_mapel']) ?></small>
                                            </div>
                                        </label>
                                    </div>
                                <?php endwhile; ?>
                            </div>

                            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                                <button type="submit" class="btn-modern primary"><i class="bi bi-save"></i> Simpan Pengampu</button>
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