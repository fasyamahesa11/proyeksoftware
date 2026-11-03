<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil ID Dosen
$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosen_id = $dosen['id'] ?? 0;

// Ambil semua kelas yang diampu dosen ini di tahun aktif
$sql = "SELECT k.id AS kelas_id, k.kode_kelas, mp.nama_mapel
        FROM kelas k
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
        WHERE k.dosen_id = ? AND ta.status = 'aktif'
        ORDER BY mp.nama_mapel ASC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$list_kelas = mysqli_stmt_get_result($stmt);

$page_title = 'Rekap Nilai Kelas'; $menu_active = 'rekap_dosen';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1>Rekap Nilai Kelas</h1>
                <p>Lihat rangkuman nilai Taruna di setiap kelas yang Anda ampu.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($list_kelas) > 0): ?>
                    <?php while($k = mysqli_fetch_assoc($list_kelas)): ?>
                        <div class="col-md-6">
                            <div class="card-modern h-100">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <span class="badge bg-primary mb-2"><?= e($k['kode_kelas']) ?></span>
                                        <h5 class="fw-bold mb-0"><?= e($k['nama_mapel']) ?></h5>
                                    </div>
                                    <i class="bi bi-graph-up-arrow fs-3 text-muted opacity-50"></i>
                                </div>
                                <a href="lihat_nilai_kelas.php?kelas_id=<?= $k['kelas_id'] ?>" class="btn btn-outline-primary w-100 fw-bold mt-3">
                                    <i class="bi bi-eye"></i> Lihat Rekap Nilai Taruna
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-warning">Anda belum di-assign ke kelas manapun di tahun ajaran aktif.</div></div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>