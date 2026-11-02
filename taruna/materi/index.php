<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

// Ambil semua materi dari mapel yang diampu dosen (global untuk taruna)
$sql = "SELECT m.*, mp.nama_mapel, p.nama_pertemuan, u.nama_lengkap AS nama_dosen
        FROM materi m
        JOIN mata_pelajaran mp ON mp.id = m.mapel_id
        JOIN pertemuan p ON p.id = m.pertemuan_id
        JOIN pengampu pg ON pg.mapel_id = mp.id
        JOIN dosen d ON d.id = pg.dosen_id
        JOIN users u ON u.id = d.user_id
        ORDER BY m.created_at DESC";
$result = mysqli_query($koneksi, $sql);

$page_title = 'Materi Saya'; $menu_active = 'materi';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Materi Pembelajaran</h1>
                <p>Kumpulan materi dari semua mata pelajaran Anda.</p>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($m = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-primary"><?= e($m['nama_mapel']) ?></span>
                                    <small class="text-muted" style="font-size:0.75rem;"><?= date('d M Y', strtotime($m['created_at'])) ?></small>
                                </div>
                                <h5 class="fw-bold mb-1" style="font-size:1.1rem;"><?= e($m['judul']) ?></h5>
                                <small class="text-muted mb-3 d-block"><i class="bi bi-person"></i> <?= e($m['nama_dosen']) ?> • <?= e($m['nama_pertemuan']) ?></small>
                                <p class="small text-muted flex-grow-1"><?= e($m['deskripsi'] ?: 'Tidak ada deskripsi.') ?></p>
                                <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn-modern primary w-100 mt-2 justify-content-center">
                                    <i class="bi bi-download"></i> Unduh Materi
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-info">Belum ada materi diunggah oleh dosen.</div></div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>