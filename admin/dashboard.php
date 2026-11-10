<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('admin');

// Statistik ringkas
$total_user   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM users"))['c'];
$total_dosen  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM dosen"))['c'];
$total_taruna = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM taruna"))['c'];
$total_mapel  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM mata_pelajaran"))['c'];

// Setup halaman
$page_title  = 'Dashboard';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* --- DASHBOARD MODERN STYLING --- */
    :root {
        --primary-color: #3b82f6;
        --surface-color: #ffffff;
        --text-main: #1e293b;
        --text-muted: #64748b;
        --border-color: #e2e8f0;
    }

    /* Page Header */
    .welcome-text {
        font-size: 1.75rem;
        font-weight: 800;
        color: var(--text-main);
        letter-spacing: -0.5px;
    }
    .welcome-sub {
        color: var(--text-muted);
        font-size: 0.95rem;
    }

    /* Stat Cards Modern */
    .stat-card-modern {
        background: var(--surface-color);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        padding: 24px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 4px 15px -5px rgba(0,0,0,0.02);
        transition: all 0.25s ease;
        height: 100%;
        position: relative;
        overflow: hidden;
    }
    .stat-card-modern:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
        border-color: #cbd5e1;
    }
    
    /* Icon Wrapper di Stat Cards */
    .stat-icon-wrapper {
        width: 54px;
        height: 54px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    /* Warna varian ikon */
    .stat-icon-wrapper.blue   { background: #eff6ff; color: #2563eb; }
    .stat-icon-wrapper.green  { background: #f0fdf4; color: #16a34a; }
    .stat-icon-wrapper.orange { background: #fff7ed; color: #ea580c; }
    .stat-icon-wrapper.purple { background: #faf5ff; color: #9333ea; }

    .stat-content { flex-grow: 1; }
    .stat-label { 
        font-size: 0.8rem; 
        font-weight: 600; 
        color: var(--text-muted); 
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }
    .stat-value { 
        font-size: 1.8rem; 
        font-weight: 800; 
        color: var(--text-main); 
        line-height: 1.2;
    }

    /* Quick Action Tiles */
    .action-tile {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px;
        background: #f8fafc;
        border: 1px solid var(--border-color);
        border-radius: 16px;
        text-decoration: none;
        color: var(--text-main);
        transition: all 0.2s ease;
        height: 100%;
    }
    .action-tile:hover {
        background: #ffffff;
        border-color: var(--primary-color);
        box-shadow: 0 4px 12px rgba(59,130,246,0.1);
        color: var(--primary-color);
        transform: translateY(-2px);
    }
    .action-tile-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #ffffff;
        border: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: var(--primary-color);
        transition: all 0.2s ease;
    }
    .action-tile:hover .action-tile-icon {
        background: var(--primary-color);
        color: #ffffff;
        border-color: var(--primary-color);
    }
    .action-tile-text { font-weight: 700; font-size: 0.9rem; }

    /* Modern Info Callout */
    .info-callout {
        background: linear-gradient(135deg, #eff6ff 0%, #e0f2fe 100%);
        border: 1px solid #bae6fd;
        border-radius: 20px;
        padding: 24px;
        height: 100%;
        position: relative;
        overflow: hidden;
    }
    .info-callout::before {
        content: '\F431'; /* Bootstrap info-circle-fill */
        font-family: 'bootstrap-icons';
        position: absolute;
        right: -10px;
        bottom: -20px;
        font-size: 6rem;
        color: rgba(59, 130, 246, 0.08);
        transform: rotate(-15deg);
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>

        <main class="app-content">

            <!-- Page Header -->
            <div class="mb-4 animate-in">
                <div class="breadcrumb-modern mb-2">
                    <a href="#">Beranda</a>
                    <span class="sep">/</span>
                    <span>Dashboard</span>
                </div>
                <h1 class="welcome-text mb-1">Halo, <?= e($_SESSION['nama_lengkap']) ?> 👋</h1>
                <p class="welcome-sub mb-0">Selamat datang di panel Admin <?= e($branding['nama_sekolah']) ?>. Berikut ringkasan data hari ini.</p>
            </div>

            <!-- Stat Cards Modern -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-lg-3 animate-in animate-delay-1">
                    <div class="stat-card-modern">
                        <div class="stat-icon-wrapper blue">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Total User</div>
                            <div class="stat-value"><?= $total_user ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 animate-in animate-delay-2">
                    <div class="stat-card-modern">
                        <div class="stat-icon-wrapper green">
                            <i class="bi bi-person-video3"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Dosen</div>
                            <div class="stat-value"><?= $total_dosen ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 animate-in animate-delay-3">
                    <div class="stat-card-modern">
                        <div class="stat-icon-wrapper orange">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Taruna</div>
                            <div class="stat-value"><?= $total_taruna ?></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3 animate-in animate-delay-4">
                    <div class="stat-card-modern">
                        <div class="stat-icon-wrapper purple">
                            <i class="bi bi-journal-bookmark-fill"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-label">Mata Pelajaran</div>
                            <div class="stat-value"><?= $total_mapel ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions & Info -->
            <div class="row g-3">
                <!-- Aksi Cepat -->
                <div class="col-md-8 animate-in animate-delay-3">
                    <div class="card-modern p-4 h-100">
                        <h5 class="fw-bold mb-3 text-dark" style="font-size:1.05rem;">
                            <i class="bi bi-lightning-charge-fill text-warning me-1"></i> Aksi Cepat
                        </h5>
                        
                        <div class="row g-3">
                            <div class="col-sm-6 col-lg-4">
                                <a href="<?= baseUrl() ?>/admin/dosen/tambah.php" class="action-tile">
                                    <div class="action-tile-icon"><i class="bi bi-person-plus-fill"></i></div>
                                    <div class="action-tile-text">Tambah Dosen</div>
                                </a>
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <a href="<?= baseUrl() ?>/admin/taruna/index.php" class="action-tile">
                                    <div class="action-tile-icon"><i class="bi bi-people-fill"></i></div>
                                    <div class="action-tile-text">Kelola Taruna</div>
                                </a>
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <a href="<?= baseUrl() ?>/admin/mapel/index.php" class="action-tile">
                                    <div class="action-tile-icon"><i class="bi bi-journal-plus"></i></div>
                                    <div class="action-tile-text">Kelola Mapel</div>
                                </a>
                            </div>
                            <div class="col-sm-6 col-lg-4">
                                <a href="<?= baseUrl() ?>/admin/absensi/index.php" class="action-tile">
                                    <div class="action-tile-icon text-success"><i class="bi bi-calendar-check-fill"></i></div>
                                    <div class="action-tile-text">Monitoring Presensi</div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Info Callout -->
                <div class="col-md-4 animate-in animate-delay-4">
                    <div class="info-callout d-flex flex-column justify-content-center">
                        <h5 class="fw-bold text-primary mb-2" style="font-size:1rem; position:relative; z-index:1;">
                            <i class="bi bi-stars me-1"></i> Informasi Sistem
                        </h5>
                        <p class="small text-muted mb-0 fw-medium" style="position:relative; z-index:1; line-height: 1.6;">
                            Modul CRUD untuk Dosen, Taruna, Mapel, dan Pengampu akan segera tersedia pada pembaruan tahap berikutnya.
                        </p>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>