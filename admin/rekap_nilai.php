<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('admin');

// Ambil semua nilai tugas
$sql_tugas = "SELECT u.nama_lengkap, t.nit, mp.nama_mapel, tgs.judul as judul_tugas, pt.nilai 
              FROM pengumpulan_tugas pt
              JOIN taruna t ON t.id = pt.taruna_id
              JOIN users u ON u.id = t.user_id
              JOIN tugas tgs ON tgs.id = pt.tugas_id
              JOIN mata_pelajaran mp ON mp.id = tgs.mapel_id
              ORDER BY u.nama_lengkap ASC, mp.nama_mapel ASC";
$res_tugas = mysqli_query($koneksi, $sql_tugas);

// Ambil semua nilai kuis
$sql_kuis = "SELECT u.nama_lengkap, t.nit, mp.nama_mapel, k.judul as judul_kuis, kj.skor 
             FROM kuis_jawaban kj
             JOIN taruna t ON t.id = kj.taruna_id
             JOIN users u ON u.id = t.user_id
             JOIN kuis k ON k.id = kj.kuis_id
             JOIN mata_pelajaran mp ON mp.id = k.mapel_id
             ORDER BY u.nama_lengkap ASC, mp.nama_mapel ASC";
$res_kuis = mysqli_query($koneksi, $sql_kuis);

$page_title = 'Rekap Nilai'; $menu_active = 'rekap';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="page-header animate-in">
                <h1>Rekap Nilai Global</h1>
                <p>Pantau seluruh nilai tugas dan kuis taruna.</p>
            </div>

            <div class="row g-4 animate-in">
                <div class="col-lg-6">
                    <div class="card-modern h-100">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">Nilai Tugas</h5>
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-sm table-hover">
                                <thead class="table-light"><tr><th>Nama</th><th>Mapel/Tugas</th><th class="text-center">Nilai</th></tr></thead>
                                <tbody>
                                    <?php while($r = mysqli_fetch_assoc($res_tugas)): ?>
                                        <tr>
                                            <td><strong><?= e($r['nama_lengkap']) ?></strong><br><small class="text-muted"><?= e($r['nit']) ?></small></td>
                                            <td><?= e($r['nama_mapel']) ?><br><small class="text-muted"><?= e($r['judul_tugas']) ?></small></td>
                                            <td class="text-center"><span class="badge bg-primary fs-6"><?= $r['nilai'] ?: '-' ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card-modern h-100">
                        <h5 class="fw-bold mb-3 border-bottom pb-2">Nilai Kuis</h5>
                        <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                            <table class="table table-sm table-hover">
                                <thead class="table-light"><tr><th>Nama</th><th>Mapel/Kuis</th><th class="text-center">Skor</th></tr></thead>
                                <tbody>
                                    <?php while($r = mysqli_fetch_assoc($res_kuis)): ?>
                                        <tr>
                                            <td><strong><?= e($r['nama_lengkap']) ?></strong><br><small class="text-muted"><?= e($r['nit']) ?></small></td>
                                            <td><?= e($r['nama_mapel']) ?><br><small class="text-muted"><?= e($r['judul_kuis']) ?></small></td>
                                            <td class="text-center"><span class="badge bg-success fs-6"><?= $r['skor'] ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>