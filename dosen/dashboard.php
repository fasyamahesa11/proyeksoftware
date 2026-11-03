<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// 1. Ambil data dosen (Perbaikan NIP)
$stmt = mysqli_prepare($koneksi, "SELECT id, nip, bidang_keahlian FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$dosen_id = $dosen['id'] ?? 0;

// 2. Ambil Kelas yang diampu dari tabel KELAS (Tahun Ajaran Aktif)
$mapels = null;
if ($dosen_id > 0) {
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
}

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
            
            <div class="page-header animate-in">
                <div class="breadcrumb-modern">
                    <a href="#">Beranda</a>
                    <span class="sep">/</span>
                    <span>Dashboard</span>
                </div>
                <h1>Selamat Datang, <?= e($_SESSION['nama_lengkap']) ?> 🎓</h1>
                <p>NIP: <strong><?= e($dosen['nip'] ?? '-') ?></strong> • Bidang: <?= e($dosen['bidang_keahlian'] ?? '-') ?></p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert-modern success animate-in">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?= $_SESSION['success'] ?></div>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <h5 class="fw-bold mb-3 animate-in animate-delay-1">Mata Pelajaran yang Anda Ampu</h5>

            <?php if ($mapels && mysqli_num_rows($mapels) > 0): ?>
                <div class="row g-4">
                    <?php $i = 0; while ($mp = mysqli_fetch_assoc($mapels)): $i++; 
                        // Membuat warna dinamis berdasarkan ID Kelas
                        $char_code = ord(substr($mp['nama_mapel'], 0, 1));
                        $hue = ($char_code * 30) % 360; 
                        $gradient = "linear-gradient(135deg, hsl($hue, 70%, 50%), hsl(" . (($hue + 40) % 360) . ", 80%, 60%))";
                    ?>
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
                                <!-- Tombol diarahkan ke kelas_id (BUKAN mapel_id) -->
                                <a href="<?= baseUrl() ?>/dosen/kelas.php?kelas_id=<?= $mp['kelas_id'] ?>" class="btn-modern w-100 justify-content-center mt-auto text-white" style="background: <?= explode(' ', getMapelColor($mp['kelas_id']))[1] ?>; border: none;">
                                    <i class="bi bi-box-arrow-in-right"></i> Masuk Ruang Kelas
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert-modern warning animate-in">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>
                        <strong>Anda belum di-assign ke kelas manapun di tahun ajaran ini.</strong><br>
                        Hubungi Admin untuk dihubungkan dengan kelas.
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>