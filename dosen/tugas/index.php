<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil tugas & hitung berapa taruna yang sudah kumpul
$sql = "SELECT t.*, mp.nama_mapel, p.nama_pertemuan, 
               (SELECT COUNT(*) FROM pengumpulan_tugas pt WHERE pt.tugas_id = t.id) AS total_kumpul
        FROM tugas t
        JOIN mata_pelajaran mp ON mp.id = t.mapel_id
        JOIN pertemuan p ON p.id = t.pertemuan_id
        JOIN pengampu pg ON pg.mapel_id = mp.id
        JOIN dosen d ON d.id = pg.dosen_id
        WHERE d.user_id = ?
        ORDER BY t.deadline ASC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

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
                <h1>Daftar Tugas</h1>
                <p>Pantau tugas yang Anda berikan dan status pengumpulannya.</p>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($t = mysqli_fetch_assoc($result)): 
                        $is_terlambat = (date('Y-m-d H:i:s') > $t['deadline']);
                    ?>
                        <div class="col-md-6">
                            <div class="card-modern h-100 border-start border-4 <?= $is_terlambat ? 'border-secondary' : 'border-danger' ?>" style="border-left-width: 5px !important;">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="badge bg-secondary"><?= e($t['nama_mapel']) ?></span>
                                    <span class="badge <?= $is_terlambat ? 'bg-secondary' : 'bg-danger' ?>"><i class="bi bi-clock"></i> <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></span>
                                </div>
                                <h5 class="fw-bold mb-1"><?= e($t['judul']) ?></h5>
                                <small class="text-muted mb-3 d-block"><i class="bi bi-calendar-event"></i> <?= e($t['nama_pertemuan']) ?></small>
                                
                                <div class="d-flex align-items-center gap-2 mt-2 bg-light p-2 rounded">
                                    <i class="bi bi-people-fill text-primary fs-4"></i>
                                    <div>
                                        <strong class="d-block" style="font-size:1.1rem; line-height:1;"><?= $t['total_kumpul'] ?></strong>
                                        <small class="text-muted" style="font-size:0.75rem;">Taruna Mengumpulkan</small>
                                    </div>
                                </div>
                                
                                <a href="<?= baseUrl() ?>/dosen/nilai_tugas.php?tugas_id=<?= $t['id'] ?>" class="btn-modern primary w-100 mt-3 justify-content-center">
                                    <i class="bi bi-pencil-square"></i> Beri Nilai & Lihat Jawaban
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-info">Anda belum membuat tugas apapun.</div></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>