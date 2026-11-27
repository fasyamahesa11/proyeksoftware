<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];
$ta_id = (int)$_GET['ta_id'];

$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'] ?? 0;

$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE id = $ta_id AND status = 'nonaktif'"));
if (!$ta) { header("Location: arsip.php"); exit; }

// Ambil kelas dosen ini di tahun ajaran tersebut
$q_kelas = mysqli_query($koneksi, "
    SELECT k.id AS kelas_id, k.kode_kelas, mp.nama_mapel
    FROM kelas k
    JOIN mata_pelajaran mp ON mp.id = k.mapel_id
    WHERE k.tahun_ajaran_id = $ta_id AND k.dosen_id = $dosen_id
    ORDER BY mp.nama_mapel ASC
");

$page_title = 'Detail Arsip'; $menu_active = 'arsip';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="mb-3 animate-in">
                <a href="arsip.php" class="text-decoration-none text-muted">
                    <i class="bi bi-arrow-left"></i> Kembali ke Arsip
                </a>
            </div>

            <div class="page-header animate-in mb-4">
                <h1>Arsip <?= e($ta['tahun']) ?> (<?= e($ta['semester']) ?>)</h1>
                <p>Hanya baca — data tidak bisa diubah.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php while($k = mysqli_fetch_assoc($q_kelas)): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card-modern h-100 d-flex flex-column">
                            <span class="badge bg-secondary mb-2 align-self-start"><?= e($k['kode_kelas']) ?></span>
                            <h5 class="fw-bold mb-3"><?= e($k['nama_mapel']) ?></h5>
                            <a href="kelas.php?kelas_id=<?= $k['kelas_id'] ?>&mode=readonly" class="btn-modern outline w-100 justify-content-center mt-auto">
                                <i class="bi bi-eye"></i> Lihat (Read-Only)
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>