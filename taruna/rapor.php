<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$q_t = mysqli_query($koneksi, "SELECT id, nit FROM taruna WHERE user_id = $user_id");
$taruna = mysqli_fetch_assoc($q_t);
$taruna_id = $taruna['id'];

// Hitung rata-rata nilai tugas
$q_tugas = mysqli_query($koneksi, "SELECT AVG(nilai) as rata_tugas FROM pengumpulan_tugas WHERE taruna_id = $taruna_id AND nilai IS NOT NULL");
$rata_tugas = mysqli_fetch_assoc($q_tugas)['rata_tugas'] ?: 0;

// Hitung rata-rata nilai kuis
$q_kuis = mysqli_query($koneksi, "SELECT AVG(skor) as rata_kuis FROM kuis_jawaban WHERE taruna_id = $taruna_id");
$rata_kuis = mysqli_fetch_assoc($q_kuis)['rata_kuis'] ?: 0;

// Hitung persentase kehadiran
$q_hadir = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM absensi WHERE taruna_id = $taruna_id AND status = 'Hadir'");
$total_hadir = mysqli_fetch_assoc($q_hadir)['total'];

$q_absen_all = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM absensi WHERE taruna_id = $taruna_id");
$total_absen = mysqli_fetch_assoc($q_absen_all)['total'];
$persen_hadir = ($total_absen > 0) ? round(($total_hadir / $total_absen) * 100) : 0;

$page_title = 'Rapor Saya'; $menu_active = 'rapor';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Rapor Akademik</h1>
                <p>NPM: <strong><?= e($taruna['nit']) ?></strong> • Ringkasan performa belajar Anda.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <div class="col-md-4">
                    <div class="card-modern text-center py-4">
                        <div class="mb-3"><i class="bi bi-clipboard-check text-primary" style="font-size:3rem;"></i></div>
                        <h6 class="text-muted fw-bold">Rata-rata Tugas</h6>
                        <h1 class="display-5 fw-bold text-dark"><?= round($rata_tugas) ?></h1>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-modern text-center py-4">
                        <div class="mb-3"><i class="bi bi-patch-question text-success" style="font-size:3rem;"></i></div>
                        <h6 class="text-muted fw-bold">Rata-rata Kuis</h6>
                        <h1 class="display-5 fw-bold text-dark"><?= round($rata_kuis) ?></h1>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-modern text-center py-4">
                        <div class="mb-3"><i class="bi bi-calendar-check text-warning" style="font-size:3rem;"></i></div>
                        <h6 class="text-muted fw-bold">Kehadiran</h6>
                        <h1 class="display-5 fw-bold text-dark"><?= $persen_hadir ?>%</h1>
                        <small class="text-muted"><?= $total_hadir ?> dari <?= $total_absen ?> pertemuan</small>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>