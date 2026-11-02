<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

// Ambil semua tugas dan cek status pengumpulannya
$sql = "SELECT t.*, mp.nama_mapel, p.nama_pertemuan, pt.nilai, pt.waktu_kumpul, pt.file_jawaban
        FROM tugas t
        JOIN mata_pelajaran mp ON mp.id = t.mapel_id
        JOIN pertemuan p ON p.id = t.pertemuan_id
        LEFT JOIN pengumpulan_tugas pt ON pt.tugas_id = t.id AND pt.taruna_id = $taruna_id
        ORDER BY t.deadline ASC";
$result = mysqli_query($koneksi, $sql);

$page_title = 'Tugas Saya'; $menu_active = 'tugas';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Tugas Saya</h1>
                <p>Pantau tenggat waktu dan status pengumpulan tugas Anda.</p>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($t = mysqli_fetch_assoc($result)): 
                        $is_terlambat = (date('Y-m-d H:i:s') > $t['deadline']);
                        $sudah_kumpul = !empty($t['waktu_kumpul']);
                    ?>
                        <div class="col-md-6">
                            <div class="card-modern h-100 border-start border-4 <?= $sudah_kumpul ? 'border-success' : ($is_terlambat ? 'border-danger' : 'border-warning') ?>" style="border-left-width: 5px !important;">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="badge bg-secondary"><?= e($t['nama_mapel']) ?></span>
                                    <?php if ($sudah_kumpul): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-circle"></i> Selesai</span>
                                    <?php elseif ($is_terlambat): ?>
                                        <span class="badge bg-danger">Terlewat</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Belum Dikumpul</span>
                                    <?php endif; ?>
                                </div>
                                <h5 class="fw-bold mb-1"><?= e($t['judul']) ?></h5>
                                <small class="text-danger fw-bold mb-3 d-block"><i class="bi bi-clock"></i> Tenggat: <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></small>
                                <p class="small text-muted flex-grow-1"><?= e($t['instruksi']) ?></p>
                                
                                <?php if ($sudah_kumpul): ?>
                                    <div class="bg-light p-2 rounded mt-2">
                                        <small class="text-muted d-block">Dikumpulkan: <?= date('d M Y, H:i', strtotime($t['waktu_kumpul'])) ?></small>
                                        <?php if ($t['nilai'] !== null): ?>
                                            <strong class="text-primary">Nilai: <?= $t['nilai'] ?></strong>
                                        <?php else: ?>
                                            <small class="text-muted fst-italic">Menunggu penilaian</small>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <a href="<?= baseUrl() ?>/taruna/kelas.php?mapel_id=<?= $t['mapel_id'] ?>" class="btn-modern primary w-100 mt-3 justify-content-center">
                                        <i class="bi bi-upload"></i> Kumpulkan Tugas
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-info">Belum ada tugas dari dosen.</div></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>