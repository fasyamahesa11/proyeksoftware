<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$kuis_id = (int)$_GET['kuis_id'];
$mapel_id = (int)$_GET['mapel_id'];

$q_kuis = mysqli_query($koneksi, "SELECT judul FROM kuis WHERE id = $kuis_id");
$kuis = mysqli_fetch_assoc($q_kuis);

// Ambil hasil
$q_hasil = mysqli_query($koneksi, 
    "SELECT kj.*, u.nama_lengkap, t.nit 
     FROM kuis_jawaban kj 
     JOIN taruna t ON t.id = kj.taruna_id 
     JOIN users u ON u.id = t.user_id 
     WHERE kj.kuis_id = $kuis_id ORDER BY kj.skor DESC");

$page_title = 'Nilai Kuis'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="page-header">
                <h1>Hasil Kuis: <?= e($kuis['judul']) ?></h1>
            </div>
            <div class="card-modern animate-in">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Nama Taruna</th><th>NPM</th><th>Waktu Selesai</th><th class="text-center">Skor</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_hasil) > 0): ?>
                            <?php while($r = mysqli_fetch_assoc($q_hasil)): ?>
                                <tr>
                                    <td class="fw-bold"><?= e($r['nama_lengkap']) ?></td>
                                    <td><?= e($r['nit']) ?></td>
                                    <td><?= date('d M Y, H:i', strtotime($r['waktu_selesai'])) ?></td>
                                    <td class="text-center"><span class="badge bg-primary fs-6"><?= $r['skor'] ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada yang mengerjakan.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>