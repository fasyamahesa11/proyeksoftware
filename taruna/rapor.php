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
    .rapor-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        color: #fff;
        border-radius: 20px;
        padding: 32px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px -10px rgba(37, 99, 235, 0.4);
        margin-bottom: 24px;
    }
    .rapor-header::before {
        content: '';
        position: absolute;
        top: -50%; right: -10%;
        width: 300px; height: 300px;
        background: rgba(255,255,255,.1);
        border-radius: 50%;
    }
    .stat-box {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 16px;
        padding: 24px;
        text-align: center;
        transition: all 0.3s;
        height: 100%;
    }
    .stat-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05);
        border-color: var(--primary);
    }
    .table-rapor th {
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        background: #f8fafc;
        border-bottom: 2px solid var(--border);
    }
    .table-rapor td {
        vertical-align: middle;
        padding: 16px 12px;
    }
    .grade-circle {
        width: 48px; height: 48px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1.1rem;
        color: #fff;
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
                    <h2 class="fw-bold mb-2">Kartu Hasil Studi (KHS)</h2>
                    <p class="mb-0" style="opacity: 0.9;">
                        <i class="bi bi-person-badge me-1"></i> NPM: <strong><?= e($npm) ?></strong> 
                        <span class="mx-2">|</span> 
                        <i class="bi bi-calendar-check me-1"></i> Tahun Ajaran Aktif
                    </p>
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

            <div class="row g-4 mb-4 animate-in animate-delay-1">
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="mb-3"><i class="bi bi-clipboard-check text-primary" style="font-size:2.5rem;"></i></div>
                        <h6 class="text-muted fw-bold mb-1">Rata-rata Tugas</h6>
                        <h1 class="display-5 fw-bold text-dark mb-0"><?= $rata_tugas ?></h1>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="mb-3"><i class="bi bi-patch-question text-success" style="font-size:2.5rem;"></i></div>
                        <h6 class="text-muted fw-bold mb-1">Rata-rata Kuis</h6>
                        <h1 class="display-5 fw-bold text-dark mb-0"><?= $rata_kuis ?></h1>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-box">
                        <div class="mb-3"><i class="bi bi-calendar-check text-warning" style="font-size:2.5rem;"></i></div>
                        <h6 class="text-muted fw-bold mb-1">Persentase Kehadiran</h6>
                        <h1 class="display-5 fw-bold text-dark mb-0"><?= $persen_hadir ?>%</h1>
                        <small class="text-muted"><?= $total_hadir ?> dari <?= $total_absen ?> Sesi</small>
                    </div>
                </div>
            </div>

            <!-- TABEL DETAIL PER MATA KULIAH -->
            <div class="card-modern animate-in animate-delay-2">
                <h5 class="fw-bold mb-4 border-bottom pb-3"><i class="bi bi-journal-bookmark-fill text-primary me-2"></i> Detail Nilai Per Mata Pelajaran</h5>
                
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
                                        <div class="fw-bold text-dark"><?= e($k['nama_mapel']) ?></div>
                                        <small class="text-muted"><?= e($k['kode_kelas']) ?></small>
                                    </td>
                                    <td><?= e($k['nama_dosen'] ?: '-') ?></td>
                                    <td class="text-center fw-bold"><?= $nilai_t ?: '-' ?></td>
                                    <td class="text-center fw-bold"><?= $nilai_k ?: '-' ?></td>
                                    <td class="text-center fw-bold"><?= $hadir_m ?> Sesi</td>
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
                                        <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                        <h6 class="fw-bold">Belum ada data nilai</h6>
                                        <p class="small mb-0">Anda belum memiliki nilai tugas, kuis, atau kehadiran di tahun ajaran ini.</p>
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