<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

// 1. Ambil ID Taruna
$stmt = mysqli_prepare($koneksi, "SELECT id, nit FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'];
$npm = $taruna['nit'];

// 2. Ambil semua kelas yang diikuti (di tahun ajaran aktif)
// Untuk simplifikasi, kita ambil semua mapel yang memiliki tugas/kuis/absensi untuk taruna ini
$sql = "SELECT DISTINCT k.id AS kelas_id, k.kode_kelas, mp.nama_mapel, u.nama_lengkap AS nama_dosen
        FROM kelas k
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        LEFT JOIN dosen d ON d.id = k.dosen_id
        LEFT JOIN users u ON u.id = d.user_id
        JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
        WHERE ta.status = 'aktif'
        ORDER BY mp.nama_mapel ASC";
$result = mysqli_query($koneksi, $sql);

$page_title = 'Rapor Saya'; $menu_active = 'rapor';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>

<style>
    /* =========================================
       MEMAKSA PERUBAHAN WARNA & DESAIN (ANTI-CACHE)
       ========================================= */

    /* 1. HEADER KHS (Lebih Premium & Teks Putih Bersih) */
    .rapor-header {
        background: #1e3a8a !important; /* Biru gelap solid, tidak pakai gradient agar teks aman */
        background-image: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;
        border-radius: 24px !important;
        padding: 40px !important;
        position: relative;
        overflow: hidden;
        box-shadow: 0 20px 40px -10px rgba(37, 99, 235, 0.4) !important;
        margin-bottom: 32px !important;
    }
    
    /* Paksa Judul KHS jadi Putih Bersih */
    .rapor-header h2 {
        color: #ffffff !important; 
        -webkit-text-fill-color: #ffffff !important; /* Mengatasi jika ada efek gradient text */
        opacity: 1 !important; /* Pastikan tidak transparan */
        font-weight: 800 !important;
        letter-spacing: -0.5px;
        margin-bottom: 12px !important;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1); /* Sedikit bayangan agar makin tegas */
    }
    
    /* Paksa teks NPM dan Tahun Ajaran jadi Putih */
    .rapor-header p, .rapor-header span, .rapor-header strong {
        color: #ffffff !important; 
        -webkit-text-fill-color: #ffffff !important;
        opacity: 1 !important;
        font-size: 1.05rem;
    }

    /* 2. KOTAK STATISTIK (Bebas dari Hitam) */
    .stat-box {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 20px !important;
        padding: 30px 24px !important;
        text-align: center;
        transition: all 0.3s ease;
        height: 100%;
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.03) !important;
    }
    .stat-box:hover {
        transform: translateY(-8px);
        box-shadow: 0 25px 30px -10px rgba(0,0,0,0.08) !important;
        border-color: #bfdbfe !important;
    }
    
    /* Ikon Wrapper */
    .stat-icon-wrapper {
        width: 65px;
        height: 65px;
        border-radius: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
    }
    .bg-soft-primary { background: #eff6ff !important; color: #3b82f6 !important; }
    .bg-soft-success { background: #ecfdf5 !important; color: #10b981 !important; }
    .bg-soft-warning { background: #fffbeb !important; color: #f59e0b !important; }

    /* Teks Judul Kotak */
    .stat-title {
        color: #64748b !important; /* Abu-abu slate, bukan hitam */
        font-size: 0.85rem !important;
        font-weight: 700 !important;
        letter-spacing: 1px !important;
        text-transform: uppercase !important;
        margin-bottom: 12px !important;
    }
    
    /* ANGKA STATISTIK */
    .stat-value {
        font-size: 3.5rem !important;
        font-weight: 800 !important;
        line-height: 1 !important;
        margin-bottom: 0 !important;
        letter-spacing: -1.5px !important;
        color: inherit !important; 
    }
    .val-primary { color: #2563eb !important; } /* Biru */
    .val-success { color: #059669 !important; } /* Hijau */
    .val-warning { color: #d97706 !important; } /* Oranye */

    /* 3. TABEL & CARD (Bersih & Profesional) */
    .card-modern {
        border-radius: 24px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 10px 30px -10px rgba(0,0,0,0.05) !important;
        padding: 35px !important;
        background: #ffffff !important;
    }
    
    /* Judul Tabel */
    .card-modern h5 {
        color: #1e293b !important; /* Biru Dongker Gelap, bukan hitam pekat */
        font-weight: 800 !important;
    }

    .table-rapor {
        margin-bottom: 0;
    }
    .table-rapor th {
        font-weight: 700 !important;
        color: #475569 !important;
        text-transform: uppercase;
        font-size: 0.75rem !important;
        letter-spacing: 1px !important;
        background: #f8fafc !important;
        border-bottom: 2px solid #e2e8f0 !important;
        padding: 18px 16px !important;
    }
    .table-rapor td {
        vertical-align: middle;
        padding: 20px 16px !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    .table-hover tbody tr:hover {
        background-color: #f8fafc !important;
    }
    
    /* Teks di dalam Tabel */
    .mapel-name {
        color: #1e293b !important; /* Warna gelap elegan, bukan hitam pekat */
        font-weight: 700 !important;
        font-size: 1.05rem;
        margin-bottom: 4px;
    }
    .dosen-name {
        color: #64748b !important;
        font-weight: 500 !important;
    }
    .nilai-text {
        color: #334155 !important;
        font-weight: 800 !important;
        font-size: 1.1rem !important;
    }
    
    /* Badge Kode Kelas */
    .badge-kelas {
        background: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #e2e8f0 !important;
        font-weight: 600 !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
        font-size: 0.75rem !important;
    }

    /* 4. GRADE CIRCLE (Lingkaran Nilai) */
    .grade-circle {
        width: 52px; height: 52px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.3rem;
        color: #ffffff !important;
        box-shadow: 0 8px 15px -3px rgba(0,0,0,0.2) !important;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?> 
        <main class="app-content">
            
            <!-- HEADER RAPOR -->
            <div class="rapor-header animate-in">
                <div style="position: relative; z-index: 1;">
                    <h2 class="fw-bold mb-3">Kartu Hasil Studi (KHS)</h2>
                    <div class="d-flex align-items-center gap-3" style="opacity: 0.95; font-size: 1rem;">
                        <span><i class="bi bi-person-badge me-2"></i>NPM: <strong><?= e($npm) ?></strong></span>
                        <span class="text-white-50">|</span>
                        <span><i class="bi bi-calendar-check me-2"></i>Tahun Ajaran Aktif</span>
                    </div>
                </div>
            </div>

            <!-- KOTAK STATISTIK GLOBAL -->
            <?php
            // Hitung Rata-rata Tugas Global
            $q_tugas = mysqli_query($koneksi, "SELECT AVG(nilai) as rata FROM pengumpulan_tugas WHERE taruna_id = $taruna_id AND nilai IS NOT NULL");
            $rata_tugas = round(mysqli_fetch_assoc($q_tugas)['rata'] ?? 0);

            // Hitung Rata-rata Kuis Global
            $q_kuis = mysqli_query($koneksi, "SELECT AVG(skor) as rata FROM kuis_jawaban WHERE taruna_id = $taruna_id");
            $rata_kuis = round(mysqli_fetch_assoc($q_kuis)['rata'] ?? 0);

            // Hitung Kehadiran Global
            $q_hadir = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM absensi WHERE taruna_id = $taruna_id AND status = 'Hadir'");
            $total_hadir = mysqli_fetch_assoc($q_hadir)['total'];
            
            $q_total_absen = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM absensi WHERE taruna_id = $taruna_id");
            $total_absen = mysqli_fetch_assoc($q_total_absen)['total'];
            $persen_hadir = ($total_absen > 0) ? round(($total_hadir / $total_absen) * 100) : 0;
            ?>

            <div class="row g-4 mb-5 animate-in animate-delay-1">
                <!-- Box Tugas -->
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="stat-icon-wrapper bg-soft-primary">
                            <i class="bi bi-clipboard-check" style="font-size: 2rem;"></i>
                        </div>
                        <div class="stat-title">Rata-rata Tugas</div>
                        <h1 class="stat-value val-primary"><?= $rata_tugas ?></h1>
                    </div>
                </div>
                
                <!-- Box Kuis -->
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="stat-icon-wrapper bg-soft-success">
                            <i class="bi bi-patch-question" style="font-size: 2rem;"></i>
                        </div>
                        <div class="stat-title">Rata-rata Kuis</div>
                        <h1 class="stat-value val-success"><?= $rata_kuis ?></h1>
                    </div>
                </div>
                
                <!-- Box Kehadiran -->
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="stat-icon-wrapper bg-soft-warning">
                            <i class="bi bi-calendar-check" style="font-size: 2rem;"></i>
                        </div>
                        <div class="stat-title">Persentase Kehadiran</div>
                        <h1 class="stat-value val-warning"><?= $persen_hadir ?><span style="font-size: 1.5rem; font-weight: 600;">%</span></h1>
                        <small class="text-muted fw-semibold mt-2 d-block"><?= $total_hadir ?> dari <?= $total_absen ?> Sesi</small>
                    </div>
                </div>
            </div>

            <!-- TABEL DETAIL PER MATA KULIAH -->
            <div class="card-modern animate-in animate-delay-2">
                <div class="d-flex align-items-center mb-4 pb-3 border-bottom">
                    <div class="bg-soft-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                        <i class="bi bi-journal-bookmark-fill text-primary"></i>
                    </div>
                    <h5 class="fw-bold mb-0 text-dark">Detail Nilai Per Mata Pelajaran</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-rapor table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Dosen Pengampu</th>
                                <th class="text-center">Rata Tugas</th>
                                <th class="text-center">Rata Kuis</th>
                                <th class="text-center">Kehadiran</th>
                                <th class="text-center">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $ada_data = false;
                            mysqli_data_seek($result, 0);
                            while($k = mysqli_fetch_assoc($result)):
                                // Ambil nilai tugas per mapel (via kelas_id)
                                $q_nilai_t = mysqli_query($koneksi, "SELECT AVG(nilai) as rata FROM pengumpulan_tugas pt JOIN tugas t ON t.id = pt.tugas_id WHERE pt.taruna_id = $taruna_id AND t.kelas_id = {$k['kelas_id']} AND pt.nilai IS NOT NULL");
                                $nilai_t = round(mysqli_fetch_assoc($q_nilai_t)['rata'] ?? 0);
                                
                                // Ambil nilai kuis per mapel (via kelas_id)
                                $q_nilai_k = mysqli_query($koneksi, "SELECT AVG(skor) as rata FROM kuis_jawaban kj JOIN kuis k ON k.id = kj.kuis_id WHERE kj.taruna_id = $taruna_id AND k.kelas_id = {$k['kelas_id']}");
                                $nilai_k = round(mysqli_fetch_assoc($q_nilai_k)['rata'] ?? 0);

                                // Ambil kehadiran per mapel
                                $q_hadir_m = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM absensi a JOIN pertemuan p ON p.id = a.pertemuan_id WHERE a.taruna_id = $taruna_id AND p.mapel_id = {$k['kelas_id']} AND a.status = 'Hadir'");
                                $hadir_m = mysqli_fetch_assoc($q_hadir_m)['total'];

                                // Jika semua kosong, skip baris
                                if ($nilai_t == 0 && $nilai_k == 0 && $hadir_m == 0) continue;
                                $ada_data = true;

                                // Hitung Grade Akhir (Tugas 40% + Kuis 40% + Kehadiran 20%)
                                $nilai_akhir = ($nilai_t * 0.4) + ($nilai_k * 0.4) + (($hadir_m > 0 ? 100 : 0) * 0.2);
                                
                                // Warna Grade
                                if ($nilai_akhir >= 85) { $color = '#10b981'; $huruf = 'A'; } // Hijau
                                elseif ($nilai_akhir >= 70) { $color = '#3b82f6'; $huruf = 'B'; } // Biru
                                elseif ($nilai_akhir >= 60) { $color = '#f59e0b'; $huruf = 'C'; } // Kuning
                                else { $color = '#ef4444'; $huruf = 'D'; } // Merah
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark mb-1"><?= e($k['nama_mapel']) ?></div>
                                        <span class="badge bg-light text-secondary border px-2 py-1"><?= e($k['kode_kelas']) ?></span>
                                    </td>
                                    <td class="text-muted fw-medium"><?= e($k['nama_dosen'] ?: '-') ?></td>
                                    <td class="text-center fw-bold text-dark fs-6"><?= $nilai_t ?: '-' ?></td>
                                    <td class="text-center fw-bold text-dark fs-6"><?= $nilai_k ?: '-' ?></td>
                                    <td class="text-center fw-bold text-dark fs-6"><?= $hadir_m ?> <span class="fw-normal text-muted" style="font-size:0.85rem;">Sesi</span></td>
                                    <td class="text-center">
                                        <div class="grade-circle" style="background: <?= $color ?>;">
                                            <?= $huruf ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                            <?php if (!$ada_data): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                                            <i class="bi bi-inbox fs-1 opacity-50"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark">Belum ada data nilai</h6>
                                        <p class="small mb-0 text-muted">Anda belum memiliki nilai tugas, kuis, atau kehadiran di tahun ajaran ini.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>