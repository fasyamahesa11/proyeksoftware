<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = (int)$_SESSION['user_id'];

// 1. Ambil ID Dosen yang login
$q_dosen = mysqli_query($koneksi, "SELECT id FROM dosen WHERE user_id = $user_id LIMIT 1");
$d_dosen = mysqli_fetch_assoc($q_dosen);
$dosen_id = $d_dosen['id'] ?? 0;

// 2. QUERY LANGSUNG DARI TABEL KUIS (kelas_id ada di kuis, bukan di pertemuan)
$sql = "SELECT DISTINCT q.*, mp.nama_mapel, p.nama_pertemuan, q.kelas_id AS kelas_id_asli, q.mapel_id
        FROM kuis q
        LEFT JOIN pertemuan p ON p.id = q.pertemuan_id
        LEFT JOIN mata_pelajaran mp ON mp.id = q.mapel_id
        LEFT JOIN kelas k ON k.id = q.kelas_id
        LEFT JOIN pengampu pg ON pg.mapel_id = q.mapel_id
        WHERE mp.dosen_id = $dosen_id OR pg.dosen_id = $dosen_id OR k.dosen_id = $dosen_id
        ORDER BY q.id DESC";

$result = mysqli_query($koneksi, $sql);

if (!$result) {
    die("<div class='alert alert-danger m-4'><b>Error SQL:</b> " . mysqli_error($koneksi) . "</div>");
}

$page_title = 'Kuis Saya'; $menu_active = 'kuis';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in d-flex justify-content-between align-items-center">
                <div>
                    <h1>Daftar Kuis</h1>
                    <p>Kelola kuis dan pantau evaluasi pembelajaran taruna/i.</p>
                </div>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($q = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column border-start border-4 border-primary" style="border-left-width: 5px !important;">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary"><?= e($q['nama_mapel'] ?? 'Mata Pelajaran') ?></span>
                                </div>
                                
                                <h5 class="fw-bold mb-1" style="font-size:1.1rem;"><?= e($q['judul'] ?? 'Kuis Baru') ?></h5>
                                <small class="text-muted mb-3 d-block"><i class="bi bi-calendar-event"></i> <?= e($q['nama_pertemuan'] ?? 'Pertemuan tidak diketahui') ?></small>
                                
                                <div class="d-flex gap-2 mt-auto pt-2">
                                    <a href="<?= baseUrl() ?>/dosen/detail_kuis.php?id=<?= $q['id'] ?>" class="btn-modern outline flex-grow-1 justify-content-center text-center text-decoration-none">
                                        <i class="bi bi-list-check"></i> Detail
                                    </a>
                                    <a href="<?= baseUrl() ?>/dosen/kelas.php?kelas_id=<?= $q['kelas_id_asli'] ?>&mapel_id=<?= $q['mapel_id'] ?>#pertemuan-<?= $q['pertemuan_id'] ?>" class="btn-modern primary flex-grow-1 justify-content-center text-center text-decoration-none">
                                        <i class="bi bi-box-arrow-in-right"></i> Ke Kelas
                                    </a>
                                </div>
                            </div> 
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill"></i> Anda belum membuat kuis apapun.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?> 