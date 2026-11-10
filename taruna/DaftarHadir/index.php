<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT id, nit, jurusan, angkatan FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'] ?? 0;
mysqli_stmt_close($stmt);

// Ambil tahun ajaran aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = $ta['id'] ?? 0;
$jurusan_taruna = $taruna['jurusan'] ?? 'Semua';

// Filter mapel yang dipilih (opsional)
$filter_mapel = (int)($_GET['mapel_id'] ?? 0);

// Ambil daftar mapel taruna untuk dropdown
$q_mapel_list = mysqli_query($koneksi, 
    "SELECT mp.id, mp.nama_mapel, k.id AS kelas_id, k.kode_kelas 
     FROM mata_pelajaran mp 
     JOIN kelas k ON k.mapel_id = mp.id 
     WHERE k.tahun_ajaran_id = $ta_id 
       AND (mp.jurusan = 'Semua' OR mp.jurusan = '$jurusan_taruna') 
     ORDER BY mp.nama_mapel ASC"
);
$mapel_options = [];
while ($mo = mysqli_fetch_assoc($q_mapel_list)) {
    $mapel_options[] = $mo;
}

// Hitung Statistik Kehadiran Taruna
$q_stats = mysqli_query($koneksi, 
    "SELECT 
        SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
        SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS total_izin,
        SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
        SUM(CASE WHEN a.status = 'Alpha' THEN 1 ELSE 0 END) AS total_alpha,
        COUNT(a.id) AS total_absen
     FROM absensi a 
     WHERE a.taruna_id = $taruna_id"
);
$stats = mysqli_fetch_assoc($q_stats);
$total_hadir = (int)($stats['total_hadir'] ?? 0);
$total_izin  = (int)($stats['total_izin'] ?? 0);
$total_sakit = (int)($stats['total_sakit'] ?? 0);
$total_alpha = (int)($stats['total_alpha'] ?? 0);
$total_absen = (int)($stats['total_absen'] ?? 0);

// Hitung total seluruh pertemuan dari kelas taruna
$q_total_ptm = mysqli_query($koneksi, 
    "SELECT COUNT(p.id) AS c 
     FROM pertemuan p 
     JOIN mata_pelajaran mp ON mp.id = p.mapel_id 
     JOIN kelas k ON k.mapel_id = mp.id 
     WHERE k.tahun_ajaran_id = $ta_id 
       AND (mp.jurusan = 'Semua' OR mp.jurusan = '$jurusan_taruna')"
);
$total_pertemuan_terjadwal = (int)(mysqli_fetch_assoc($q_total_ptm)['c'] ?? 0);
$persen_hadir = ($total_absen > 0) ? round(($total_hadir / $total_absen) * 100) : 100;

// Ambil riwayat absensi detail
$sql = "SELECT a.*, p.nama_pertemuan, p.tanggal, mp.nama_mapel, k.id AS kelas_id, k.kode_kelas
        FROM absensi a
        JOIN pertemuan p ON p.id = a.pertemuan_id
        JOIN mata_pelajaran mp ON mp.id = p.mapel_id
        LEFT JOIN kelas k ON k.mapel_id = mp.id AND k.tahun_ajaran_id = $ta_id
        WHERE a.taruna_id = $taruna_id " . ($filter_mapel > 0 ? "AND mp.id = $filter_mapel " : "") . "
        ORDER BY a.waktu_absen DESC";
$result = mysqli_query($koneksi, $sql);

$page_title  = 'Daftar Hadir'; 
$menu_active = 'DaftarHadir';
$branding    = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="mb-1"><i class="bi bi-calendar-check text-primary me-2"></i>Daftar Hadir Taruna/i</h1>
                        <p class="text-muted mb-0">Pantau catatan kedisiplinan dan riwayat presensi perkuliahan Anda.</p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark border px-3 py-2">
                            <i class="bi bi-person-badge text-primary me-1"></i> NPM: <strong><?= e($taruna['nit']) ?></strong> (<?= e($taruna['jurusan']) ?>)
                        </span>
                    </div>
                </div>
            </div>

            <!-- KARTU STATISTIK KEHADIRAN -->
            <div class="row g-3 mb-4 animate-in animate-delay-1">
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(16,185,129,0.1); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-check2-circle"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Hadir</span>
                            <h3 class="fw-bold mb-0 text-success"><?= $total_hadir ?> Sesi</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(245,158,11,0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-info-circle"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Izin / Sakit</span>
                            <h3 class="fw-bold mb-0 text-warning"><?= ($total_izin + $total_sakit) ?> Sesi</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(239,68,68,0.1); color: #ef4444; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-x-circle"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Alpha (Tanpa Keterangan)</span>
                            <h3 class="fw-bold mb-0 text-danger"><?= $total_alpha ?> Sesi</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(37,99,235,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-award"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Persentase Kehadiran</span>
                            <h3 class="fw-bold mb-0 <?= $persen_hadir >= 80 ? 'text-primary' : 'text-danger' ?>"><?= $persen_hadir ?>%</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STATUS KELAYAKAN AKADEMIK -->
            <?php if ($persen_hadir >= 80): ?>
                <div class="alert alert-success d-flex align-items-center gap-3 animate-in mb-4 rounded-3 border-0 shadow-sm" style="background: #ecfdf5; border-left: 4px solid #10b981 !important;">
                    <i class="bi bi-patch-check-fill fs-3 text-success"></i>
                    <div>
                        <strong class="d-block text-dark">Status Kehadiran Memenuhi Syarat</strong>
                        <small class="text-muted">Tingkat kehadiran Anda adalah <?= $persen_hadir ?>% (di atas batas minimum 80%), memenuhi syarat kelayakan ujian semester dan praktik kedirgantaraan.</small>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning d-flex align-items-center gap-3 animate-in mb-4 rounded-3 border-0 shadow-sm" style="background: #fffbeb; border-left: 4px solid #f59e0b !important;">
                    <i class="bi bi-exclamation-triangle-fill fs-3 text-warning"></i>
                    <div>
                        <strong class="d-block text-dark">Perhatian: Kehadiran Kurang dari 80%</strong>
                        <small class="text-muted">Tingkat kehadiran Anda saat ini <?= $persen_hadir ?>%. Segera hubungi instruktur/dosen pengampu untuk konfirmasi izin atau tugas pengganti.</small>
                    </div>
                </div>
            <?php endif; ?>

            <!-- FILTER & RIWAYAT PRESENSI -->
            <div class="card-modern animate-in animate-delay-2 p-0 overflow-hidden shadow-sm">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                    <form method="GET" class="d-flex align-items-center gap-2">
                        <label class="small fw-bold text-muted text-nowrap"><i class="bi bi-funnel me-1"></i>Filter Mapel:</label>
                        <select name="mapel_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="0">Semua Mata Pelajaran</option>
                            <?php foreach ($mapel_options as $opt): ?>
                                <option value="<?= $opt['id'] ?>" <?= $filter_mapel == $opt['id'] ? 'selected' : '' ?>>
                                    <?= e($opt['nama_mapel']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <span class="small text-muted">Total Riwayat: <strong><?= mysqli_num_rows($result) ?></strong> Catatan</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Mata Pelajaran</th>
                                <th>Pertemuan & Tanggal</th>
                                <th>Waktu Presensi</th>
                                <th class="text-center">Status</th>
                                <th class="text-end pe-4">Ruang Kelas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($a = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark"><?= e($a['nama_mapel']) ?></div>
                                            <?php if (!empty($a['kode_kelas'])): ?>
                                                <small class="text-muted"><?= e($a['kode_kelas']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= e($a['nama_pertemuan']) ?></div>
                                            <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($a['tanggal'])) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <i class="bi bi-clock me-1 text-primary"></i><?= date('d M Y, H:i', strtotime($a['waktu_absen'])) ?> WIB
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($a['status'] === 'Hadir'): ?>
                                                <span class="badge bg-success px-3 py-2"><i class="bi bi-check-circle me-1"></i>Hadir</span>
                                            <?php elseif ($a['status'] === 'Izin'): ?>
                                                <span class="badge bg-warning text-dark px-3 py-2"><i class="bi bi-info-circle me-1"></i>Izin</span>
                                            <?php elseif ($a['status'] === 'Sakit'): ?>
                                                <span class="badge bg-info text-dark px-3 py-2"><i class="bi bi-hospital me-1"></i>Sakit</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger px-3 py-2"><i class="bi bi-x-circle me-1"></i>Alpha</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <?php if (!empty($a['kelas_id'])): ?>
                                                <a href="<?= baseUrl() ?>/taruna/kelas.php?kelas_id=<?= $a['kelas_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-arrow-right-circle me-1"></i> Buka Kelas
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-calendar-x fs-1 opacity-50 d-block mb-2"></i>
                                        Belum ada riwayat presensi yang tercatat.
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>
