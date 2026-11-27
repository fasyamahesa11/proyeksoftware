<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$kuis_id  = (int)($_GET['kuis_id'] ?? 0);
$kelas_id = (int)($_GET['kelas_id'] ?? 0);

if ($kuis_id <= 0) {
    $_SESSION['error'] = "ID Kuis tidak valid.";
    header("Location: dashboard.php");
    exit;
}

// Ambil info kuis sekaligus ambil kelas_id dari DB jika tidak ada di URL
$q_kuis = mysqli_query($koneksi, "SELECT k.id, k.judul, k.kelas_id, k.mapel_id, mp.nama_mapel FROM kuis k JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.id = $kuis_id LIMIT 1");
$kuis = mysqli_fetch_assoc($q_kuis);

if (!$kuis) {
    $_SESSION['error'] = "Kuis tidak ditemukan.";
    header("Location: dashboard.php");
    exit;
}

if ($kelas_id <= 0) {
    $kelas_id = (int)$kuis['kelas_id'];
}

// Ambil hasil pengerjaan taruna
// Kolom waktu_selesai di kuis_jawaban: ditambah via ALTER TABLE jika belum ada
$q_hasil = mysqli_query($koneksi, 
    "SELECT kj.skor, kj.waktu_selesai, u.nama_lengkap, t.nit 
     FROM kuis_jawaban kj 
     JOIN taruna t ON t.id = kj.taruna_id 
     JOIN users u ON u.id = t.user_id 
     WHERE kj.kuis_id = $kuis_id ORDER BY kj.skor DESC");
// Fallback: jika kolom waktu_selesai belum ada di tabel
if (!$q_hasil) {
    $q_hasil = mysqli_query($koneksi, 
        "SELECT kj.skor, NULL AS waktu_selesai, u.nama_lengkap, t.nit 
         FROM kuis_jawaban kj 
         JOIN taruna t ON t.id = kj.taruna_id 
         JOIN users u ON u.id = t.user_id 
         WHERE kj.kuis_id = $kuis_id ORDER BY kj.skor DESC");
}

// Hitung statistik
$total_taruna = mysqli_num_rows($q_hasil);
$total_skor = 0;
$hasil_rows = [];
while ($r = mysqli_fetch_assoc($q_hasil)) {
    $total_skor += $r['skor'];
    $hasil_rows[] = $r;
}
$rata_skor = $total_taruna > 0 ? round($total_skor / $total_taruna) : 0;

$page_title = 'Nilai Kuis'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">

            <div class="breadcrumb-modern mb-3 animate-in">
                <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="text-decoration-none text-muted">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Ruang Kelas
                </a>
            </div>

            <div class="page-header animate-in mb-4">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                    <div>
                        <h1 class="h3 fw-bold mb-1">Hasil Kuis: <?= e($kuis['judul']) ?></h1>
                        <p class="text-muted mb-0"><i class="bi bi-book me-1"></i><?= e($kuis['nama_mapel']) ?></p>
                    </div>
                    <?php if ($total_taruna > 0): ?>
                    <div class="d-flex gap-3">
                        <div class="text-center border rounded-3 px-4 py-2 bg-white shadow-sm">
                            <div class="fw-bold fs-4 text-primary"><?= $total_taruna ?></div>
                            <small class="text-muted">Pengerjaan</small>
                        </div>
                        <div class="text-center border rounded-3 px-4 py-2 bg-white shadow-sm">
                            <div class="fw-bold fs-4 text-success"><?= $rata_skor ?></div>
                            <small class="text-muted">Rata-rata Skor</small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-modern animate-in">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Nama Taruna</th>
                            <th>NIT / NPM</th>
                            <th>Waktu Selesai</th>
                            <th class="text-center">Skor</th>
                            <th class="text-center">Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($hasil_rows)): ?>
                            <?php $no = 1; foreach($hasil_rows as $r): 
                                $grade = $r['skor'] >= 85 ? 'A' : ($r['skor'] >= 75 ? 'B' : ($r['skor'] >= 65 ? 'C' : ($r['skor'] >= 55 ? 'D' : 'E')));
                                $badge = $r['skor'] >= 75 ? 'bg-success' : ($r['skor'] >= 55 ? 'bg-warning text-dark' : 'bg-danger');
                            ?>
                                <tr>
                                    <td class="text-muted small"><?= $no++ ?></td>
                                    <td class="fw-bold"><?= e($r['nama_lengkap']) ?></td>
                                    <td><code><?= e($r['nit']) ?></code></td>
                                    <td><small class="text-muted"><?= !empty($r['waktu_selesai']) ? date('d M Y, H:i', strtotime($r['waktu_selesai'])) : '<em>-</em>' ?></small></td>
                                    <td class="text-center">
                                        <span class="badge <?= $badge ?> fs-6 px-3"><?= $r['skor'] ?></span>
                                    </td>
                                    <td class="text-center fw-bold"><?= $grade ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block opacity-50 mb-2"></i>
                                Belum ada taruna yang mengerjakan kuis ini.
                            </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>