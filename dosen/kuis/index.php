<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil ID Dosen dari user_id
$stmt_dosen = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_dosen, "i", $user_id);
mysqli_stmt_execute($stmt_dosen);
$data_dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_dosen));
$dosen_id = $data_dosen['id'] ?? 0;

// Ambil kuis dari kelas yang diajar dosen ini (Menggunakan LEFT JOIN untuk jaga-jaga)
$sql = "SELECT DISTINCT q.*, k.mapel_id, mp.nama_mapel, p.nama_pertemuan
        FROM kuis q
        JOIN kelas k ON k.id = q.kelas_id
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        LEFT JOIN pertemuan p ON p.id = q.pertemuan_id
        WHERE k.dosen_id = ?
        ORDER BY q.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);

// Cek apakah ada error di query SQL
if (!$stmt) {
    die("<div class='alert alert-danger m-4'><b>Error SQL:</b> " . mysqli_error($koneksi) . "</div>");
}

mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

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
                                    <span class="badge bg-primary"><?= e($q['nama_mapel']) ?></span>
                                    <small class="text-muted" style="font-size:0.75rem;"><i class="bi bi-clock"></i> <?= date('d M Y', strtotime($q['created_at'])) ?></small>
                                </div>
                                
                                <!-- Catatan: Ubah $q['judul'] menjadi nama kolom yang benar jika di tabel kuis namanya bukan 'judul' -->
                                <h5 class="fw-bold mb-1" style="font-size:1.1rem;"><?= e($q['judul'] ?? 'Kuis') ?></h5>
                                <small class="text-muted mb-3 d-block"><i class="bi bi-calendar-event"></i> <?= e($q['nama_pertemuan']) ?></small>
                                
                                <div class="d-flex gap-2 mt-auto pt-2">
                                    <a href="<?= baseUrl() ?>/dosen/detail_kuis.php?id=<?= $q['id'] ?>" class="btn-modern outline flex-grow-1 justify-content-center">
                                        <i class="bi bi-list-check"></i> Detail
                                    </a>
                                    <a href="<?= baseUrl() ?>/dosen/kelas.php?mapel_id=<?= $q['mapel_id'] ?>" class="btn-modern primary flex-grow-1 justify-content-center">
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