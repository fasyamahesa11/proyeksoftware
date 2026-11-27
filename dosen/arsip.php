<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil ID Dosen
$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'] ?? 0;

// Ambil daftar tahun ajaran nonaktif
$q_ta = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'nonaktif' ORDER BY id DESC");

$page_title = 'Arsip Tahun Ajaran'; $menu_active = 'arsip';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1>Riwayat Tahun Ajaran</h1>
                <p>Lihat data kelas dari tahun ajaran lalu (read-only).</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($q_ta) > 0): ?>
                    <?php while($ta = mysqli_fetch_assoc($q_ta)): 
                        // Hitung jumlah kelas dosen ini di tahun tersebut
                        $q_jml = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kelas WHERE tahun_ajaran_id = {$ta['id']} AND dosen_id = $dosen_id");
                        $jml = mysqli_fetch_assoc($q_jml)['total'];
                    ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-secondary">Arsip</span>
                                    <i class="bi bi-archive fs-4 text-muted opacity-50"></i>
                                </div>
                                <h4 class="fw-bold mb-1"><?= e($ta['tahun']) ?></h4>
                                <p class="text-muted small mb-3">Semester <?= e($ta['semester']) ?></p>
                                <div class="bg-light p-2 rounded mb-3 d-flex align-items-center gap-2">
                                    <i class="bi bi-door-open text-primary"></i>
                                    <span><strong><?= $jml ?></strong> Kelas Anda</span>
                                </div>
                                <?php if ($jml > 0): ?>
                                    <a href="arsip_detail.php?ta_id=<?= $ta['id'] ?>" class="btn-modern primary w-100 mt-auto justify-content-center">
                                        <i class="bi bi-eye"></i> Lihat Detail
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary w-100 mt-auto" disabled>Tidak Ada Kelas</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">Belum ada tahun ajaran yang diarsipkan.</div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>