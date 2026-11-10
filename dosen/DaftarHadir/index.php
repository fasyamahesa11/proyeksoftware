<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil data dosen
$stmt = mysqli_prepare($koneksi, "SELECT id, nip, bidang_keahlian FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosen_id = $dosen['id'] ?? 0;
mysqli_stmt_close($stmt);

// Ambil tahun ajaran aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = $ta['id'] ?? 0;

// Ambil semua kelas yang diampu dosen ini
$q_kelas = mysqli_query($koneksi, 
    "SELECT k.id AS kelas_id, k.kode_kelas, mp.id AS mapel_id, mp.nama_mapel, mp.jurusan 
     FROM kelas k 
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id 
     WHERE k.dosen_id = $dosen_id AND k.tahun_ajaran_id = $ta_id 
     ORDER BY mp.nama_mapel ASC"
);
$kelas_list = [];
while ($kl = mysqli_fetch_assoc($q_kelas)) {
    $kelas_list[] = $kl;
}

// Tangkap filter kelas yang dipilih
$selected_kelas_id = (int)($_GET['kelas_id'] ?? ($kelas_list[0]['kelas_id'] ?? 0));

// 1. Data Presensi Mengajar Dosen
$sql_ajar = "SELECT p.id AS pertemuan_id, p.nama_pertemuan, p.tanggal, p.ada_absensi, p.absensi_buka, p.absensi_tutup,
                    k.id AS kelas_id, k.kode_kelas, mp.nama_mapel,
                    ad.id AS absensi_dosen_id, ad.waktu_masuk, ad.waktu_selesai, ad.status AS status_dosen,
                    ad.metode, ad.materi_disampaikan, ad.catatan
             FROM pertemuan p
             JOIN mata_pelajaran mp ON mp.id = p.mapel_id
             JOIN kelas k ON k.mapel_id = mp.id AND k.tahun_ajaran_id = $ta_id
             LEFT JOIN absensi_dosen ad ON ad.pertemuan_id = p.id AND ad.dosen_id = $dosen_id
             WHERE k.dosen_id = $dosen_id " . ($selected_kelas_id > 0 ? "AND k.id = $selected_kelas_id " : "") . "
             ORDER BY p.tanggal DESC, p.id DESC";
$res_ajar = mysqli_query($koneksi, $sql_ajar);
$data_ajar = [];
$total_pertemuan = 0;
$total_hadir_dosen = 0;
while ($row = mysqli_fetch_assoc($res_ajar)) {
    $data_ajar[] = $row;
    $total_pertemuan++;
    if (!empty($row['status_dosen']) && $row['status_dosen'] === 'Hadir') {
        $total_hadir_dosen++;
    }
}
$persen_hadir_dosen = ($total_pertemuan > 0) ? round(($total_hadir_dosen / $total_pertemuan) * 100) : 100;

// 2. Data Rekap Kehadiran Taruna untuk kelas yang dipilih
$taruna_rekap = [];
$pertemuan_kelas = [];
if ($selected_kelas_id > 0) {
    // Ambil info kelas & jurusan
    $q_info_k = mysqli_query($koneksi, "SELECT k.*, mp.nama_mapel, mp.jurusan FROM kelas k JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.id = $selected_kelas_id LIMIT 1");
    $info_k = mysqli_fetch_assoc($q_info_k);
    $jurusan_filter = ($info_k && $info_k['jurusan'] !== 'Semua') ? "AND t.jurusan = '{$info_k['jurusan']}'" : "";

    // Ambil daftar pertemuan di kelas ini
    $q_ptm = mysqli_query($koneksi, "SELECT p.id, p.nama_pertemuan, p.tanggal FROM pertemuan p JOIN kelas k ON k.mapel_id = p.mapel_id WHERE k.id = $selected_kelas_id ORDER BY p.id ASC");
    while ($pt = mysqli_fetch_assoc($q_ptm)) {
        $pertemuan_kelas[] = $pt;
    }

    // Ambil taruna yang berhak
    $q_tr = mysqli_query($koneksi, 
        "SELECT t.id AS taruna_id, t.nit, t.jurusan, u.nama_lengkap 
         FROM taruna t 
         JOIN users u ON u.id = t.user_id 
         WHERE u.status = 'aktif' $jurusan_filter 
         ORDER BY u.nama_lengkap ASC"
    );

    while ($tr = mysqli_fetch_assoc($q_tr)) {
        $t_id = $tr['taruna_id'];
        $hadir = 0; $izin = 0; $sakit = 0; $alpha = 0;
        $detail_absensi = [];

        foreach ($pertemuan_kelas as $pt) {
            $pid = $pt['id'];
            $q_ab = mysqli_query($koneksi, "SELECT status, waktu_absen FROM absensi WHERE pertemuan_id = $pid AND taruna_id = $t_id LIMIT 1");
            $ab = mysqli_fetch_assoc($q_ab);
            $st = $ab['status'] ?? 'Belum';
            $detail_absensi[$pid] = [
                'status' => $st,
                'waktu'  => $ab['waktu_absen'] ?? null
            ];

            if ($st === 'Hadir') $hadir++;
            elseif ($st === 'Izin') $izin++;
            elseif ($st === 'Sakit') $sakit++;
            elseif ($st === 'Alpha') $alpha++;
        }

        $tot_ptm = count($pertemuan_kelas);
        $pct = ($tot_ptm > 0) ? round(($hadir / $tot_ptm) * 100) : 0;

        $taruna_rekap[] = [
            'taruna_id'    => $t_id,
            'nit'          => $tr['nit'],
            'nama_lengkap' => $tr['nama_lengkap'],
            'jurusan'      => $tr['jurusan'],
            'hadir'        => $hadir,
            'izin'         => $izin,
            'sakit'        => $sakit,
            'alpha'        => $alpha,
            'persen'       => $pct,
            'detail'       => $detail_absensi
        ];
    }
}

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
            
            <!-- HEADER HALAMAN -->
            <div class="page-header animate-in mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="mb-1"><i class="bi bi-calendar-check text-primary me-2"></i>Daftar Hadir & Jurnal Mengajar</h1>
                        <p class="text-muted mb-0">Kelola presensi instruktur penerbangan dan pantau kehadiran seluruh Taruna/i.</p>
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
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold">Taruna di Kelas</span>
                            <h3 class="fw-bold mb-0 text-dark"><?= count($taruna_rekap) ?> Taruna</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILTER KELAS AKTIF -->
            <div class="card-modern p-3 mb-4 animate-in">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1 text-muted"><i class="bi bi-door-open me-1"></i>Pilih Kelas / Mata Pelajaran</label>
                        <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach ($kelas_list as $kl): ?>
                                <option value="<?= $kl['kelas_id'] ?>" <?= $selected_kelas_id == $kl['kelas_id'] ? 'selected' : '' ?>>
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
                    <button class="nav-link active fw-bold px-4 py-2" id="dosen-tab" data-bs-toggle="pill" data-bs-target="#tab-dosen" type="button" role="tab">
                        <i class="bi bi-person-badge me-2"></i>Presensi Mengajar Saya (Dosen)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold px-4 py-2" id="taruna-tab" data-bs-toggle="pill" data-bs-target="#tab-taruna" type="button" role="tab">
                        <i class="bi bi-people me-2"></i>Rekap Kehadiran Taruna/i
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="presensiTabContent">
                
                <!-- ============================================== -->
                <!-- TAB 1: PRESENSI MENGAJAR DOSEN                 -->
                <!-- ============================================== -->
                <div class="tab-pane fade show active" id="tab-dosen" role="tabpanel">
                    <div class="card-modern p-0 overflow-hidden shadow-sm">
                        <div class="p-4 border-bottom d-flex justify-content-between align-items-center bg-light">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Jurnal & Riwayat Presensi Mengajar Instruktur</h5>
                                <small class="text-muted">Setiap presensi mengajar akan tercatat dan otomatis dilaporkan ke Admin Akademi.</small>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Pertemuan & Tanggal</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Status Mengajar</th>
                                        <th>Waktu / Durasi</th>
                                        <th>Metode</th>
                                        <th>Jurnal Materi</th>
                                        <th class="text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($data_ajar)): ?>
                                        <?php foreach ($data_ajar as $da): ?>
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark"><?= e($da['nama_pertemuan']) ?></div>
                                                    <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= date('d M Y', strtotime($da['tanggal'])) ?></small>
                                                </td>
                                                <td>
                                                    <span class="fw-semibold text-primary"><?= e($da['nama_mapel']) ?></span>
                                                    <div><small class="text-muted"><?= e($da['kode_kelas']) ?></small></div>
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
                                                            <small class="text-warning fw-semibold"><i class="bi bi-record-circle me-1"></i>Sesi Masih Berlangsung</small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">
                                                        <?= e($da['metode'] ?? 'Tatap Muka') ?>
                                                    </span>
                                                </td>
                                                <td style="max-width: 250px;">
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
                                                            <button type="button" class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalPresensiDosen<?= $da['pertemuan_id'] ?>">
                                                                <i class="bi bi-pencil-square me-1"></i> Presensi
                                                            </button>
                                                        <?php else: ?>
                                                            <?php if (empty($da['waktu_selesai'])): ?>
                                                                <form action="<?= baseUrl() ?>/dosen/proses_absensi_dosen.php" method="POST" class="d-inline">
                                                                    <input type="hidden" name="aksi" value="checkout">
                                                                    <input type="hidden" name="pertemuan_id" value="<?= $da['pertemuan_id'] ?>">
                                                                    <input type="hidden" name="kelas_id" value="<?= $da['kelas_id'] ?>">
                                                                    <input type="hidden" name="redirect" value="daftar_hadir">
                                                                    <button type="submit" class="btn btn-sm btn-outline-danger fw-bold" onclick="return confirm('Selesaikan sesi mengajar pertemuan ini?')">
                                                                        <i class="bi bi-box-arrow-right me-1"></i> Selesai
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPresensiDosen<?= $da['pertemuan_id'] ?>" title="Edit Jurnal">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- MODAL PRESENSI DOSEN PER PERTEMUAN -->
                                            <div class="modal fade" id="modalPresensiDosen<?= $da['pertemuan_id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                        <form action="<?= baseUrl() ?>/dosen/proses_absensi_dosen.php" method="POST">
                                                            <input type="hidden" name="pertemuan_id" value="<?= $da['pertemuan_id'] ?>">
                                                            <input type="hidden" name="kelas_id" value="<?= $da['kelas_id'] ?>">
                                                            <input type="hidden" name="redirect" value="daftar_hadir">

                                                            <div class="modal-header border-bottom">
                                                                <div>
                                                                    <h5 class="modal-title fw-bold mb-0">Presensi Mengajar Instruktur</h5>
                                                                    <small class="text-muted"><?= e($da['nama_mapel']) ?> - <?= e($da['nama_pertemuan']) ?></small>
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
                                                                            <input class="form-check-input" type="checkbox" name="auto_buka_taruna" id="autoBuka<?= $da['pertemuan_id'] ?>" checked>
                                                                            <label class="form-check-label fw-semibold small" for="autoBuka<?= $da['pertemuan_id'] ?>">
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
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">
                                                <i class="bi bi-calendar-x fs-1 opacity-50 d-block mb-2"></i>
                                                Belum ada data pertemuan untuk kelas yang dipilih.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ============================================== -->
                <!-- TAB 2: REKAPITULASI KEHADIRAN TARUNA           -->
                <!-- ============================================== -->
                <div class="tab-pane fade" id="tab-taruna" role="tabpanel">
                    <div class="card-modern p-0 overflow-hidden shadow-sm">
                        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Rekapitulasi Kehadiran Taruna/i per Kelas</h5>
                                <small class="text-muted">Dosen dapat memantau akumulasi kehadiran dan mengubah status presensi taruna bila diperlukan.</small>
                            </div>
                            <div>
                                <span class="badge bg-primary px-3 py-2">Total Pertemuan Kelas: <?= count($pertemuan_kelas) ?></span>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">No</th>
                                        <th>Taruna</th>
                                        <th>NPM / Jurusan</th>
                                        <th class="text-center">Hadir</th>
                                        <th class="text-center">Izin</th>
                                        <th class="text-center">Sakit</th>
                                        <th class="text-center">Alpha</th>
                                        <th class="text-center">Persentase</th>
                                        <th class="text-end pe-4">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($taruna_rekap)): ?>
                                        <?php $no = 1; foreach ($taruna_rekap as $tr): ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-muted"><?= $no++ ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= e($tr['nama_lengkap']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?= e($tr['nit']) ?></span>
                                                    <small class="text-muted ms-1"><?= e($tr['jurusan']) ?></small>
                                                </td>
                                                <td class="text-center"><span class="badge bg-success-subtle text-success fw-bold px-2 py-1"><?= $tr['hadir'] ?></span></td>
                                                <td class="text-center"><span class="badge bg-warning-subtle text-warning-emphasis fw-bold px-2 py-1"><?= $tr['izin'] ?></span></td>
                                                <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis fw-bold px-2 py-1"><?= $tr['sakit'] ?></span></td>
                                                <td class="text-center"><span class="badge bg-danger-subtle text-danger fw-bold px-2 py-1"><?= $tr['alpha'] ?></span></td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                        <div class="progress flex-grow-1" style="height: 6px; width: 60px;">
                                                            <div class="progress-bar <?= $tr['persen'] >= 75 ? 'bg-success' : ($tr['persen'] >= 50 ? 'bg-warning' : 'bg-danger') ?>" style="width: <?= $tr['persen'] ?>%"></div>
                                                        </div>
                                                        <span class="fw-bold small"><?= $tr['persen'] ?>%</span>
                                                    </div>
                                                </td>
                                                <td class="text-end pe-4">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalDetailTaruna<?= $tr['taruna_id'] ?>">
                                                        <i class="bi bi-list-check me-1"></i> Rincian & Edit
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- MODAL RINCIAN & EDIT ABSENSI PER TARUNA -->
                                            <div class="modal fade" id="modalDetailTaruna<?= $tr['taruna_id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered modal-lg">
                                                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                        <div class="modal-header border-bottom">
                                                            <div>
                                                                <h5 class="modal-title fw-bold mb-0">Rincian Presensi: <?= e($tr['nama_lengkap']) ?></h5>
                                                                <small class="text-muted">NPM: <?= e($tr['nit']) ?> • Jurusan: <?= e($tr['jurusan']) ?></small>
                                                            </div>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body p-4">
                                                            <div class="table-responsive">
                                                                <table class="table table-bordered table-sm align-middle">
                                                                    <thead class="table-light">
                                                                        <tr>
                                                                            <th>Pertemuan</th>
                                                                            <th>Tanggal</th>
                                                                            <th class="text-center">Status Saat Ini</th>
                                                                            <th class="text-center">Waktu Absen</th>
                                                                            <th class="text-center">Ubah Status</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <?php foreach ($pertemuan_kelas as $ptm): 
                                                                            $p_id = $ptm['id'];
                                                                            $det = $tr['detail'][$p_id] ?? ['status' => 'Belum', 'waktu' => null];
                                                                        ?>
                                                                            <tr>
                                                                                <td class="fw-bold"><?= e($ptm['nama_pertemuan']) ?></td>
                                                                                <td><?= date('d M Y', strtotime($ptm['tanggal'])) ?></td>
                                                                                <td class="text-center">
                                                                                    <span class="badge <?= $det['status'] === 'Hadir' ? 'bg-success' : ($det['status'] === 'Izin' ? 'bg-warning text-dark' : ($det['status'] === 'Sakit' ? 'bg-info text-dark' : ($det['status'] === 'Alpha' ? 'bg-danger' : 'bg-secondary'))) ?>">
                                                                                        <?= e($det['status']) ?>
                                                                                    </span>
                                                                                </td>
                                                                                <td class="text-center small text-muted">
                                                                                    <?= $det['waktu'] ? date('H:i', strtotime($det['waktu'])) : '-' ?>
                                                                                </td>
                                                                                <td class="text-center">
                                                                                    <form action="<?= baseUrl() ?>/dosen/proses_ubah_absensi_taruna.php" method="POST" class="d-inline-flex gap-1 align-items-center">
                                                                                        <input type="hidden" name="pertemuan_id" value="<?= $p_id ?>">
                                                                                        <input type="hidden" name="taruna_id" value="<?= $tr['taruna_id'] ?>">
                                                                                        <input type="hidden" name="kelas_id" value="<?= $selected_kelas_id ?>">
                                                                                        <input type="hidden" name="redirect" value="daftar_hadir">
                                                                                        
                                                                                        <select name="status" class="form-select form-select-sm" style="width: auto;">
                                                                                            <option value="Hadir" <?= $det['status'] === 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                                                                                            <option value="Izin" <?= $det['status'] === 'Izin' ? 'selected' : '' ?>>Izin</option>
                                                                                            <option value="Sakit" <?= $det['status'] === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                                                                                            <option value="Alpha" <?= $det['status'] === 'Alpha' ? 'selected' : '' ?>>Alpha</option>
                                                                                        </select>
                                                                                        <button type="submit" class="btn btn-sm btn-primary py-0 px-2" title="Simpan perubahan status">
                                                                                            <i class="bi bi-check-lg"></i>
                                                                                        </button>
                                                                                    </form>
                                                                                </td>
                                                                            </tr>
                                                                        <?php endforeach; ?>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-top">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-5 text-muted">
                                                <i class="bi bi-people fs-1 opacity-50 d-block mb-2"></i>
                                                Belum ada data taruna terdaftar di kelas ini.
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

