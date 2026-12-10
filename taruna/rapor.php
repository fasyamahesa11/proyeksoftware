<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$user_id = (int)$_SESSION['user_id'];

// 1. Ambil Identitas Taruna (Nama, NPM, Jurusan, Angkatan)
$stmt = mysqli_prepare($koneksi,
    "SELECT t.id, t.nit, t.jurusan, t.angkatan, u.nama_lengkap
     FROM taruna t
     JOIN users u ON u.id = t.user_id
     WHERE t.user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$taruna_id      = (int)($taruna['id'] ?? 0);
$nama_taruna    = $taruna['nama_lengkap'] ?? ($_SESSION['nama_lengkap'] ?? '-');
$npm            = $taruna['nit'] ?? '-';
$jurusan_taruna = $taruna['jurusan'] ?? 'AVSEC';
$angkatan       = $taruna['angkatan'] ?? '-';

// 2. Ambil Tahun Ajaran Aktif
$q_ta = mysqli_query($koneksi, "SELECT id, tahun, semester FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1");
$ta = $q_ta ? mysqli_fetch_assoc($q_ta) : null;
$ta_id    = (int)($ta['id'] ?? 0);
$ta_tahun = $ta['tahun'] ?? '-';                    
$ta_sem   = $ta['semester'] ?? '-';

// Helper konversi Grade standar perkuliahan: A (>=85), B (>=70), C (>=60), D (>=50), E (<50)
function konversiGradeRapor($nilai_akhir) {
    if ($nilai_akhir >= 85) {
        return ['grade' => 'A', 'huruf' => 'Sangat Baik', 'badge' => 'bg-success', 'bobot' => 4.0];
    } elseif ($nilai_akhir >= 70) {
        return ['grade' => 'B', 'huruf' => 'Baik', 'badge' => 'bg-primary', 'bobot' => 3.0];
    } elseif ($nilai_akhir >= 60) {
        return ['grade' => 'C', 'huruf' => 'Cukup', 'badge' => 'bg-warning text-dark', 'bobot' => 2.0];
    } elseif ($nilai_akhir >= 50) {
        return ['grade' => 'D', 'huruf' => 'Kurang', 'badge' => 'bg-orange text-white', 'bobot' => 1.0];
    }
    return ['grade' => 'E', 'huruf' => 'Tidak Lulus', 'badge' => 'bg-danger', 'bobot' => 0.0];
}

// 3. Query semua Mata Pelajaran pada Tahun Ajaran Aktif + rata-rata tugas & kuis per kelas_id
$semua_mapel   = [];
$mapel_umum    = [];
$mapel_jurusan = [];

if ($taruna_id > 0) {
    $sql = "SELECT k.id AS kelas_id, k.kode_kelas,
                   mp.id AS mapel_id, mp.kode_mapel, mp.nama_mapel, mp.jurusan,
                   u.nama_lengkap AS nama_dosen,
                   COALESCE(tgs.rata_tugas, 0) AS rata_tugas,
                   COALESCE(tgs.jml_tugas, 0) AS jml_tugas,
                   COALESCE(ks.rata_kuis, 0) AS rata_kuis,
                   COALESCE(ks.jml_kuis, 0) AS jml_kuis
            FROM kelas k
            JOIN mata_pelajaran mp ON mp.id = k.mapel_id
            JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
            LEFT JOIN dosen d ON d.id = k.dosen_id
            LEFT JOIN users u ON u.id = d.user_id
            LEFT JOIN (
                SELECT t.kelas_id, AVG(pt.nilai) AS rata_tugas, COUNT(pt.id) AS jml_tugas
                FROM pengumpulan_tugas pt
                JOIN tugas t ON t.id = pt.tugas_id
                WHERE pt.taruna_id = ? AND pt.nilai IS NOT NULL
                GROUP BY t.kelas_id
            ) tgs ON tgs.kelas_id = k.id
            LEFT JOIN (
                SELECT ku.kelas_id, AVG(kj.skor) AS rata_kuis, COUNT(kj.id) AS jml_kuis
                FROM kuis_jawaban kj
                JOIN kuis ku ON ku.id = kj.kuis_id
                WHERE kj.taruna_id = ?
                GROUP BY ku.kelas_id
            ) ks ON ks.kelas_id = k.id
            WHERE ta.status = 'aktif'
              AND (mp.jurusan = 'Semua' OR mp.jurusan = ?)
            ORDER BY mp.kode_mapel ASC, mp.nama_mapel ASC";

    $stmt_m = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt_m, "iis", $taruna_id, $taruna_id, $jurusan_taruna);
    mysqli_stmt_execute($stmt_m);
    $res_mapel = mysqli_stmt_get_result($stmt_m);

    // Prepared statement untuk kehadiran per mapel/kelas
    $stmt_hadir = mysqli_prepare($koneksi,
        "SELECT COUNT(*) AS total
         FROM absensi a
         JOIN pertemuan p ON p.id = a.pertemuan_id
         WHERE a.taruna_id = ?
           AND p.mapel_id = ?
           AND (p.kelas_id IS NULL OR p.kelas_id = 0 OR p.kelas_id = ?)
           AND a.status = 'Hadir'"
    );

    while ($row = mysqli_fetch_assoc($res_mapel)) {
        $kid = (int)$row['kelas_id'];
        $mid = (int)$row['mapel_id'];

        $jml_tugas  = (int)$row['jml_tugas'];
        $jml_kuis   = (int)$row['jml_kuis'];
        $rata_tugas = ($jml_tugas > 0) ? round((float)$row['rata_tugas'], 2) : 0.0;
        $rata_kuis  = ($jml_kuis > 0) ? round((float)$row['rata_kuis'], 2) : 0.0;
        $is_kosong  = ($jml_tugas === 0 && $jml_kuis === 0);

        // Hitung kehadiran per mapel
        mysqli_stmt_bind_param($stmt_hadir, "iii", $taruna_id, $mid, $kid);
        mysqli_stmt_execute($stmt_hadir);
        $r_h = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_hadir));
        $hadir_mapel = (int)($r_h['total'] ?? 0);

        if ($is_kosong) {
            $nilai_akhir = null;
            $grade       = '-';
            $nilai_huruf = '-';
            $badge       = 'bg-secondary';
            $bobot       = 0.0;
        } else {
            // Nilai Akhir = (Rata Tugas * 40%) + (Rata Kuis * 60%)
            $nilai_akhir = round(($rata_tugas * 0.40) + ($rata_kuis * 0.60), 2);
            $konv        = konversiGradeRapor($nilai_akhir);
            $grade       = $konv['grade'];
            $nilai_huruf = $konv['huruf'];
            $badge       = $konv['badge'];
            $bobot       = $konv['bobot'];
        }

        $row['sks']         = isset($row['sks']) && (int)$row['sks'] > 0 ? (int)$row['sks'] : 2;
        $row['jml_tugas']   = $jml_tugas;
        $row['jml_kuis']    = $jml_kuis;
        $row['rata_tugas']  = $rata_tugas;
        $row['rata_kuis']   = $rata_kuis;
        $row['hadir']       = $hadir_mapel;
        $row['is_kosong']   = $is_kosong;
        $row['nilai_akhir'] = $nilai_akhir;
        $row['nilai_huruf'] = $nilai_huruf;
        $row['grade']       = $grade;
        $row['badge']       = $badge;
        $row['bobot']       = $bobot;

        $semua_mapel[] = $row;
        if (($row['jurusan'] ?? 'Semua') === 'Semua') {
            $mapel_umum[] = $row;
        } else {
            $mapel_jurusan[] = $row;
        }
    }

    mysqli_stmt_close($stmt_hadir);
    mysqli_stmt_close($stmt_m);
}

// Statistik ringkasan layar (global)
$q_tugas_g = mysqli_query($koneksi, "SELECT AVG(nilai) AS rata FROM pengumpulan_tugas WHERE taruna_id = $taruna_id AND nilai IS NOT NULL");
$r_tugas_g = $q_tugas_g ? mysqli_fetch_assoc($q_tugas_g) : null;
$global_rata_tugas = ($r_tugas_g && $r_tugas_g['rata'] !== null) ? round((float)$r_tugas_g['rata'], 1) : 0;

$q_kuis_g = mysqli_query($koneksi, "SELECT AVG(skor) AS rata FROM kuis_jawaban WHERE taruna_id = $taruna_id");
$r_kuis_g = $q_kuis_g ? mysqli_fetch_assoc($q_kuis_g) : null;
$global_rata_kuis = ($r_kuis_g && $r_kuis_g['rata'] !== null) ? round((float)$r_kuis_g['rata'], 1) : 0;

$q_hadir_g = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM absensi WHERE taruna_id = $taruna_id AND status = 'Hadir'");
$total_hadir = (int)(($q_hadir_g ? mysqli_fetch_assoc($q_hadir_g)['total'] : 0) ?? 0);

$q_absen_g = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM absensi WHERE taruna_id = $taruna_id");
$total_absen = (int)(($q_absen_g ? mysqli_fetch_assoc($q_absen_g)['total'] : 0) ?? 0);
$persen_hadir = ($total_absen > 0) ? round(($total_hadir / $total_absen) * 100) : 0;

// Format tanggal cetak Indonesia
$bulan_indo = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$tanggal_cetak = date('d') . ' ' . ($bulan_indo[(int)date('n')] ?? date('F')) . ' ' . date('Y');

$page_title  = 'Rapor Saya';
$menu_active = 'rapor';
$branding    = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>

<style>
    /* =========================================
       TAMPILAN LAYAR (NORMAL WEB VIEW)
       ========================================= */
    .rapor-header {
        background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
        border-radius: 20px;
        padding: 28px 32px;
        box-shadow: 0 15px 30px -10px rgba(37, 99, 235, 0.35);
        margin-bottom: 24px;
        color: #ffffff;
    }

    .stat-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 22px 20px;
        text-align: center;
        height: 100%;
        box-shadow: 0 4px 16px -4px rgba(0, 0, 0, 0.04);
        transition: all 0.25s ease;
    }

    .stat-box:hover {
        transform: translateY(-4px);
        border-color: #bfdbfe;
    }

    .stat-icon-wrapper {
        width: 54px;
        height: 54px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        font-size: 1.5rem;
    }

    .bg-soft-primary { background: #eff6ff; color: #2563eb; }
    .bg-soft-success { background: #ecfdf5; color: #10b981; }
    .bg-soft-warning { background: #fffbeb; color: #f59e0b; }
    .bg-orange       { background-color: #ea580c !important; }

    .card-rapor {
        border-radius: 20px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 10px 25px -10px rgba(0, 0, 0, 0.05);
        padding: 28px;
        background: #ffffff;
    }

    .card-rapor:hover {
        transform: none !important;
    }

    .table-rapor th {
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.6px;
        background: #f8fafc;
        border-bottom: 2px solid #e2e8f0;
        padding: 14px 12px;
    }

    .table-rapor td {
        vertical-align: middle;
        padding: 14px 12px;
        border-bottom: 1px solid #f1f5f9;
    }

    /* Sembunyikan format cetak KHS di layar */
    .print-only-khs {
        display: none;
    }

    /* =========================================
       TAMPILAN CETAK (@media print - KHS RESMI)
       ========================================= */
    @page {
        size: A4 portrait;
        margin: 2cm;
    }

    @media print {
        .app-sidebar,
        .app-navbar,
        .sidebar-overlay,
        .screen-only,
        .no-print,
        .d-print-none {
            display: none !important;
        }

        html,
        body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            font-family: 'Times New Roman', Times, serif !important;
            font-size: 12pt !important;
        }

        .app-wrapper,
        .app-main,
        .app-content {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background: #ffffff !important;
        }

        .print-only-khs {
            display: block !important;
            font-family: 'Times New Roman', Times, serif !important;
            font-size: 12pt !important;
            color: #000000 !important;
        }

        .khs-kop {
            display: flex;
            align-items: center;
            gap: 16px;
            padding-bottom: 12px;
            border-bottom: 3px solid #000000;
            margin-bottom: 16px;
        }

        .khs-kop img {
            width: 68px;
            height: 68px;
            object-fit: contain;
        }

        .khs-kop-text {
            flex: 1;
            text-align: center;
        }

        .khs-kop-text h2 {
            margin: 0;
            font-family: 'Times New Roman', Times, serif !important;
            font-size: 16pt;
            font-weight: bold;
            color: #000000 !important;
        }

        .khs-kop-text p {
            margin: 2px 0 0;
            font-size: 10.5pt;
            color: #000000 !important;
        }

        .khs-judul {
            text-align: center;
            margin: 14px 0 18px;
        }

        .khs-judul h3 {
            margin: 0;
            font-family: 'Times New Roman', Times, serif !important;
            font-size: 13.5pt;
            font-weight: bold;
            text-decoration: underline;
            color: #000000 !important;
        }

        .khs-identitas {
            width: 100%;
            margin-bottom: 18px;
            font-size: 11.5pt;
        }

        .khs-identitas td {
            padding: 3px 6px;
            vertical-align: top;
        }

        .khs-section-heading {
            font-weight: bold;
            font-size: 11.5pt;
            text-transform: uppercase;
            margin: 14px 0 6px;
            color: #000000 !important;
        }

        .khs-print-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 11pt;
        }

        .khs-print-table th,
        .khs-print-table td {
            border: 1px solid #000000;
            padding: 6px 8px;
            color: #000000 !important;
            vertical-align: middle;
        }

        .khs-print-table thead th {
            background: #eeeeee !important;
            text-align: center;
            font-weight: bold;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .khs-print-section,
        .khs-print-table tr,
        .khs-ttd-wrapper {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .khs-ttd-wrapper {
            display: flex;
            justify-content: space-between;
            margin-top: 28px;
            font-size: 11.5pt;
        }

        .khs-ttd-col {
            width: 45%;
        }

        .khs-ttd-space {
            margin-top: 60px;
            font-weight: bold;
            text-decoration: underline;
        }
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">

            <!-- ========================================================= -->
            <!-- 1. TAMPILAN LAYAR (NORMAL) - HILANG SAAT PRINT            -->
            <!-- ========================================================= -->
            <div class="screen-only d-print-none">

                <!-- Header -->
                <div class="rapor-header animate-in">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h2 class="fw-bold mb-1 text-white">Kartu Hasil Studi (KHS)</h2>
                            <div class="d-flex flex-wrap align-items-center gap-3 small" style="opacity: 0.92;">
                                <span><i class="bi bi-person-badge me-1"></i> <?= e($nama_taruna) ?> (<strong><?= e($npm) ?></strong>)</span>
                                <span>|</span>
                                <span><i class="bi bi-mortarboard me-1"></i> <?= e($jurusan_taruna) ?></span>
                                <span>|</span>
                                <span><i class="bi bi-calendar-check me-1"></i> Tahun Ajaran Aktif: <strong><?= e($ta_tahun) ?> (<?= e($ta_sem) ?>)</strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Statistik Global -->
                <div class="row g-3 mb-4 animate-in animate-delay-1">
                    <div class="col-md-4">
                        <div class="stat-box">
                            <div class="stat-icon-wrapper bg-soft-primary">
                                <i class="bi bi-clipboard-check"></i>
                            </div>
                            <div class="text-muted small fw-bold text-uppercase mb-1">Rata-rata Tugas</div>
                            <h2 class="fw-bold text-primary mb-0"><?= $global_rata_tugas ?></h2>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-box">
                            <div class="stat-icon-wrapper bg-soft-success">
                                <i class="bi bi-patch-question"></i>
                            </div>
                            <div class="text-muted small fw-bold text-uppercase mb-1">Rata-rata Kuis</div>
                            <h2 class="fw-bold text-success mb-0"><?= $global_rata_kuis ?></h2>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-box">
                            <div class="stat-icon-wrapper bg-soft-warning">
                                <i class="bi bi-calendar-check"></i>
                            </div>
                            <div class="text-muted small fw-bold text-uppercase mb-1">Persentase Kehadiran</div>
                            <h2 class="fw-bold text-warning mb-0"><?= $persen_hadir ?>%</h2>
                            <small class="text-muted"><?= $total_hadir ?> dari <?= $total_absen ?> Sesi</small>
                        </div>
                    </div>
                </div>

                <!-- Tabel Nilai Normal -->
                <div class="card-modern card-rapor animate-in animate-delay-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="bg-soft-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                <i class="bi bi-journal-bookmark-fill text-primary fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-dark">Kartu Hasil Studi (KHS)</h5>
                                <small class="text-muted">Tahun Ajaran Aktif: <?= e($ta_tahun) ?> (<?= e($ta_sem) ?>)</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary fw-bold px-3" onclick="window.print()">
                            <i class="bi bi-printer-fill me-1"></i> Cetak KHS (PDF)
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-rapor table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 50px;">No</th>
                                    <th style="width: 120px;">Kode MK</th>
                                    <th>Mata Kuliah</th>
                                    <th class="text-center">Rata Tugas</th>
                                    <th class="text-center">Rata Kuis</th>
                                    <th class="text-center">Kehadiran</th>
                                    <th class="text-center">Nilai Akhir</th>
                                    <th class="text-center">Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($semua_mapel)): ?>
                                    <?php $no = 1; foreach ($semua_mapel as $m): ?>
                                        <tr>
                                            <td class="text-center text-muted fw-semibold"><?= $no++ ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= e($m['kode_mapel'] ?: $m['kode_kelas']) ?></span>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= e($m['nama_mapel']) ?></div>
                                                <small class="text-muted">
                                                    <?= e($m['nama_dosen'] ?: '-') ?> &bull;
                                                    <span class="text-primary"><?= $m['jurusan'] === 'Semua' ? 'Umum' : e($m['jurusan']) ?></span>
                                                </small>
                                            </td>
                                            <td class="text-center fw-semibold text-dark">
                                                <?= $m['is_kosong'] ? '-' : ($m['jml_tugas'] > 0 ? number_format($m['rata_tugas'], 1) : '0') ?>
                                            </td>
                                            <td class="text-center fw-semibold text-dark">
                                                <?= $m['is_kosong'] ? '-' : ($m['jml_kuis'] > 0 ? number_format($m['rata_kuis'], 1) : '0') ?>
                                            </td>
                                            <td class="text-center text-muted fw-semibold">
                                                <?= $m['hadir'] ?> <small>Sesi</small>
                                            </td>
                                            <td class="text-center fw-bold text-dark">
                                                <?= $m['is_kosong'] ? '-' : number_format($m['nilai_akhir'], 2) ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge <?= $m['badge'] ?> fs-6 px-3 py-1"><?= e($m['grade']) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block opacity-50 mb-2"></i>
                                            Belum ada mata pelajaran aktif untuk jurusan Anda di tahun ajaran ini.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 pt-3 border-top d-flex flex-wrap justify-content-between gap-2 small text-muted">
                        <span>Bobot Penilaian: Tugas 40% + Kuis 60%</span>
                        <span>Skala Grade: A (&ge;85) | B (70-84) | C (60-69) | D (50-59) | E (&lt;50)</span>
                    </div>
                </div>

            </div>

            <!-- ========================================================= -->
            <!-- 2. TAMPILAN KHUSUS CETAK (@media print)                   -->
            <!-- ========================================================= -->
            <div class="print-only-khs">

                <!-- KOP SURAT -->
                <div class="khs-kop">
                    <img src="<?= baseUrl() ?>/assets/img/<?= e($branding['logo']) ?>" alt="Logo MAA" onerror="this.style.display='none'">
                    <div class="khs-kop-text">
                        <h2>MULIA ANGKASA AKADEMI</h2>
                        <p>Cirebon, Jawa Barat</p>
                        <p><?= e($branding['kontak']['alamat'] ?? 'Jl. Kesambi Raya NO92 B Kota Cirebon, Jawa Barat') ?> &bull; Telp: <?= e($branding['kontak']['telepon'] ?? '-') ?></p>
                    </div>
                    <div style="width: 68px;"></div>
                </div>

                <div class="khs-judul">
                    <h3>KARTU HASIL STUDI (KHS)</h3>
                </div>

                <!-- IDENTITAS MAHASISWA -->
                <table class="khs-identitas">
                    <tr>
                        <td style="width: 50%; padding-left: 0;">
                            <table style="width: 100%;">
                                <tr>
                                    <td style="width: 95px; font-weight: bold;">Nama</td>
                                    <td style="width: 12px;">:</td>
                                    <td><?= e($nama_taruna) ?></td>
                                </tr>
                                <tr>
                                    <td style="font-weight: bold;">NPM</td>
                                    <td>:</td>
                                    <td><?= e($npm) ?></td>
                                </tr>
                                <tr>
                                    <td style="font-weight: bold;">Jurusan</td>
                                    <td>:</td>
                                    <td><?= e($jurusan_taruna) ?></td>
                                </tr>
                            </table>
                        </td>
                        <td style="width: 50%; padding-right: 0;">
                            <table style="width: 100%;">
                                <tr>
                                    <td style="width: 125px; font-weight: bold;">Angkatan</td>
                                    <td style="width: 12px;">:</td>
                                    <td><?= e($angkatan) ?></td>
                                </tr>
                                <tr>
                                    <td style="font-weight: bold;">Semester</td>
                                    <td>:</td>
                                    <td><?= e($ta_sem) ?></td>
                                </tr>
                                <tr>
                                    <td style="font-weight: bold;">Tahun Ajaran</td>
                                    <td>:</td>
                                    <td><?= e($ta_tahun) ?></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <!-- TABEL 1: MATA KULIAH UMUM -->
                <div class="khs-print-section">
                    <div class="khs-section-heading">1. Mata Kuliah Umum</div>
                    <table class="khs-print-table">
                        <thead>
                            <tr>
                                <th style="width: 38px;">No</th>
                                <th style="width: 100px;">Kode MK</th>
                                <th>Mata Kuliah</th>
                                <th style="width: 48px;">SKS</th>
                                <th style="width: 110px;">Nilai Huruf</th>
                                <th style="width: 90px;">Nilai Angka</th>
                                <th style="width: 60px;">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($mapel_umum)): ?>
                                <?php $no_u = 1; foreach ($mapel_umum as $m): ?>
                                    <tr>
                                        <td style="text-align: center;"><?= $no_u++ ?></td>
                                        <td style="text-align: center;"><?= e($m['kode_mapel'] ?: $m['kode_kelas']) ?></td>
                                        <td><?= e($m['nama_mapel']) ?></td>
                                        <td style="text-align: center;"><?= (int)$m['sks'] ?></td>
                                        <td style="text-align: center;"><?= e($m['nilai_huruf']) ?></td>
                                        <td style="text-align: center;"><?= $m['is_kosong'] ? '-' : number_format($m['nilai_akhir'], 2) ?></td>
                                        <td style="text-align: center; font-weight: bold;"><?= e($m['grade']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">Tidak ada mata kuliah umum pada tahun ajaran aktif.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- TABEL 2: MATA KULIAH JURUSAN -->
                <div class="khs-print-section">
                    <div class="khs-section-heading">2. Mata Kuliah Jurusan (<?= e($jurusan_taruna) ?>)</div>
                    <table class="khs-print-table">
                        <thead>
                            <tr>
                                <th style="width: 38px;">No</th>
                                <th style="width: 100px;">Kode MK</th>
                                <th>Mata Kuliah</th>
                                <th style="width: 48px;">SKS</th>
                                <th style="width: 110px;">Nilai Huruf</th>
                                <th style="width: 90px;">Nilai Angka</th>
                                <th style="width: 60px;">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($mapel_jurusan)): ?>
                                <?php $no_j = 1; foreach ($mapel_jurusan as $m): ?>
                                    <tr>
                                        <td style="text-align: center;"><?= $no_j++ ?></td>
                                        <td style="text-align: center;"><?= e($m['kode_mapel'] ?: $m['kode_kelas']) ?></td>
                                        <td><?= e($m['nama_mapel']) ?></td>
                                        <td style="text-align: center;"><?= (int)$m['sks'] ?></td>
                                        <td style="text-align: center;"><?= e($m['nilai_huruf']) ?></td>
                                        <td style="text-align: center;"><?= $m['is_kosong'] ? '-' : number_format($m['nilai_akhir'], 2) ?></td>
                                        <td style="text-align: center; font-weight: bold;"><?= e($m['grade']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">Tidak ada mata kuliah jurusan <?= e($jurusan_taruna) ?> pada tahun ajaran aktif.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER TANDA TANGAN -->
                <div class="khs-ttd-wrapper">
                    <div class="khs-ttd-col">
                        <div>Cirebon, <?= e($tanggal_cetak) ?></div>
                        <div>Ketua Yayasan,</div>
                        <div class="khs-ttd-space">Hevy Febriyansyah, S.E., M.M.</div>
                    </div>
                    <div class="khs-ttd-col">
                        <div>&nbsp;</div>
                        <div>Dosen Pembimbing Akademik,</div>
                        <div class="khs-ttd-space">Dr. Indra Surya Permana, MM., M.Kom.</div>
                    </div>
                </div>

            </div>

        </main>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
