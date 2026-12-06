<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = (int)$_SESSION['user_id'];

// Ambil data dosen
$stmt = mysqli_prepare($koneksi, "SELECT id, nip, bidang_keahlian FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosen_id = (int)($dosen['id'] ?? 0);
mysqli_stmt_close($stmt);

// Ambil tahun ajaran aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = (int)($ta['id'] ?? 0);

// Parameter tab, filter, dan sesi terbuka setelah edit
$active_tab        = (($_GET['tab'] ?? 'dosen') === 'taruna') ? 'taruna' : 'dosen';
$selected_kelas_id = (int)($_GET['kelas_id'] ?? 0); // 0 = Semua Mapel yang diampu
$open_sesi_id      = (int)($_GET['sesi_id'] ?? 0);
$open_kelas_id     = (int)($_GET['open_kelas'] ?? 0);

// Ambil semua kelas yang diampu dosen ini
$q_kelas = mysqli_query($koneksi,
    "SELECT k.id AS kelas_id, k.kode_kelas, mp.id AS mapel_id, mp.nama_mapel, mp.jurusan
     FROM kelas k
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id
     WHERE k.dosen_id = $dosen_id AND k.tahun_ajaran_id = $ta_id
     ORDER BY mp.nama_mapel ASC, k.kode_kelas ASC"
);
$kelas_list = [];
$mapel_groups = [];
if ($q_kelas) {
    while ($kl = mysqli_fetch_assoc($q_kelas)) {
        $kl['kelas_id'] = (int)$kl['kelas_id'];
        $kl['mapel_id'] = (int)$kl['mapel_id'];
        $kelas_list[] = $kl;

        if ($selected_kelas_id === 0 || $selected_kelas_id === $kl['kelas_id']) {
            $kl['sesi'] = [];
            $mapel_groups[$kl['kelas_id']] = $kl;
        }
    }
}

// Ambil seluruh taruna aktif sekali saja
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

// Ambil seluruh pertemuan dan presensi mengajar dosen per kelas/mapel
$total_pertemuan   = 0;
$total_hadir_dosen = 0;
$all_pertemuan_ids = [];
$modals_dosen      = [];

foreach ($mapel_groups as $kid => $kl) {
    $mid = (int)$kl['mapel_id'];
    $sql_sesi = "SELECT p.id AS pertemuan_id, p.nama_pertemuan, p.tanggal, p.ada_absensi, p.absensi_buka, p.absensi_tutup,
                        ad.id AS absensi_dosen_id, ad.waktu_masuk, ad.waktu_selesai, ad.status AS status_dosen,
                        ad.metode, ad.materi_disampaikan, ad.catatan
                 FROM pertemuan p
                 LEFT JOIN absensi_dosen ad
                        ON ad.pertemuan_id = p.id
                       AND ad.dosen_id = $dosen_id
                       AND (ad.kelas_id = $kid OR ad.kelas_id IS NULL OR ad.kelas_id = 0)
                 WHERE p.mapel_id = $mid
                   AND (p.kelas_id IS NULL OR p.kelas_id = 0 OR p.kelas_id = $kid)
                 ORDER BY p.tanggal DESC, p.id DESC";
    $q_sesi = mysqli_query($koneksi, $sql_sesi);
    if ($q_sesi) {
        while ($row = mysqli_fetch_assoc($q_sesi)) {
            $row['pertemuan_id'] = (int)$row['pertemuan_id'];
            $row['kelas_id']     = $kid;
            $row['kode_kelas']   = $kl['kode_kelas'];
            $row['nama_mapel']   = $kl['nama_mapel'];
            $mapel_groups[$kid]['sesi'][] = $row;
            $all_pertemuan_ids[$row['pertemuan_id']] = $row['pertemuan_id'];

            $total_pertemuan++;
            if (!empty($row['status_dosen']) && $row['status_dosen'] === 'Hadir') {
                $total_hadir_dosen++;
            }

            // Simpan data modal agar dirender di luar card/table (anti-flickering)
            $modals_dosen[] = $row;
        }
    }
}
$persen_hadir_dosen = ($total_pertemuan > 0) ? round(($total_hadir_dosen / $total_pertemuan) * 100) : 100;

// Batch-load absensi taruna untuk semua pertemuan terkait
$absensi_map = [];
if (!empty($all_pertemuan_ids)) {
    $ids_str = implode(',', array_map('intval', $all_pertemuan_ids));
    $q_ab = mysqli_query($koneksi, "SELECT pertemuan_id, taruna_id, status, waktu_absen FROM absensi WHERE pertemuan_id IN ($ids_str)");
    if ($q_ab) {
        while ($ab = mysqli_fetch_assoc($q_ab)) {
            $absensi_map[(int)$ab['pertemuan_id']][(int)$ab['taruna_id']] = $ab;
        }
    }
}

$page_title  = 'Daftar Hadir';
$menu_active = 'DaftarHadir';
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

            <!-- HEADER HALAMAN -->
            <div class="page-header animate-in mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="mb-1"><i class="bi bi-calendar-check text-primary me-2"></i>Daftar Hadir &amp; Jurnal Mengajar</h1>
                        <p class="text-muted mb-0">Kelola presensi instruktur penerbangan dan pantau kehadiran Taruna/i per mata pelajaran.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i> Cetak Rekap
                        </button>
                    </div>
                </div>
            </div>

            <!-- ALERT NOTIFIKASI SYSTEM -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show animate-in">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- STATISTIK RINGKASAN DOSEN -->
            <div class="row g-3 mb-4 animate-in animate-delay-1">
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(37,99,235,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-journal-check"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Total Sesi Pertemuan</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_pertemuan ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(16,185,129,0.1); color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-person-check-fill"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Presensi Mengajar (Hadir)</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $total_hadir_dosen ?> Sesi</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(14,165,233,0.1); color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-speedometer"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Persentase Mengajar</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= $persen_hadir_dosen ?>%</h3>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card-modern p-3 d-flex align-items-center gap-3 h-100">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: rgba(245,158,11,0.1); color: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="bi bi-book-half"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Mata Pelajaran Diampu</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= count($kelas_list) ?> Mapel</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTER KELAS AKTIF -->
            <div class="card-modern card-no-hover-jump p-3 mb-4 animate-in">
                <form method="GET" class="row g-2 align-items-center">
                    <input type="hidden" name="tab" id="activeTabInput" value="<?= e($active_tab) ?>">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1 text-muted"><i class="bi bi-door-open me-1"></i>Filter Mata Pelajaran / Kelas</label>
                        <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="0" <?= $selected_kelas_id === 0 ? 'selected' : '' ?>>Semua Mata Pelajaran (<?= count($kelas_list) ?> Kelas)</option>
                            <?php foreach ($kelas_list as $kl): ?>
                                <option value="<?= $kl['kelas_id'] ?>" <?= $selected_kelas_id === $kl['kelas_id'] ? 'selected' : '' ?>>
                                    <?= e($kl['nama_mapel']) ?> (<?= e($kl['kode_kelas']) ?> - <?= e($kl['jurusan']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-7 text-md-end pt-md-3">
                        <span class="badge bg-light text-dark border px-3 py-2">
                            <i class="bi bi-calendar-event me-1 text-primary"></i> Tahun Ajaran Aktif: <strong><?= e($ta['tahun'] ?? '-') ?> (<?= e($ta['semester'] ?? '-') ?>)</strong>
                        </span>
                    </div>
                </form>
            </div>

            <!-- TAB NAVIGASI: PRESENSI DOSEN VS REKAP TARUNA -->
            <ul class="nav nav-pills mb-3 gap-2" id="presensiTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $active_tab === 'dosen' ? 'active' : '' ?> fw-bold px-4 py-2" id="dosen-tab" data-bs-toggle="pill" data-bs-target="#tab-dosen" type="button" role="tab" onclick="setActiveTabInput('dosen')">
                        <i class="bi bi-person-badge me-2"></i>Presensi Mengajar Saya (Dosen)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $active_tab === 'taruna' ? 'active' : '' ?> fw-bold px-4 py-2" id="taruna-tab" data-bs-toggle="pill" data-bs-target="#tab-taruna" type="button" role="tab" onclick="setActiveTabInput('taruna')">
                        <i class="bi bi-people me-2"></i>Rekap &amp; Kelola Kehadiran Taruna/i
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="presensiTabContent">

                <!-- ============================================== -->
                <!-- TAB 1: PRESENSI MENGAJAR DOSEN (PER-MAPEL)     -->
                <!-- ============================================== -->
                <div class="tab-pane fade <?= $active_tab === 'dosen' ? 'show active' : '' ?>" id="tab-dosen" role="tabpanel">
                    <div class="card-modern card-no-hover-jump p-0 overflow-hidden shadow-sm">
                        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Jurnal &amp; Riwayat Presensi Mengajar Instruktur</h5>
                                <small class="text-muted">Setiap presensi mengajar tercatat per mata pelajaran dan otomatis masuk ke Monitoring Admin.</small>
                            </div>
                        </div>

                        <div class="p-3 p-md-4">
                            <?php if (!empty($mapel_groups)): ?>
                                <div class="accordion" id="accDosenMapel">
                                    <?php $dm_idx = 0; foreach ($mapel_groups as $kid => $mg): $dm_idx++;
                                        $sesi_list = $mg['sesi'];
                                        $hadir_cnt = 0;
                                        foreach ($sesi_list as $s_item) {
                                            if (($s_item['status_dosen'] ?? '') === 'Hadir') $hadir_cnt++;
                                        }
                                    ?>
                                        <div class="accordion-item border rounded-3 mb-3 overflow-hidden shadow-sm">
                                            <h2 class="accordion-header">
                                                <button class="accordion-button <?= $dm_idx > 1 ? 'collapsed' : '' ?> fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#dosenMapelCollapse<?= $kid ?>">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 me-3 gap-2">
                                                        <div>
                                                            <div class="text-dark fs-6"><?= e($mg['nama_mapel']) ?></div>
                                                            <small class="text-muted fw-normal">
                                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1"><?= e($mg['kode_kelas']) ?></span>
                                                                <span class="badge bg-secondary bg-opacity-10 text-dark border"><?= e($mg['jurusan']) ?></span>
                                                            </small>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-light text-dark border"><?= count($sesi_list) ?> Sesi</span>
                                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Hadir: <?= $hadir_cnt ?></span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="dosenMapelCollapse<?= $kid ?>" class="accordion-collapse collapse <?= $dm_idx === 1 ? 'show' : '' ?>" data-bs-parent="#accDosenMapel">
                                                <div class="accordion-body p-0 border-top">
                                                    <div class="table-responsive">
                                                        <table class="table table-hover align-middle mb-0">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th class="ps-4">Pertemuan &amp; Tanggal</th>
                                                                    <th>Status Mengajar</th>
                                                                    <th>Waktu / Durasi</th>
                                                                    <th>Metode</th>
                                                                    <th>Jurnal Materi</th>
                                                                    <th class="text-end pe-4">Aksi</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php if (!empty($sesi_list)): ?>
                                                                    <?php foreach ($sesi_list as $da): ?>
                                                                        <tr>
                                                                            <td class="ps-4">
                                                                                <div class="fw-bold text-dark"><?= e($da['nama_pertemuan']) ?></div>
                                                                                <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= !empty($da['tanggal']) ? date('d M Y', strtotime($da['tanggal'])) : '-' ?></small>
                                                                            </td>
                                                                            <td>
                                                                                <?php if (!empty($da['status_dosen'])): ?>
                                                                                    <span class="badge <?= $da['status_dosen'] === 'Hadir' ? 'bg-success' : ($da['status_dosen'] === 'Izin' ? 'bg-warning text-dark' : 'bg-info') ?>">
                                                                                        <i class="bi bi-check-circle me-1"></i><?= e($da['status_dosen']) ?>
                                                                                    </span>
                                                                                <?php else: ?>
                                                                                    <span class="badge bg-secondary opacity-75">
                                                                                        <i class="bi bi-clock me-1"></i>Belum Absen
                                                                                    </span>
                                                                                <?php endif; ?>
                                                                            </td>
                                                                            <td>
                                                                                <?php if (!empty($da['waktu_masuk'])): ?>
                                                                                    <div><small class="fw-bold text-dark">Masuk:</small> <span class="badge bg-light text-dark border"><?= date('H:i', strtotime($da['waktu_masuk'])) ?></span></div>
                                                                                    <?php if (!empty($da['waktu_selesai'])): ?>
                                                                                        <div><small class="fw-bold text-dark">Selesai:</small> <span class="badge bg-light text-dark border"><?= date('H:i', strtotime($da['waktu_selesai'])) ?></span></div>
                                                                                    <?php else: ?>
                                                                                        <small class="text-warning fw-semibold"><i class="bi bi-record-circle me-1"></i>Sesi Berlangsung</small>
                                                                                    <?php endif; ?>
                                                                                <?php else: ?>
                                                                                    <span class="text-muted small">-</span>
                                                                                <?php endif; ?>
                                                                            </td>
                                                                            <td>
                                                                                <span class="badge bg-light text-dark border"><?= e($da['metode'] ?? 'Tatap Muka') ?></span>
                                                                            </td>
                                                                            <td style="max-width: 240px;">
                                                                                <?php if (!empty($da['materi_disampaikan'])): ?>
                                                                                    <div class="text-dark small text-truncate" title="<?= e($da['materi_disampaikan']) ?>">
                                                                                        <?= e($da['materi_disampaikan']) ?>
                                                                                    </div>
                                                                                    <?php if (!empty($da['catatan'])): ?>
                                                                                        <small class="text-muted d-block text-truncate"><em>Catatan: <?= e($da['catatan']) ?></em></small>
                                                                                    <?php endif; ?>
                                                                                <?php else: ?>
                                                                                    <span class="text-muted small fst-italic">Belum ada jurnal</span>
                                                                                <?php endif; ?>
                                                                            </td>
                                                                            <td class="text-end pe-4">
                                                                                <div class="d-inline-flex gap-1">
                                                                                    <?php if (empty($da['status_dosen'])): ?>
                                                                                        <button type="button" class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalPresensiDosen_<?= $da['kelas_id'] ?>_<?= $da['pertemuan_id'] ?>">
                                                                                            <i class="bi bi-pencil-square me-1"></i> Presensi
                                                                                        </button>
                                                                                    <?php else: ?>
                                                                                        <?php if (empty($da['waktu_selesai'])): ?>
                                                                                            <form action="<?= baseUrl() ?>/dosen/proses_absensi_dosen.php" method="POST" class="d-inline">
                                                                                                <input type="hidden" name="aksi" value="checkout">
                                                                                                <input type="hidden" name="pertemuan_id" value="<?= $da['pertemuan_id'] ?>">
                                                                                                <input type="hidden" name="kelas_id" value="<?= $da['kelas_id'] ?>">
                                                                                                <input type="hidden" name="filter_kelas_id" value="<?= $selected_kelas_id ?>">
                                                                                                <input type="hidden" name="redirect" value="daftar_hadir">
                                                                                                <button type="submit" class="btn btn-sm btn-outline-danger fw-bold" onclick="return confirm('Selesaikan sesi mengajar pertemuan ini?')">
                                                                                                    <i class="bi bi-box-arrow-right me-1"></i> Selesai
                                                                                                </button>
                                                                                            </form>
                                                                                        <?php endif; ?>
                                                                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPresensiDosen_<?= $da['kelas_id'] ?>_<?= $da['pertemuan_id'] ?>" title="Edit Jurnal">
                                                                                            <i class="bi bi-pencil"></i>
                                                                                        </button>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                <?php else: ?>
                                                                    <tr>
                                                                        <td colspan="6" class="text-center py-4 text-muted small">Belum ada sesi pertemuan pada mata pelajaran ini.</td>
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
                                <div class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar-x fs-1 opacity-50 d-block mb-2"></i>
                                    Belum ada mata pelajaran atau pertemuan yang Anda ampu pada tahun ajaran aktif.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- TAB 2: REKAP & KELOLA KEHADIRAN TARUNA (PER-MAPEL & SESI) -->
                <!-- ========================================================= -->
                <div class="tab-pane fade <?= $active_tab === 'taruna' ? 'show active' : '' ?>" id="tab-taruna" role="tabpanel">
                    <div class="card-modern card-no-hover-jump p-0 overflow-hidden shadow-sm">
                        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Kelola &amp; Rekap Kehadiran Taruna/i per Mata Pelajaran</h5>
                                <small class="text-muted">Pilih Mata Pelajaran lalu klik Sesi Daftar Hadir untuk melihat serta mengubah status kehadiran Taruna/i.</small>
                            </div>
                        </div>

                        <div class="p-3 p-md-4">
                            <?php if (!empty($mapel_groups)): ?>
                                <div class="accordion" id="accDosenTarunaMapel">
                                    <?php $tm_idx = 0; foreach ($mapel_groups as $kid => $mg): $tm_idx++;
                                        // Filter taruna aktif sesuai jurusan mapel
                                        $eligible_taruna = [];
                                        foreach ($all_taruna as $tr) {
                                            if ($mg['jurusan'] === 'Semua' || $tr['jurusan'] === $mg['jurusan']) {
                                                $eligible_taruna[] = $tr;
                                            }
                                        }
                                        $is_mapel_open = ($open_kelas_id > 0) ? ($open_kelas_id === $kid) : ($tm_idx === 1);
                                    ?>
                                        <div class="accordion-item border rounded-3 mb-3 overflow-hidden shadow-sm">
                                            <h2 class="accordion-header">
                                                <button class="accordion-button <?= !$is_mapel_open ? 'collapsed' : '' ?> fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#dosenTarunaMapel<?= $kid ?>">
                                                    <div class="d-flex flex-wrap align-items-center justify-content-between w-100 me-3 gap-2">
                                                        <div>
                                                            <div class="text-dark fs-6"><?= e($mg['nama_mapel']) ?></div>
                                                            <small class="text-muted fw-normal">
                                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1"><?= e($mg['kode_kelas']) ?></span>
                                                                <span class="badge bg-secondary bg-opacity-10 text-dark border"><?= e($mg['jurusan']) ?></span>
                                                            </small>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="badge bg-light text-dark border"><?= count($mg['sesi']) ?> Sesi</span>
                                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25"><?= count($eligible_taruna) ?> Taruna</span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="dosenTarunaMapel<?= $kid ?>" class="accordion-collapse collapse <?= $is_mapel_open ? 'show' : '' ?>" data-bs-parent="#accDosenTarunaMapel">
                                                <div class="accordion-body bg-light bg-opacity-50 p-3">
                                                    <?php if (!empty($mg['sesi'])): ?>
                                                        <div class="accordion" id="accDosenTarunaSesi<?= $kid ?>">
                                                            <?php foreach ($mg['sesi'] as $sesi):
                                                                $pid = (int)$sesi['pertemuan_id'];
                                                                $c_hadir = 0; $c_izin = 0; $c_sakit = 0; $c_alpha = 0; $c_belum = 0;
                                                                $rows_taruna = [];

                                                                foreach ($eligible_taruna as $tr) {
                                                                    $tid = (int)$tr['taruna_id'];
                                                                    $ab = $absensi_map[$pid][$tid] ?? null;
                                                                    $st = $ab['status'] ?? 'Belum';
                                                                    if ($st === 'Hadir') $c_hadir++;
                                                                    elseif ($st === 'Izin') $c_izin++;
                                                                    elseif ($st === 'Sakit') $c_sakit++;
                                                                    elseif ($st === 'Alpha') $c_alpha++;
                                                                    else $c_belum++;

                                                                    $rows_taruna[] = [
                                                                        'taruna_id'    => $tid,
                                                                        'nit'          => $tr['nit'],
                                                                        'nama_lengkap' => $tr['nama_lengkap'],
                                                                        'jurusan'      => $tr['jurusan'],
                                                                        'status'       => $st,
                                                                        'waktu'        => $ab['waktu_absen'] ?? null,
                                                                    ];
                                                                }

                                                                $is_sesi_open = ($open_sesi_id === $pid && ($open_kelas_id === 0 || $open_kelas_id === $kid));
                                                                $now_dt = date('Y-m-d H:i:s');
                                                                $is_open_window = (!empty($sesi['absensi_buka']) && !empty($sesi['absensi_tutup']) && $now_dt >= $sesi['absensi_buka'] && $now_dt <= $sesi['absensi_tutup']);
                                                            ?>
                                                                <div class="accordion-item border rounded-3 mb-2 overflow-hidden bg-white" id="sesi-<?= $kid ?>-<?= $pid ?>">
                                                                    <h2 class="accordion-header">
                                                                        <button class="accordion-button <?= !$is_sesi_open ? 'collapsed' : '' ?> sesi-accordion-btn py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#dosenSesiBody<?= $kid ?>_<?= $pid ?>">
                                                                            <div class="d-flex flex-wrap align-items-center justify-content-between w-100 me-3 gap-2">
                                                                                <div>
                                                                                    <div class="fw-semibold text-dark small"><?= e($sesi['nama_pertemuan']) ?></div>
                                                                                    <small class="text-muted" style="font-size: 0.75rem;">
                                                                                        <i class="bi bi-calendar-event me-1"></i><?= !empty($sesi['tanggal']) ? date('d M Y', strtotime($sesi['tanggal'])) : '-' ?>
                                                                                        <?php if ($is_open_window): ?>
                                                                                            <span class="ms-2 badge bg-success bg-opacity-10 text-success">Sesi Terbuka</span>
                                                                                        <?php elseif (!empty($sesi['status_dosen'])): ?>
                                                                                            <span class="ms-2 badge bg-primary bg-opacity-10 text-primary">Dosen: <?= e($sesi['status_dosen']) ?></span>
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
                                                                    <div id="dosenSesiBody<?= $kid ?>_<?= $pid ?>" class="accordion-collapse collapse <?= $is_sesi_open ? 'show' : '' ?>" data-bs-parent="#accDosenTarunaSesi<?= $kid ?>">
                                                                        <div class="accordion-body p-0 border-top">
                                                                            <div class="table-responsive">
                                                                                <table class="table table-sm table-hover align-middle mb-0">
                                                                                    <thead class="table-light">
                                                                                        <tr>
                                                                                            <th class="ps-3">#</th>
                                                                                            <th>Nama Taruna</th>
                                                                                            <th>NPM / NIT</th>
                                                                                            <th>Jurusan</th>
                                                                                            <th class="text-center">Status Saat Ini</th>
                                                                                            <th class="text-center">Waktu Absen</th>
                                                                                            <th class="text-end pe-3">Ubah Status</th>
                                                                                        </tr>
                                                                                    </thead>
                                                                                    <tbody>
                                                                                        <?php if (!empty($rows_taruna)): ?>
                                                                                            <?php $no_tr = 1; foreach ($rows_taruna as $rt):
                                                                                                $badge_cls = $rt['status'] === 'Hadir' ? 'bg-success' : ($rt['status'] === 'Izin' ? 'bg-warning text-dark' : ($rt['status'] === 'Sakit' ? 'bg-info text-dark' : ($rt['status'] === 'Alpha' ? 'bg-danger' : 'bg-secondary')));
                                                                                            ?>
                                                                                                <tr>
                                                                                                    <td class="ps-3 text-muted small"><?= $no_tr++ ?></td>
                                                                                                    <td class="fw-semibold text-dark"><?= e($rt['nama_lengkap']) ?></td>
                                                                                                    <td><span class="badge bg-light text-dark border"><?= e($rt['nit']) ?></span></td>
                                                                                                    <td class="small text-muted"><?= e($rt['jurusan']) ?></td>
                                                                                                    <td class="text-center">
                                                                                                        <span class="badge <?= $badge_cls ?> px-3 py-1"><?= e($rt['status']) ?></span>
                                                                                                    </td>
                                                                                                    <td class="text-center small text-muted">
                                                                                                        <?= !empty($rt['waktu']) ? date('d M Y, H:i', strtotime($rt['waktu'])) : '-' ?>
                                                                                                    </td>
                                                                                                    <td class="text-end pe-3">
                                                                                                        <form action="<?= baseUrl() ?>/dosen/proses_ubah_absensi_taruna.php" method="POST" class="d-inline-flex gap-1 align-items-center">
                                                                                                            <input type="hidden" name="pertemuan_id" value="<?= $pid ?>">
                                                                                                            <input type="hidden" name="taruna_id" value="<?= $rt['taruna_id'] ?>">
                                                                                                            <input type="hidden" name="kelas_id" value="<?= $kid ?>">
                                                                                                            <input type="hidden" name="filter_kelas_id" value="<?= $selected_kelas_id ?>">
                                                                                                            <input type="hidden" name="redirect" value="daftar_hadir">
                                                                                                            <select name="status" class="form-select form-select-sm" style="width: auto;">
                                                                                                                <option value="Hadir" <?= $rt['status'] === 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                                                                                                                <option value="Izin" <?= $rt['status'] === 'Izin' ? 'selected' : '' ?>>Izin</option>
                                                                                                                <option value="Sakit" <?= $rt['status'] === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                                                                                                                <option value="Alpha" <?= $rt['status'] === 'Alpha' ? 'selected' : '' ?>>Alpha</option>
                                                                                                            </select>
                                                                                                            <button type="submit" class="btn btn-sm btn-primary py-1 px-2" title="Simpan perubahan status">
                                                                                                                <i class="bi bi-check-lg"></i>
                                                                                                            </button>
                                                                                                        </form>
                                                                                                    </td>
                                                                                                </tr>
                                                                                            <?php endforeach; ?>
                                                                                        <?php else: ?>
                                                                                            <tr>
                                                                                                <td colspan="7" class="text-center py-3 text-muted small">Belum ada data taruna aktif untuk jurusan kelas ini.</td>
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
                                    Belum ada kelas atau data taruna terdaftar.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<!-- MODAL PRESENSI DOSEN (DIRENDER DI LUAR CARD/TABLE/ANIMATE-IN AGAR ZERO FLICKERING) -->
<?php foreach ($modals_dosen as $da): ?>
    <div class="modal fade" id="modalPresensiDosen_<?= $da['kelas_id'] ?>_<?= $da['pertemuan_id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <form action="<?= baseUrl() ?>/dosen/proses_absensi_dosen.php" method="POST">
                    <input type="hidden" name="pertemuan_id" value="<?= $da['pertemuan_id'] ?>">
                    <input type="hidden" name="kelas_id" value="<?= $da['kelas_id'] ?>">
                    <input type="hidden" name="filter_kelas_id" value="<?= $selected_kelas_id ?>">
                    <input type="hidden" name="redirect" value="daftar_hadir">

                    <div class="modal-header border-bottom">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Presensi Mengajar Instruktur</h5>
                            <small class="text-muted"><?= e($da['nama_mapel']) ?> (<?= e($da['kode_kelas']) ?>) - <?= e($da['nama_pertemuan']) ?></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Status Kehadiran Instruktur <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="Hadir" <?= ($da['status_dosen'] ?? '') === 'Hadir' ? 'selected' : '' ?>>Hadir Mengajar</option>
                                <option value="Izin" <?= ($da['status_dosen'] ?? '') === 'Izin' ? 'selected' : '' ?>>Izin Resmi</option>
                                <option value="Sakit" <?= ($da['status_dosen'] ?? '') === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                                <option value="Tugas Luar" <?= ($da['status_dosen'] ?? '') === 'Tugas Luar' ? 'selected' : '' ?>>Tugas Luar / Flight Training</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Metode Pembelajaran <span class="text-danger">*</span></label>
                            <select name="metode" class="form-select" required>
                                <option value="Tatap Muka" <?= ($da['metode'] ?? '') === 'Tatap Muka' ? 'selected' : '' ?>>Tatap Muka di Kelas</option>
                                <option value="Daring" <?= ($da['metode'] ?? '') === 'Daring' ? 'selected' : '' ?>>Daring (Online / Video Conference)</option>
                                <option value="Praktik/Simulator" <?= ($da['metode'] ?? '') === 'Praktik/Simulator' ? 'selected' : '' ?>>Praktik / Flight Simulator / Hanggar</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Jurnal Materi yang Disampaikan <span class="text-danger">*</span></label>
                            <textarea name="materi_disampaikan" class="form-control" rows="3" placeholder="Contoh: Pengenalan Cockpit Instruments, Altimeter, Airspeed Indicator dan latihan kalkulasi." required><?= e($da['materi_disampaikan'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Catatan Perkuliahan (Opsional)</label>
                            <input type="text" name="catatan" class="form-control" placeholder="Contoh: Seluruh taruna hadir tepat waktu, pemahaman modul 90%" value="<?= e($da['catatan'] ?? '') ?>">
                        </div>

                        <?php if (empty($da['status_dosen'])): ?>
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="auto_buka_taruna" id="autoBuka_<?= $da['kelas_id'] ?>_<?= $da['pertemuan_id'] ?>" checked>
                                    <label class="form-check-label fw-semibold small" for="autoBuka_<?= $da['kelas_id'] ?>_<?= $da['pertemuan_id'] ?>">
                                        Otomatis Buka Presensi untuk Taruna
                                    </label>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <label class="small text-muted mb-0">Durasi Buka:</label>
                                    <select name="durasi_taruna" class="form-select form-select-sm" style="width: auto;">
                                        <option value="30">30 Menit</option>
                                        <option value="60" selected>60 Menit</option>
                                        <option value="120">2 Jam</option>
                                        <option value="480">Sepanjang Hari (8 Jam)</option>
                                    </select>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Presensi Mengajar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
function setActiveTabInput(tabName) {
    const input = document.getElementById('activeTabInput');
    if (input) input.value = tabName;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
