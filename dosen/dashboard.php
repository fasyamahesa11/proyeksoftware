<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, "SELECT id, nip, bidang_keahlian FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosen_id = $dosen['id'] ?? 0;

// Statistik (Hanya Tahun Ajaran Aktif)
$q_kelas = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM kelas k JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id WHERE k.dosen_id = $dosen_id AND ta.status = 'aktif'");
$total_kelas = mysqli_fetch_assoc($q_kelas)['total'] ?? 0;

$q_materi = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM materi m JOIN kelas k ON k.id = m.kelas_id JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id WHERE k.dosen_id = $dosen_id AND ta.status = 'aktif'");
$total_materi = mysqli_fetch_assoc($q_materi)['total'] ?? 0;

$q_tugas = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tugas t JOIN kelas k ON k.id = t.kelas_id JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id WHERE k.dosen_id = $dosen_id AND ta.status = 'aktif'");
$total_tugas = mysqli_fetch_assoc($q_tugas)['total'] ?? 0;

// Ambil Kelas (Hanya Aktif)
$stmt = mysqli_prepare($koneksi, 
    "SELECT k.id AS kelas_id, k.kode_kelas, mp.nama_mapel, mp.deskripsi
     FROM kelas k
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id
     JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
     WHERE k.dosen_id = ? AND ta.status = 'aktif'
     ORDER BY mp.nama_mapel ASC"
);
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$mapels = mysqli_stmt_get_result($stmt);

$page_title  = 'Dashboard Dosen';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <div class="breadcrumb-modern mb-2">
                    <a href="#">Beranda</a> / <span>Dashboard</span>
                </div>
                <h1>Selamat Datang, <?= e($_SESSION['nama_lengkap']) ?> 🎓</h1>
                <p>NIP: <strong><?= e($dosen['nip'] ?? '-') ?></strong> • Bidang: <?= e($dosen['bidang_keahlian'] ?? '-') ?></p>
            </div>

            <div class="row g-3 mb-4 animate-in animate-delay-1">
                <div class="col-md-4">
                    <div class="card-modern d-flex align-items-center gap-3">
                        <div style="width:50px;height:50px;border-radius:12px;background:rgba(37,99,235,0.1);color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                            <i class="bi bi-door-open-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-bold">Kelas Diampu</div>
                            <div class="fs-3 fw-bold text-dark"><?= $total_kelas ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-modern d-flex align-items-center gap-3">
                        <div style="width:50px;height:50px;border-radius:12px;background:rgba(16,185,129,0.1);color:#10b981;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-bold">Materi Diupload</div>
                            <div class="fs-3 fw-bold text-dark"><?= $total_materi ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card-modern d-flex align-items-center gap-3">
                        <div style="width:50px;height:50px;border-radius:12px;background:rgba(245,158,11,0.1);color:#f59e0b;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">
                            <i class="bi bi-clipboard-check-fill"></i>
                        </div>
                        <div>
                            <div class="text-muted small fw-bold">Total Tugas</div>
                            <div class="fs-3 fw-bold text-dark"><?= $total_tugas ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold mb-3 animate-in animate-delay-2">Ruang Kelas Anda (Tahun Ajaran Aktif)</h5>

            <?php if ($mapels && mysqli_num_rows($mapels) > 0): ?>
                <div class="row g-4">
                    <?php $i = 0; while ($mp = mysqli_fetch_assoc($mapels)): $i++; ?>
                        <div class="col-md-6 col-lg-4 animate-in animate-delay-<?= min($i, 4) ?>">
                            <div class="card-modern h-100 d-flex flex-column" style="border-top: 4px solid <?= explode(' ', getMapelColor($mp['kelas_id']))[1] ?>;">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge" style="background: <?= explode(' ', getMapelColor($mp['kelas_id']))[1] ?>; padding: 6px 10px;">
                                        <?= e($mp['kode_kelas']) ?>
                                    </span>
                                    <i class="bi bi-journal-bookmark fs-4 text-muted opacity-50"></i>
                                </div>
                                <h5 class="fw-bold mb-2"><?= e($mp['nama_mapel']) ?></h5>
                                <p class="small text-muted mb-4 flex-grow-1">
                                    <?= e($mp['deskripsi'] ?: 'Belum ada deskripsi.') ?>
                                </p>
                                <a href="<?= baseUrl() ?>/dosen/kelas.php?kelas_id=<?= $mp['kelas_id'] ?>" class="btn-modern w-100 justify-content-center mt-auto text-white" style="background: <?= explode(' ', getMapelColor($mp['kelas_id']))[1] ?>; border: none;">
                                    <i class="bi bi-box-arrow-in-right"></i> Masuk Ruang Kelas
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert-modern warning animate-in animate-delay-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>
                        <strong>Anda belum di-assign ke kelas manapun di tahun ajaran aktif.</strong><br>
                        Hubungi Admin untuk dihubungkan dengan kelas. Atau cek <a href="<?= baseUrl() ?>/dosen/arsip.php" class="fw-bold text-decoration-underline">Arsip Tahun Ajaran</a> untuk melihat kelas di tahun lalu.
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>