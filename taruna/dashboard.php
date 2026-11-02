<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi,
    "SELECT t.nit, t.angkatan, t.jurusan 
     FROM taruna t WHERE t.user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$data_taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$dosen_id = isset($_GET['dosen_id']) ? (int)$_GET['dosen_id'] : 0;

$sql_dosen = "
    SELECT d.id AS dosen_id, u.nama_lengkap, u.foto_profil, d.nip, d.bidang_keahlian, d.jabatan,
           COUNT(p.mapel_id) AS total_mapel
    FROM dosen d
    JOIN users u ON u.id = d.user_id
    LEFT JOIN pengampu p ON p.dosen_id = d.id
    WHERE u.status = 'aktif'
    GROUP BY d.id
    ORDER BY u.nama_lengkap ASC
";
$list_dosen = mysqli_query($koneksi, $sql_dosen);

$detail_dosen = null;
$list_mapel   = null;
if ($dosen_id > 0) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT d.id, u.nama_lengkap, u.foto_profil, d.nip, d.bidang_keahlian, d.jabatan
         FROM dosen d JOIN users u ON u.id = d.user_id
         WHERE d.id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $dosen_id);
    mysqli_stmt_execute($stmt);
    $detail_dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($detail_dosen) {
        $stmt = mysqli_prepare($koneksi,
            "SELECT mp.id, mp.kode_mapel, mp.nama_mapel, mp.deskripsi
             FROM pengampu p
             JOIN mata_pelajaran mp ON mp.id = p.mapel_id
             WHERE p.dosen_id = ?
             ORDER BY mp.nama_mapel ASC");
        mysqli_stmt_bind_param($stmt, "i", $dosen_id);
        mysqli_stmt_execute($stmt);
        $list_mapel = mysqli_stmt_get_result($stmt);
    }
}

$page_title  = $detail_dosen ? 'Kelas ' . $detail_dosen['nama_lengkap'] : 'Dashboard';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* Modern Card Hover Effect */
    .card-modern-hover {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid var(--border-color, #e2e8f0);
    }
    .card-modern-hover:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -8px rgba(0,0,0,0.1);
        border-color: var(--primary, #2563eb);
    }
    
    /* Avatar Ring */
    .avatar-ring {
        position: relative;
    }
    .avatar-ring::after {
        content: '';
        position: absolute;
        inset: -4px;
        border-radius: inherit;
        border: 2px solid rgba(37, 99, 235, 0.2);
        pointer-events: none;
    }

    /* Line Clamp untuk Deskripsi */
    .text-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Info Pill Badge */
    .info-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        color: #475569;
        font-weight: 500;
    }
    .info-pill i { color: var(--primary, #2563eb); }

    /* =========================================
       CSS BARU: KARTU MAPEL DENGAN SAMPUL (COVER)
       ========================================= */
    .course-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .course-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px -10px rgba(0,0,0,0.1);
        border-color: #bfdbfe;
    }

    /* Bagian Sampul (Cover) */
    .course-cover {
        height: 120px;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }
    .course-cover::before {
        content: '';
        position: absolute;
        top: -50%; right: -20%;
        width: 150px; height: 150px;
        background: rgba(255,255,255,0.15);
        border-radius: 50%;
        z-index: 0;
    }
    .course-cover::after {
        content: '';
        position: absolute;
        bottom: -60%; left: -10%;
        width: 120px; height: 120px;
        background: rgba(255,255,255,0.1);
        border-radius: 50%;
        z-index: 0;
    }
    .course-cover i {
        font-size: 3.5rem;
        color: rgba(255, 255, 255, 0.85);
        z-index: 1;
        text-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    .course-code-badge {
        position: absolute;
        top: 12px; left: 12px;
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(4px);
        color: #1e3a8a;
        font-size: 0.7rem;
        font-weight: 800;
        padding: 4px 10px;
        border-radius: 6px;
        z-index: 2;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    /* Bagian Body Kartu */
    .course-body {
        padding: 20px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }
    .course-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 8px;
        line-height: 1.3;
    }
    .course-desc {
        font-size: 0.85rem;
        color: #64748b;
        line-height: 1.5;
        margin-bottom: 20px;
    }
    
    /* CSS Tambahan untuk Kartu Dosen di Dashboard */
    .dosen-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .dosen-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px -8px rgba(0,0,0,0.1);
        border-color: #bfdbfe;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <main class="app-content">

        <?php if ($detail_dosen): ?>
            <!-- ================= DETAIL DOSEN (Menampilkan Mapel) ================= -->
            <div class="page-header animate-in mb-4">
                <div class="breadcrumb-modern mb-2">
                    <a href="<?= baseUrl() ?>/taruna/dashboard.php">Beranda</a>
                    <span class="sep mx-1">/</span>
                    <a href="<?= baseUrl() ?>/taruna/dashboard.php">Daftar Dosen</a>
                    <span class="sep mx-1">/</span>
                    <span class="text-muted"><?= e($detail_dosen['nama_lengkap']) ?></span>
                </div>
            </div>

            <!-- Kartu Profil Dosen (Hero) -->
            <div class="card-modern mb-4 animate-in animate-delay-1" style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); padding: 32px;">
                <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
                    <div class="avatar-ring" style="width:96px; height:96px; border-radius:24px; background:linear-gradient(135deg,var(--primary),var(--primary-light)); color:#fff; display:flex; align-items:center; justify-content:center; font-size:2.4rem; font-weight:800; flex-shrink:0; box-shadow: 0 8px 16px -4px rgba(37,99,235,0.3);">
                        <?= strtoupper(substr($detail_dosen['nama_lengkap'], 0, 1)) ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h2 class="fw-bold mb-0" style="font-size: 1.5rem; letter-spacing: -0.5px;"><?= e($detail_dosen['nama_lengkap']) ?></h2>
                            <span class="badge" style="background: rgba(37,99,235,0.1); color: var(--primary); padding: 6px 12px; border-radius: 8px; font-weight: 600;">Dosen Pengampu</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="info-pill"><i class="bi bi-card-text"></i> NIP: <?= e($detail_dosen['nip'] ?: '-') ?></span>
                            <span class="info-pill"><i class="bi bi-briefcase"></i> <?= e($detail_dosen['jabatan'] ?: 'Dosen') ?></span>
                            <span class="info-pill"><i class="bi bi-award"></i> <?= e($detail_dosen['bidang_keahlian'] ?: '-') ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigasi Kembali & Judul Section -->
            <div class="d-flex justify-content-between align-items-center mb-4 animate-in animate-delay-2">
                <h5 class="fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-journal-bookmark-fill" style="color:var(--primary);"></i>
                    Mata Pelajaran
                </h5>
                <a href="<?= baseUrl() ?>/taruna/dashboard.php" class="btn btn-light btn-sm fw-bold border">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
            </div>

            <!-- Grid Mata Pelajaran dengan Sampul -->
            <?php if ($list_mapel && mysqli_num_rows($list_mapel) > 0): ?>
                <div class="row g-4">
                    <?php $i = 0; while ($mp = mysqli_fetch_assoc($list_mapel)): $i++; 
                        // Membuat warna gradient acak berdasarkan huruf pertama nama mapel
                        $char_code = ord(substr($mp['nama_mapel'], 0, 1));
                        $hue = ($char_code * 30) % 360; 
                        $gradient = "linear-gradient(135deg, hsl($hue, 70%, 50%), hsl(" . (($hue + 40) % 360) . ", 80%, 60%))";
                    ?>
                        <div class="col-md-6 col-lg-4 animate-in animate-delay-<?= min($i, 4) ?>">
                            <div class="course-card">
                                <div class="course-cover" style="background: <?= $gradient ?>;">
                                    <span class="course-code-badge"><?= e($mp['kode_mapel']) ?></span>
                                    <i class="bi bi-book-half"></i>
                                </div>
                                
                                <div class="course-body">
                                    <h6 class="course-title"><?= e($mp['nama_mapel']) ?></h6>
                                    <p class="course-desc text-clamp-2">
                                        <?= e($mp['deskripsi'] ?: 'Belum ada deskripsi untuk mata pelajaran ini.') ?>
                                    </p>
                                    
                                    <div class="mt-auto">
                                        <a href="kelas.php?mapel_id=<?= $mp['id'] ?>" class="btn btn-primary w-100 fw-bold rounded-3 py-2" style="font-size: 0.9rem;">
                                            Masuk Ruang Kelas <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning animate-in animate-delay-2 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>Dosen ini belum memiliki mata pelajaran yang diampu.</div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- ================= DASHBOARD UTAMA TARUNA (Menampilkan Dosen) ================= -->
            
            <!-- Hero Sapaan -->
            <div class="page-header animate-in mb-4">
                <div class="breadcrumb-modern mb-2">
                    <a href="#">Beranda</a>
                    <span class="sep mx-1">/</span>
                    <span class="text-muted">Dashboard</span>
                </div>
                <h1 class="mb-2" style="font-size: 1.8rem; font-weight: 800; letter-spacing: -0.5px;">Selamat Datang, <?= e($_SESSION['nama_lengkap']) ?> 👋</h1>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="info-pill"><i class="bi bi-person-badge"></i> NIT: <strong><?= e($data_taruna['nit'] ?? '-') ?></strong></span>
                    <span class="info-pill"><i class="bi bi-calendar-event"></i> Angkatan: <strong><?= e($data_taruna['angkatan'] ?? '-') ?></strong></span>
                    <span class="info-pill"><i class="bi bi-mortarboard"></i> Jurusan: <strong><?= e($data_taruna['jurusan'] ?? '-') ?></strong></span>
                </div>
            </div>

            <!-- Banner Info Dosen -->
            <div class="card-modern mb-4 animate-in animate-delay-1" style="background:linear-gradient(135deg,rgba(13,71,161,0.05),rgba(25,118,210,0.02));border-color:rgba(13,71,161,0.15);padding: 24px;">
                <div class="d-flex align-items-center gap-3">
                    <div style="width:52px;height:52px;border-radius:16px;background:rgba(13,71,161,0.1);color:var(--primary);display:flex;align-items:center;justify-content:center;font-size:1.5rem;flex-shrink:0;">
                        <i class="bi bi-person-video3"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1" style="font-size: 1.05rem;">Daftar Dosen Pengajar</h6>
                        <p class="small text-muted mb-0">
                            Pilih dosen di bawah ini untuk melihat mata pelajaran dan materi yang tersedia.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Grid Dosen -->
            <?php if ($list_dosen && mysqli_num_rows($list_dosen) > 0): ?>
                <div class="row g-4">
                    <?php $i = 0; while ($d = mysqli_fetch_assoc($list_dosen)): $i++; ?>
                        <div class="col-md-6 col-lg-4 animate-in animate-delay-<?= min($i, 4) ?>">
                            <div class="dosen-card">
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="avatar-ring" style="width:56px; height:56px; border-radius:16px; background:linear-gradient(135deg, #1e3a8a, #3b82f6); color:#fff; display:flex; align-items:center; justify-content:center; font-size:1.4rem; font-weight:800; flex-shrink:0;">
                                        <?= strtoupper(substr($d['nama_lengkap'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1 text-dark"><?= e($d['nama_lengkap']) ?></h5>
                                        <p class="small text-muted mb-0"><i class="bi bi-briefcase me-1"></i> <?= e($d['jabatan'] ?: 'Dosen') ?></p>
                                    </div>
                                </div>
                                
                                <div class="d-flex flex-wrap gap-2 mb-4">
                                    <span class="info-pill" style="font-size: 0.75rem; padding: 2px 8px;"><i class="bi bi-card-text"></i> NIP: <?= e($d['nip'] ?: '-') ?></span>
                                    <span class="info-pill" style="font-size: 0.75rem; padding: 2px 8px;"><i class="bi bi-award"></i> <?= e($d['bidang_keahlian'] ?: '-') ?></span>
                                </div>

                                <a href="dashboard.php?dosen_id=<?= $d['dosen_id'] ?>" class="btn btn-outline-primary w-100 fw-bold rounded-3 mt-auto py-2" style="font-size: 0.9rem;">
                                    <i class="bi bi-journal-bookmark me-1"></i> Lihat Mata Pelajaran (<?= $d['total_mapel'] ?>)
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning animate-in animate-delay-2 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>Belum ada dosen yang terdaftar di sistem.</div>
                </div>
            <?php endif; ?>

        <?php endif; ?>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>