<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Ambil tahun ajaran aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = $ta['id'] ?? 0;

// Filter Dosen
$filter_dosen_id = (int)($_GET['dosen_id'] ?? 0);
$filter_jurusan  = $_GET['jurusan'] ?? '';
$filter_bulan    = $_GET['bulan'] ?? '';

// KPI 1: Total presensi dosen
$q_kpi1 = mysqli_query($koneksi, "SELECT COUNT(*) AS total_ajar, SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir FROM absensi_dosen");
$kpi1 = mysqli_fetch_assoc($q_kpi1);
$total_ajar_dosen = (int)($kpi1['total_ajar'] ?? 0);
$total_hadir_dosen = (int)($kpi1['hadir'] ?? 0);

// KPI 2: Total presensi taruna
$q_kpi2 = mysqli_query($koneksi, "SELECT COUNT(*) AS total, SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir FROM absensi");
$kpi2 = mysqli_fetch_assoc($q_kpi2);
$total_absen_taruna = (int)($kpi2['total'] ?? 0);
$total_hadir_taruna = (int)($kpi2['hadir'] ?? 0);
$pct_taruna = ($total_absen_taruna > 0) ? round(($total_hadir_taruna / $total_absen_taruna) * 100) : 100;

// KPI 3: Total kelas aktif
$q_kpi3 = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kelas WHERE tahun_ajaran_id = $ta_id");
$total_kelas_aktif = (int)(mysqli_fetch_assoc($q_kpi3)['total'] ?? 0);

// Ambil list dosen untuk filter
$q_list_dosen = mysqli_query($koneksi, "SELECT d.id, u.nama_lengkap, d.nip FROM dosen d JOIN users u ON u.id = d.user_id ORDER BY u.nama_lengkap ASC");
$list_dosen = [];
while ($ld = mysqli_fetch_assoc($q_list_dosen)) {
    $list_dosen[] = $ld;
}

// 1. Data Presensi Dosen
$sql_dosen = "SELECT ad.*, p.nama_pertemuan, p.tanggal AS tanggal_pertemuan, 
                     mp.nama_mapel, mp.jurusan, k.kode_kelas, 
                     u.nama_lengkap AS nama_dosen, d.nip
              FROM absensi_dosen ad
              JOIN pertemuan p ON p.id = ad.pertemuan_id
              JOIN kelas k ON k.id = ad.kelas_id
              JOIN mata_pelajaran mp ON mp.id = k.mapel_id
              JOIN dosen d ON d.id = ad.dosen_id
              JOIN users u ON u.id = d.user_id
              WHERE 1=1 ";

if ($filter_dosen_id > 0) {
    $sql_dosen .= " AND ad.dosen_id = $filter_dosen_id ";
}
if (!empty($filter_bulan)) {
    $sql_dosen .= " AND DATE_FORMAT(ad.tanggal, '%Y-%m') = '" . mysqli_real_escape_string($koneksi, $filter_bulan) . "' ";
}
$sql_dosen .= " ORDER BY ad.waktu_masuk DESC";
$res_dosen = mysqli_query($koneksi, $sql_dosen);

// 2. Data Rekap Kehadiran Taruna
$sql_taruna = "SELECT a.id, a.waktu_absen, a.status, 
                      u.nama_lengkap AS nama_taruna, t.nit, t.jurusan AS jurusan_taruna,
                      p.nama_pertemuan, mp.nama_mapel, k.kode_kelas
               FROM absensi a
               JOIN taruna t ON t.id = a.taruna_id
               JOIN users u ON u.id = t.user_id
               JOIN pertemuan p ON p.id = a.pertemuan_id
               JOIN mata_pelajaran mp ON mp.id = p.mapel_id
               LEFT JOIN kelas k ON k.mapel_id = mp.id AND k.tahun_ajaran_id = $ta_id
               WHERE 1=1 ";

if (!empty($filter_jurusan) && $filter_jurusan !== 'Semua') {
    $sql_taruna .= " AND t.jurusan = '" . mysqli_real_escape_string($koneksi, $filter_jurusan) . "' ";
}
$sql_taruna .= " ORDER BY a.waktu_absen DESC LIMIT 100";
$res_taruna = mysqli_query($koneksi, $sql_taruna);

$page_title  = 'Daftar Hadir'; 
$menu_active = 'absensi_admin';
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
                        <h1 class="mb-1"><i class="bi bi-calendar-check text-primary me-2"></i>Monitoring Presensi & Jurnal Mengajar</h1>
                        <p class="text-muted mb-0">Pantau kehadiran instruktur pengajar dan kedisiplinan Taruna/i akademi.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i> Cetak Laporan
                        </button>
                    </div>
                </div>
            </div>

            <!-- KPI STATISTIK -->
            <div class="row g-3 mb-4 animate-in animate-delay-1">
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(37,99,235,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-person-video3"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Presensi Pengajar Tercatat</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_hadir_dosen ?> / <?= $total_ajar_dosen ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(16,185,129,0.1); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-check2-all"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Tingkat Hadir Taruna</span>
                            <h3 class="fw-bold mb-0 text-success"><?= $pct_taruna ?>%</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(14,165,233,0.1); color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-door-open"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Kelas Aktif Semester</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_kelas_aktif ?> Kelas</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(245,158,11,0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Total Presensi Masuk</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_absen_taruna ?> Data</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABS DAFTAR HADIR DOSEN DAN TARUNA -->
            <ul class="nav nav-pills mb-3 gap-2" id="adminPresensiTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold px-4 py-2" id="adm-dosen-tab" data-bs-toggle="pill" data-bs-target="#tab-adm-dosen" type="button" role="tab">
                        <i class="bi bi-person-badge me-2"></i>Kehadiran & Jurnal Pengajar (Dosen)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold px-4 py-2" id="adm-taruna-tab" data-bs-toggle="pill" data-bs-target="#tab-adm-taruna" type="button" role="tab">
                        <i class="bi bi-people me-2"></i>Monitoring Presensi Taruna/i
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="adminPresensiTabContent">
                
                <!-- ============================================== -->
                <!-- TAB 1: PRESENSI & JURNAL PENGAJAR (DOSEN)       -->
                <!-- ============================================== -->
                <div class="tab-pane fade show active" id="tab-adm-dosen" role="tabpanel">
                    <div class="card-modern p-0 overflow-hidden shadow-sm">
                        <!-- FILTER BAR -->
                        <div class="p-3 border-bottom bg-light">
                            <form method="GET" class="row g-2 align-items-center">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1 text-muted">Filter Dosen:</label>
                                    <select name="dosen_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="0">Semua Instruktur / Dosen</option>
                                        <?php foreach ($list_dosen as $ld): ?>
                                            <option value="<?= $ld['id'] ?>" <?= $filter_dosen_id == $ld['id'] ? 'selected' : '' ?>>
                                                <?= e($ld['nama_lengkap']) ?> (NIP: <?= e($ld['nip']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold mb-1 text-muted">Bulan:</label>
                                    <input type="month" name="bulan" class="form-control form-control-sm" value="<?= e($filter_bulan) ?>" onchange="this.form.submit()">
                                </div>
                                <div class="col-md-5 text-md-end pt-md-3">
                                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Instruktur</th>
                                        <th>Mata Pelajaran & Kelas</th>
                                        <th>Pertemuan</th>
                                        <th>Waktu Masuk - Selesai</th>
                                        <th>Metode</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-4">Jurnal Perkuliahan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($res_dosen && mysqli_num_rows($res_dosen) > 0): ?>
                                        <?php while ($d = mysqli_fetch_assoc($res_dosen)): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark"><?= e($d['nama_dosen']) ?></div>
                                                    <small class="text-muted">NIP: <?= e($d['nip']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="fw-semibold text-primary"><?= e($d['nama_mapel']) ?></span>
                                                    <div><small class="text-muted"><?= e($d['kode_kelas']) ?> (<?= e($d['jurusan']) ?>)</small></div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= e($d['nama_pertemuan']) ?></div>
                                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($d['tanggal'])) ?></small>
                                                </td>
                                                <td>
                                                    <div><small class="fw-bold text-dark">Masuk:</small> <?= date('H:i', strtotime($d['waktu_masuk'])) ?> WIB</div>
                                                    <?php if (!empty($d['waktu_selesai'])): ?>
                                                        <div><small class="fw-bold text-dark">Selesai:</small> <?= date('H:i', strtotime($d['waktu_selesai'])) ?> WIB</div>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Berlangsung</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?= e($d['metode']) ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge <?= $d['status'] === 'Hadir' ? 'bg-success' : ($d['status'] === 'Izin' ? 'bg-warning text-dark' : 'bg-info') ?>">
                                                        <?= e($d['status']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalJurnal<?= $d['id'] ?>">
                                                        <i class="bi bi-eye me-1"></i> Lihat Jurnal
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- MODAL LIHAT JURNAL DOSEN -->
                                            <div class="modal fade" id="modalJurnal<?= $d['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                        <div class="modal-header border-bottom">
                                                            <div>
                                                                <h5 class="modal-title fw-bold mb-0">Jurnal Mengajar Instruktur</h5>
                                                                <small class="text-muted"><?= e($d['nama_dosen']) ?> • <?= e($d['nama_mapel']) ?></small>
                                                            </div>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <div class="mb-3">
                                                                <label class="small fw-bold text-muted d-block">Pertemuan & Tanggal:</label>
                                                                <span class="fw-semibold text-dark"><?= e($d['nama_pertemuan']) ?> (<?= date('d F Y', strtotime($d['tanggal'])) ?>)</span>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="small fw-bold text-muted d-block">Jam Pelaksanaan & Metode:</label>
                                                                <span class="badge bg-light text-dark border"><?= date('H:i', strtotime($d['waktu_masuk'])) ?> - <?= !empty($d['waktu_selesai']) ? date('H:i', strtotime($d['waktu_selesai'])) : 'Berlangsung' ?> WIB</span>
                                                                <span class="badge bg-primary ms-1"><?= e($d['metode']) ?></span>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="small fw-bold text-muted d-block">Materi yang Disampaikan (Jurnal):</label>
                                                                <div class="p-3 bg-light rounded border small text-dark" style="white-space: pre-wrap;">
                                                                    <?= e($d['materi_disampaikan'] ?: 'Tidak ada deskripsi materi.') ?>
                                                                </div>
                                                            </div>
                                                            <?php if (!empty($d['catatan'])): ?>
                                                                <div class="mb-0">
                                                                    <label class="small fw-bold text-muted d-block">Catatan Instruktur:</label>
                                                                    <p class="small text-muted mb-0"><?= e($d['catatan']) ?></p>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="modal-footer border-top">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">
                                                <i class="bi bi-calendar-x fs-1 opacity-50 d-block mb-2"></i>
                                                Belum ada rekapan presensi mengajar instruktur.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ============================================== -->
                <!-- TAB 2: MONITORING PRESENSI TARUNA/I            -->
                <!-- ============================================== -->
                <div class="tab-pane fade" id="tab-adm-taruna" role="tabpanel">
                    <div class="card-modern p-0 overflow-hidden shadow-sm">
                        <!-- FILTER BAR -->
                        <div class="p-3 border-bottom bg-light">
                            <form method="GET" class="d-flex align-items-center gap-3 flex-wrap">
                                <div class="d-flex align-items-center gap-2">
                                    <label class="small fw-bold text-muted mb-0">Jurusan:</label>
                                    <select name="jurusan" class="form-select form-select-sm" onchange="this.form.submit()" style="width: auto;">
                                        <option value="Semua" <?= $filter_jurusan === 'Semua' || empty($filter_jurusan) ? 'selected' : '' ?>>Semua Jurusan</option>
                                        <option value="AVSEC" <?= $filter_jurusan === 'AVSEC' ? 'selected' : '' ?>>AVSEC (Aviation Security)</option>
                                        <option value="Airlines Crew" <?= $filter_jurusan === 'Airlines Crew' ? 'selected' : '' ?>>Airlines Crew</option>
                                    </select>
                                </div>
                                <span class="small text-muted ms-auto">Menampilkan 100 aktivitas presensi taruna terbaru</span>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Taruna</th>
                                        <th>NPM / Jurusan</th>
                                        <th>Mata Pelajaran & Pertemuan</th>
                                        <th>Waktu Presensi</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($res_taruna && mysqli_num_rows($res_taruna) > 0): ?>
                                        <?php while ($tr = mysqli_fetch_assoc($res_taruna)): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark"><?= e($tr['nama_taruna']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?= e($tr['nit']) ?></span>
                                                    <small class="text-muted ms-1"><?= e($tr['jurusan_taruna']) ?></small>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-primary"><?= e($tr['nama_mapel']) ?></div>
                                                    <small class="text-muted"><?= e($tr['nama_pertemuan']) ?> (<?= e($tr['kode_kelas'] ?? '-') ?>)</small>
                                                </td>
                                                <td>
                                                    <small class="text-dark"><i class="bi bi-clock me-1 text-primary"></i><?= date('d M Y, H:i', strtotime($tr['waktu_absen'])) ?> WIB</small>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge <?= $tr['status'] === 'Hadir' ? 'bg-success' : ($tr['status'] === 'Izin' ? 'bg-warning text-dark' : ($tr['status'] === 'Sakit' ? 'bg-info text-dark' : 'bg-danger')) ?> px-3 py-1">
                                                        <?= e($tr['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="bi bi-people fs-1 opacity-50 d-block mb-2"></i>
                                                Belum ada data presensi taruna.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

