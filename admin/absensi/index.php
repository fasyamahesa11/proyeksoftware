<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Ambil tahun ajaran aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = (int)($ta['id'] ?? 0);

// Parameter tab & filter
$active_tab      = (($_GET['tab'] ?? 'dosen') === 'taruna') ? 'taruna' : 'dosen';
$filter_dosen_id = (int)($_GET['dosen_id'] ?? 0);
$filter_bulan    = trim($_GET['bulan'] ?? '');
$filter_jurusan  = trim($_GET['jurusan'] ?? '');
$filter_kelas_id = (int)($_GET['kelas_id'] ?? 0);

// KPI 1: Total presensi dosen
$q_kpi1 = mysqli_query($koneksi, "SELECT COUNT(*) AS total_ajar, SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir FROM absensi_dosen");
$kpi1 = $q_kpi1 ? mysqli_fetch_assoc($q_kpi1) : [];
$total_ajar_dosen  = (int)($kpi1['total_ajar'] ?? 0);
$total_hadir_dosen = (int)($kpi1['hadir'] ?? 0);

// KPI 2: Total presensi taruna
$q_kpi2 = mysqli_query($koneksi, "SELECT COUNT(*) AS total, SUM(CASE WHEN status='Hadir' THEN 1 ELSE 0 END) AS hadir FROM absensi");
$kpi2 = $q_kpi2 ? mysqli_fetch_assoc($q_kpi2) : [];
$total_absen_taruna = (int)($kpi2['total'] ?? 0);
$total_hadir_taruna = (int)($kpi2['hadir'] ?? 0);
$pct_taruna = ($total_absen_taruna > 0) ? round(($total_hadir_taruna / $total_absen_taruna) * 100) : 100;

// KPI 3: Total kelas aktif
$q_kpi3 = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM kelas WHERE tahun_ajaran_id = $ta_id");
$total_kelas_aktif = (int)(($q_kpi3 ? mysqli_fetch_assoc($q_kpi3)['total'] : 0) ?? 0);

// Ambil list dosen untuk filter Tab 1
$q_list_dosen = mysqli_query($koneksi, "SELECT d.id, u.nama_lengkap, d.nip FROM dosen d JOIN users u ON u.id = d.user_id ORDER BY u.nama_lengkap ASC");
$list_dosen = [];
if ($q_list_dosen) {
    while ($ld = mysqli_fetch_assoc($q_list_dosen)) {
        $list_dosen[] = $ld;
    }
}

// =========================================================================
// 1. DATA PRESENSI DOSEN (BUG 1 FIX: Gunakan LEFT JOIN agar tidak ada data hilang)
// =========================================================================
$sql_dosen = "SELECT ad.*,
                     COALESCE(p.nama_pertemuan, 'Pertemuan') AS nama_pertemuan,
                     COALESCE(ad.tanggal, p.tanggal, DATE(ad.waktu_masuk)) AS tanggal_tampil,
                     COALESCE(mp.nama_mapel, 'Mata Pelajaran') AS nama_mapel,
                     COALESCE(mp.jurusan, '-') AS jurusan,
                     COALESCE(k.kode_kelas, '-') AS kode_kelas,
                     COALESCE(u.nama_lengkap, 'Instruktur') AS nama_dosen,
                     COALESCE(d.nip, '-') AS nip
              FROM absensi_dosen ad
              LEFT JOIN pertemuan p ON p.id = ad.pertemuan_id
              LEFT JOIN kelas k ON k.id = ad.kelas_id
              LEFT JOIN mata_pelajaran mp ON mp.id = COALESCE(k.mapel_id, p.mapel_id)
              LEFT JOIN dosen d ON d.id = ad.dosen_id
              LEFT JOIN users u ON u.id = d.user_id
              WHERE 1=1 ";

if ($filter_dosen_id > 0) {
    $sql_dosen .= " AND ad.dosen_id = $filter_dosen_id ";
}
if (!empty($filter_bulan)) {
    $esc_bulan = mysqli_real_escape_string($koneksi, $filter_bulan);
    $sql_dosen .= " AND DATE_FORMAT(COALESCE(ad.tanggal, p.tanggal, DATE(ad.waktu_masuk)), '%Y-%m') = '$esc_bulan' ";
}
$sql_dosen .= " ORDER BY COALESCE(ad.waktu_masuk, ad.tanggal) DESC, ad.id DESC";
$res_dosen = mysqli_query($koneksi, $sql_dosen);
$data_dosen = [];
if ($res_dosen) {
    while ($row = mysqli_fetch_assoc($res_dosen)) {
        $data_dosen[] = $row;
    }
}

// =========================================================================
// 2. DATA MONITORING PRESENSI TARUNA/I (REFACTOR PER-MAPEL & PER-SESI)
// =========================================================================
// Ambil semua kelas aktif untuk dropdown filter Mapel
$q_all_kelas = mysqli_query($koneksi,
    "SELECT k.id AS kelas_id, k.kode_kelas, mp.id AS mapel_id, mp.nama_mapel, mp.jurusan,
            COALESCE(u.nama_lengkap, 'Belum Ditentukan') AS nama_dosen
     FROM kelas k
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id
     LEFT JOIN dosen d ON d.id = k.dosen_id
     LEFT JOIN users u ON u.id = d.user_id
     WHERE k.tahun_ajaran_id = $ta_id
     ORDER BY mp.nama_mapel ASC, k.kode_kelas ASC"
);
$all_kelas_options = [];
$mapel_groups = [];
if ($q_all_kelas) {
    while ($kl = mysqli_fetch_assoc($q_all_kelas)) {
        $all_kelas_options[] = $kl;

        // Terapkan filter jurusan & kelas untuk tampilan Tab 2
        if (!empty($filter_jurusan) && $filter_jurusan !== 'Semua') {
            if ($kl['jurusan'] !== 'Semua' && $kl['jurusan'] !== $filter_jurusan) {
                continue;
            }
        }
        if ($filter_kelas_id > 0 && (int)$kl['kelas_id'] !== $filter_kelas_id) {
            continue;
        }
        $kl['sesi'] = [];
        $mapel_groups[(int)$kl['kelas_id']] = $kl;
    }
}

// Ambil semua taruna aktif sekali saja
$all_taruna = [];
$q_all_taruna = mysqli_query($koneksi,
    "SELECT t.id AS taruna_id, t.nit, t.jurusan, u.nama_lengkap
     FROM taruna t
     JOIN users u ON u.id = t.user_id
     WHERE u.status = 'aktif'
     ORDER BY u.nama_lengkap ASC"
);
if ($q_all_taruna) {
    while ($tr = mysqli_fetch_assoc($q_all_taruna)) {
        $all_taruna[] = $tr;
    }
}

// Ambil semua pertemuan untuk kelas yang terpilih dan kumpulkan ID pertemuannya
$all_pertemuan_ids = [];
foreach ($mapel_groups as $kid => $kl) {
    $mid = (int)$kl['mapel_id'];
    $q_ptm = mysqli_query($koneksi,
        "SELECT p.id, p.nama_pertemuan, p.tanggal, p.ada_absensi, p.absensi_buka, p.absensi_tutup
         FROM pertemuan p
         WHERE p.mapel_id = $mid AND (p.kelas_id IS NULL OR p.kelas_id = 0 OR p.kelas_id = $kid)
         ORDER BY p.tanggal DESC, p.id DESC"
    );
    if ($q_ptm) {
        while ($pt = mysqli_fetch_assoc($q_ptm)) {
            $pt['id'] = (int)$pt['id'];
            $mapel_groups[$kid]['sesi'][] = $pt;
            $all_pertemuan_ids[$pt['id']] = $pt['id'];
        }
    }
}

// Batch-load data absensi & absensi_dosen untuk seluruh pertemuan terkait
$absensi_map = [];
$dosen_sesi_map = [];
if (!empty($all_pertemuan_ids)) {
    $ids_str = implode(',', array_map('intval', $all_pertemuan_ids));
    $q_ab = mysqli_query($koneksi, "SELECT pertemuan_id, taruna_id, status, waktu_absen FROM absensi WHERE pertemuan_id IN ($ids_str)");
    if ($q_ab) {
        while ($ab = mysqli_fetch_assoc($q_ab)) {
            $absensi_map[(int)$ab['pertemuan_id']][(int)$ab['taruna_id']] = $ab;
        }
    }
    $q_ad_sesi = mysqli_query($koneksi, "SELECT pertemuan_id, kelas_id, status, waktu_masuk FROM absensi_dosen WHERE pertemuan_id IN ($ids_str)");
    if ($q_ad_sesi) {
        while ($ads = mysqli_fetch_assoc($q_ad_sesi)) {
            $dosen_sesi_map[(int)$ads['pertemuan_id']][(int)$ads['kelas_id']] = $ads;
        }
    }
}

$page_title  = 'Daftar Hadir';
$menu_active = 'absensi_admin';
$branding    = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .card-no-hover-jump:hover {
        transform: none !important;
    }
    .sesi-accordion-btn:not(.collapsed) {
        background-color: #f8fafc;
        color: var(--primary);
        box-shadow: none;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">

            <div class="page-header animate-in mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="mb-1"><i class="bi bi-calendar-check text-primary me-2"></i>Monitoring Presensi &amp; Jurnal Mengajar</h1>
                        <p class="text-muted mb-0">Pantau kehadiran instruktur pengajar dan kedisiplinan Taruna/i akademi per mata pelajaran.</p>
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
                    <button class="nav-link <?= $active_tab === 'dosen' ? 'active' : '' ?> fw-bold px-4 py-2" id="adm-dosen-tab" data-bs-toggle="pill" data-bs-target="#tab-adm-dosen" type="button" role="tab">
                        <i class="bi bi-person-badge me-2"></i>Kehadiran &amp; Jurnal Pengajar (Dosen)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $active_tab === 'taruna' ? 'active' : '' ?> fw-bold px-4 py-2" id="adm-taruna-tab" data-bs-toggle="pill" data-bs-target="#tab-adm-taruna" type="button" role="tab">
                        <i class="bi bi-people me-2"></i>Monitoring Presensi Taruna/i
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="adminPresensiTabContent">

                <!-- ============================================== -->
                <!-- TAB 1: PRESENSI & JURNAL PENGAJAR (DOSEN)       -->
                <!-- ============================================== -->
                <div class="tab-pane fade <?= $active_tab === 'dosen' ? 'show active' : '' ?>" id="tab-adm-dosen" role="tabpanel">
                    <div class="card-modern card-no-hover-jump p-0 overflow-hidden shadow-sm">
                        <!-- FILTER BAR -->
                        <div class="p-3 border-bottom bg-light">
                            <form method="GET" class="row g-2 align-items-center">
                                <input type="hidden" name="tab" value="dosen">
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
                                    <a href="index.php?tab=dosen" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                                </div>
                            </form>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Instruktur</th>
                                        <th>Mata Pelajaran &amp; Kelas</th>
                                        <th>Pertemuan</th>
                                        <th>Waktu Masuk - Selesai</th>
                                        <th>Metode</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-end pe-4">Jurnal Perkuliahan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($data_dosen)): ?>
                                        <?php foreach ($data_dosen as $d): ?>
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
                                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= !empty($d['tanggal_tampil']) ? date('d M Y', strtotime($d['tanggal_tampil'])) : '-' ?></small>
                                                </td>
                                                <td>
                                                    <div><small class="fw-bold text-dark">Masuk:</small> <?= !empty($d['waktu_masuk']) ? date('H:i', strtotime($d['waktu_masuk'])) . ' WIB' : '-' ?></div>
                                                    <?php if (!empty($d['waktu_selesai'])): ?>
                                                        <div><small class="fw-bold text-dark">Selesai:</small> <?= date('H:i', strtotime($d['waktu_selesai'])) ?> WIB</div>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Berlangsung</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?= e($d['metode'] ?? 'Tatap Muka') ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge <?= ($d['status'] ?? '') === 'Hadir' ? 'bg-success' : (($d['status'] ?? '') === 'Izin' ? 'bg-warning text-dark' : 'bg-info') ?>">
                                                        <?= e($d['status'] ?? '-') ?>
                                                    </span>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalJurnal<?= $d['id'] ?>">
                                                        <i class="bi bi-eye me-1"></i> Lihat Jurnal
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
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
                <!-- TAB 2: MONITORING PRESENSI TARUNA/I (PER-MAPEL)-->
                <!-- ============================================== -->
                <div class="tab-pane fade <?= $active_tab === 'taruna' ? 'show active' : '' ?>" id="tab-adm-taruna" role="tabpanel">
                    <div class="card-modern card-no-hover-jump p-0 overflow-hidden shadow-sm">
                        <!-- FILTER BAR -->
                        <div class="p-3 border-bottom bg-light">
                            <form method="GET" class="row g-2 align-items-center">
                                <input type="hidden" name="tab" value="taruna">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1 text-muted">Filter Jurusan:</label>
                                    <select name="jurusan" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="Semua" <?= $filter_jurusan === 'Semua' || empty($filter_jurusan) ? 'selected' : '' ?>>Semua Jurusan</option>
                                        <option value="AVSEC" <?= $filter_jurusan === 'AVSEC' ? 'selected' : '' ?>>AVSEC (Aviation Security)</option>
                                        <option value="Airlines Crew" <?= $filter_jurusan === 'Airlines Crew' ? 'selected' : '' ?>>Airlines Crew</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1 text-muted">Filter Mata Pelajaran / Kelas:</label>
                                    <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <option value="0">Semua Mata Pelajaran (<?= count($all_kelas_options) ?> Kelas)</option>
                                        <?php foreach ($all_kelas_options as $opt): ?>
                                            <option value="<?= $opt['kelas_id'] ?>" <?= $filter_kelas_id === (int)$opt['kelas_id'] ? 'selected' : '' ?>>
                                                <?= e($opt['nama_mapel']) ?> (<?= e($opt['kode_kelas']) ?> - <?= e($opt['jurusan']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 text-md-end pt-md-3">
                                    <a href="index.php?tab=taruna" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                                </div>
                            </form>
                        </div>

                        <div class="p-3 p-md-4">
                            <?php if (!empty($mapel_groups)): ?>
                                <div class="accordion" id="accAdminMapel">
                                    <?php $m_idx = 0; foreach ($mapel_groups as $kid => $mg): $m_idx++;
                                        // Tentukan taruna yang berhak mengikuti kelas/mapel ini
                                        $eligible_taruna = [];
                                        foreach ($all_taruna as $tr) {
                                            if ($mg['jurusan'] !== 'Semua' && $tr['jurusan'] !== $mg['jurusan']) {
                                                continue;
                                            }
                                            if (!empty($filter_jurusan) && $filter_jurusan !== 'Semua' && $tr['jurusan'] !== $filter_jurusan) {
                                                continue;
                                            }
                                            $eligible_taruna[] = $tr;
                                        }
                                        $total_eligible = count($eligible_taruna);
                                    ?>
                                        <div class="accordion-item border rounded-3 mb-3 overflow-hidden shadow-sm">
                                            <h2 class="accordion-header">
                                                <button class="accordion-button <?= $m_idx > 1 ? 'collapsed' : '' ?> fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#admMapelCollapse<?= $kid ?>">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 me-3 gap-2">
                                                        <div>
                                                            <div class="text-dark fs-6"><?= e($mg['nama_mapel']) ?></div>
                                                            <small class="text-muted fw-normal">
                                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1"><?= e($mg['kode_kelas']) ?></span>
                                                                <span class="badge bg-secondary bg-opacity-10 text-dark border me-1"><?= e($mg['jurusan']) ?></span>
                                                                <i class="bi bi-person-badge ms-1 me-1"></i><?= e($mg['nama_dosen']) ?>
                                                            </small>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-light text-dark border"><?= count($mg['sesi']) ?> Sesi</span>
                                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25"><?= $total_eligible ?> Taruna</span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="admMapelCollapse<?= $kid ?>" class="accordion-collapse collapse <?= $m_idx === 1 ? 'show' : '' ?>" data-bs-parent="#accAdminMapel">
                                                <div class="accordion-body bg-light bg-opacity-50 p-3">
                                                    <?php if (!empty($mg['sesi'])): ?>
                                                        <div class="accordion" id="accAdminSesi<?= $kid ?>">
                                                            <?php foreach ($mg['sesi'] as $sesi):
                                                                $pid = (int)$sesi['id'];
                                                                $c_hadir = 0; $c_izin = 0; $c_sakit = 0; $c_alpha = 0; $c_belum = 0;
                                                                $rows_taruna_sesi = [];
                                                                foreach ($eligible_taruna as $tr) {
                                                                    $tid = (int)$tr['taruna_id'];
                                                                    $ab = $absensi_map[$pid][$tid] ?? null;
                                                                    $st = $ab['status'] ?? 'Belum';
                                                                    if ($st === 'Hadir') $c_hadir++;
                                                                    elseif ($st === 'Izin') $c_izin++;
                                                                    elseif ($st === 'Sakit') $c_sakit++;
                                                                    elseif ($st === 'Alpha') $c_alpha++;
                                                                    else $c_belum++;
                                                                    $rows_taruna_sesi[] = [
                                                                        'nit'          => $tr['nit'],
                                                                        'nama_lengkap' => $tr['nama_lengkap'],
                                                                        'jurusan'      => $tr['jurusan'],
                                                                        'status'       => $st,
                                                                        'waktu'        => $ab['waktu_absen'] ?? null,
                                                                    ];
                                                                }
                                                                $ad_sesi = $dosen_sesi_map[$pid][$kid] ?? ($dosen_sesi_map[$pid][0] ?? null);
                                                            ?>
                                                                <div class="accordion-item border rounded-3 mb-2 overflow-hidden bg-white">
                                                                    <h2 class="accordion-header">
                                                                        <button class="accordion-button collapsed sesi-accordion-btn py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#admSesi<?= $kid ?>_<?= $pid ?>">
                                                                            <div class="d-flex flex-wrap align-items-center justify-content-between w-100 me-3 gap-2">
                                                                                <div>
                                                                                    <div class="fw-semibold text-dark small"><?= e($sesi['nama_pertemuan']) ?></div>
                                                                                    <small class="text-muted" style="font-size: 0.75rem;">
                                                                                        <i class="bi bi-calendar-event me-1"></i><?= !empty($sesi['tanggal']) ? date('d M Y', strtotime($sesi['tanggal'])) : '-' ?>
                                                                                        <?php if ($ad_sesi): ?>
                                                                                            <span class="ms-2 badge bg-primary bg-opacity-10 text-primary">Pengajar: <?= e($ad_sesi['status']) ?></span>
                                                                                        <?php endif; ?>
                                                                                    </small>
                                                                                </div>
                                                                                <div class="d-flex flex-wrap gap-1">
                                                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Hadir: <?= $c_hadir ?></span>
                                                                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">Izin: <?= $c_izin ?></span>
                                                                                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25">Sakit: <?= $c_sakit ?></span>
                                                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">Alpha: <?= $c_alpha ?></span>
                                                                                    <?php if ($c_belum > 0): ?>
                                                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border">Belum: <?= $c_belum ?></span>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            </div>
                                                                        </button>
                                                                    </h2>
                                                                    <div id="admSesi<?= $kid ?>_<?= $pid ?>" class="accordion-collapse collapse" data-bs-parent="#accAdminSesi<?= $kid ?>">
                                                                        <div class="accordion-body p-0 border-top">
                                                                            <div class="table-responsive">
                                                                                <table class="table table-sm table-hover align-middle mb-0">
                                                                                    <thead class="table-light">
                                                                                        <tr>
                                                                                            <th class="ps-3">#</th>
                                                                                            <th>Nama Taruna</th>
                                                                                            <th>NPM / NIT</th>
                                                                                            <th>Jurusan</th>
                                                                                            <th>Waktu Presensi</th>
                                                                                            <th class="text-center pe-3">Status</th>
                                                                                        </tr>
                                                                                    </thead>
                                                                                    <tbody>
                                                                                        <?php if (!empty($rows_taruna_sesi)): ?>
                                                                                            <?php $no_tr = 1; foreach ($rows_taruna_sesi as $rts):
                                                                                                $badge_cls = $rts['status'] === 'Hadir' ? 'bg-success' : ($rts['status'] === 'Izin' ? 'bg-warning text-dark' : ($rts['status'] === 'Sakit' ? 'bg-info text-dark' : ($rts['status'] === 'Alpha' ? 'bg-danger' : 'bg-secondary')));
                                                                                            ?>
                                                                                                <tr>
                                                                                                    <td class="ps-3 text-muted small"><?= $no_tr++ ?></td>
                                                                                                    <td class="fw-semibold text-dark"><?= e($rts['nama_lengkap']) ?></td>
                                                                                                    <td><span class="badge bg-light text-dark border"><?= e($rts['nit']) ?></span></td>
                                                                                                    <td class="small text-muted"><?= e($rts['jurusan']) ?></td>
                                                                                                    <td class="small text-muted">
                                                                                                        <?= !empty($rts['waktu']) ? date('d M Y, H:i', strtotime($rts['waktu'])) . ' WIB' : '-' ?>
                                                                                                    </td>
                                                                                                    <td class="text-center pe-3">
                                                                                                        <span class="badge <?= $badge_cls ?> px-3 py-1"><?= e($rts['status']) ?></span>
                                                                                                    </td>
                                                                                                </tr>
                                                                                            <?php endforeach; ?>
                                                                                        <?php else: ?>
                                                                                            <tr>
                                                                                                <td colspan="6" class="text-center py-3 text-muted small">Tidak ada taruna aktif pada jurusan ini.</td>
                                                                                            </tr>
                                                                                        <?php endif; ?>
                                                                                    </tbody>
                                                                                </table>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="alert alert-light border small text-muted mb-0 text-center py-3">
                                                            Belum ada sesi pertemuan pada mata pelajaran ini.
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-1 opacity-50 d-block mb-2"></i>
                                    Belum ada kelas/mata pelajaran aktif yang sesuai dengan filter.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<!-- MODAL JURNAL DOSEN (DITEMPATKAN DI LUAR CARD/TABLE AGAR BEBAS FLICKERING) -->
<?php foreach ($data_dosen as $d): ?>
    <div class="modal fade" id="modalJurnal<?= $d['id'] ?>" tabindex="-1" aria-hidden="true">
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
                        <label class="small fw-bold text-muted d-block">Pertemuan &amp; Tanggal:</label>
                        <span class="fw-semibold text-dark"><?= e($d['nama_pertemuan']) ?> (<?= !empty($d['tanggal_tampil']) ? date('d F Y', strtotime($d['tanggal_tampil'])) : '-' ?>)</span>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold text-muted d-block">Jam Pelaksanaan &amp; Metode:</label>
                        <span class="badge bg-light text-dark border"><?= !empty($d['waktu_masuk']) ? date('H:i', strtotime($d['waktu_masuk'])) : '-' ?> - <?= !empty($d['waktu_selesai']) ? date('H:i', strtotime($d['waktu_selesai'])) : 'Berlangsung' ?> WIB</span>
                        <span class="badge bg-primary ms-1"><?= e($d['metode'] ?? 'Tatap Muka') ?></span>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold text-muted d-block">Materi yang Disampaikan (Jurnal):</label>
                        <div class="p-3 bg-light rounded border small text-dark" style="white-space: pre-wrap;"><?= e($d['materi_disampaikan'] ?: 'Tidak ada deskripsi materi.') ?></div>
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
<?php endforeach; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
