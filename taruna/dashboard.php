<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, "SELECT t.id AS taruna_id, t.nit, t.angkatan, t.jurusan FROM taruna t WHERE t.user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data_taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$jurusan_taruna = $data_taruna['jurusan'] ?? 'Semua';

// Ambil Tahun Ajaran Aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = $ta['id'] ?? 0;

// Ambil mapel untuk tahun aktif
$sql = "SELECT mp.id AS mapel_id, mp.kode_mapel, mp.nama_mapel, mp.deskripsi, 
               k.id AS kelas_id, k.kode_kelas, u.nama_lengkap AS nama_dosen
        FROM mata_pelajaran mp
        JOIN kelas k ON k.mapel_id = mp.id
        LEFT JOIN dosen d ON d.id = k.dosen_id
        LEFT JOIN users u ON u.id = d.user_id
        WHERE k.tahun_ajaran_id = ? 
          AND (mp.jurusan = 'Semua' OR mp.jurusan = ?)
        ORDER BY mp.nama_mapel ASC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "is", $ta_id, $jurusan_taruna);
mysqli_stmt_execute($stmt);
$list_mapel = mysqli_stmt_get_result($stmt);

$page_title  = 'Dashboard Taruna';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>

<style>
    /* Desain Card Clean ala SIBEDA */
    .course-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.25s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .course-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -8px rgba(0,0,0,0.12);
    }
    .course-cover {
        height: 140px;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .course-cover i {
        font-size: 4rem;
        color: rgba(255, 255, 255, 0.9);
        z-index: 1;
    }
    .course-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }
    .course-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 4px;
        line-height: 1.4;
    }
    .course-meta {
        font-size: 0.8rem;
        color: #64748b;
        margin-bottom: 16px;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="mb-1" style="font-size: 1.8rem; font-weight: 800;">Halo, <?= e($_SESSION['nama_lengkap']) ?> 👋</h1>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <span class="badge bg-light text-dark border p-2"><i class="bi bi-person-badge me-1"></i> NPM: <strong><?= e($data_taruna['nit'] ?? '-') ?></strong></span>
                            <span class="badge bg-light text-dark border p-2"><i class="bi bi-mortarboard me-1"></i> Jurusan: <strong><?= e($jurusan_taruna) ?></strong></span>
                        </div>
                    </div>
                    <?php
                    $taruna_id_dash = (int)($data_taruna['taruna_id'] ?? 0);
                    $q_abs_dash = mysqli_query($koneksi, "SELECT SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir, COUNT(*) AS total FROM absensi WHERE taruna_id = $taruna_id_dash");
                    $abs_dash = mysqli_fetch_assoc($q_abs_dash);
                    $hadir_dash = (int)($abs_dash['hadir'] ?? 0);
                    $total_dash = (int)($abs_dash['total'] ?? 0);
                    $pct_dash   = ($total_dash > 0) ? round(($hadir_dash / $total_dash) * 100) : 100;
                    ?>
                    <a href="<?= baseUrl() ?>/taruna/DaftarHadir/index.php" class="card p-2 px-3 border rounded-3 bg-white shadow-sm text-decoration-none d-flex flex-row align-items-center gap-3">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(37,99,235,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Kehadiran Anda</small>
                            <span class="fw-bold <?= $pct_dash >= 80 ? 'text-success' : 'text-danger' ?>"><?= $pct_dash ?>% Hadir (<?= $hadir_dash ?> Sesi)</span>
                        </div>
                        <i class="bi bi-chevron-right text-muted small ms-2"></i>
                    </a>
                </div>
            </div>

            <h5 class="fw-bold mb-3 animate-in">Mata Pelajaran Anda</h5>

            <?php if ($list_mapel && mysqli_num_rows($list_mapel) > 0): ?>
                <div class="row g-4">
                    <?php $i = 0; while ($mp = mysqli_fetch_assoc($list_mapel)): $i++; 
                        // Warna Gradasi Dinamis
                        $hue = (ord(substr($mp['nama_mapel'], 0, 1)) * 30) % 360; 
                        $gradient = "linear-gradient(135deg, hsl($hue, 65%, 45%), hsl(" . (($hue + 30) % 360) . ", 75%, 55%))";
                    ?>
                        <div class="col-md-6 col-lg-4 animate-in animate-delay-<?= min($i, 4) ?>">
                            <div class="course-card">
                                <div class="course-cover" style="background: <?= $gradient ?>;">
                                    <i class="bi bi-journal-bookmark-fill"></i>
                                </div>
                                <div class="course-body">
                                    <h6 class="course-title"><?= e($mp['nama_mapel']) ?></h6>
                                    <div class="course-meta">
                                        <i class="bi bi-hash"></i> <?= e($mp['kode_mapel']) ?> 
                                        <span class="mx-1">•</span>
                                        <i class="bi bi-person"></i> <?= $mp['nama_dosen'] ? e($mp['nama_dosen']) : 'Belum ada dosen' ?>
                                    </div>
                                    
                                    <div class="mt-auto">
                                        <?php if ($mp['nama_dosen']): ?>
                                            <a href="kelas.php?kelas_id=<?= $mp['kelas_id'] ?>" class="btn btn-outline-primary w-100 fw-bold rounded-3">
                                                Masuk Kelas
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary w-100 fw-bold rounded-3" disabled>Menunggu Dosen</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning animate-in">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> Belum ada mata pelajaran untuk jurusan <strong><?= e($jurusan_taruna) ?></strong>.
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>