<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
if ($kelas_id <= 0) { header("Location: dashboard.php"); exit; }

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, 
    "SELECT k.id, k.kode_kelas, mp.nama_mapel, mp.deskripsi, mp.id AS mapel_id
     FROM kelas k
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id
     JOIN dosen d ON d.id = k.dosen_id
     WHERE k.id = ? AND d.user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ii", $kelas_id, $user_id);
mysqli_stmt_execute($stmt);
$mapel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mapel) { $_SESSION['error'] = "Akses ditolak."; header("Location: dashboard.php"); exit; }

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pertemuan WHERE mapel_id = ? ORDER BY id ASC"); 
mysqli_stmt_bind_param($stmt, "i", $mapel['mapel_id']);
mysqli_stmt_execute($stmt);
$list_pertemuan = mysqli_stmt_get_result($stmt);

$page_title  = 'Ruang Kelas';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>

<style>
    .class-hero { background: <?= getMapelColor($mapel['id']) ?>; color: #ffffff; border-radius: 20px; padding: 32px; position: relative; overflow: hidden; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.2); margin-bottom: 24px; }
    .class-hero::before { content: ''; position: absolute; top: -50%; right: -10%; width: 300px; height: 300px; background: rgba(255,255,255,.1); border-radius: 50%; }
    .accordion-item { border: 1px solid #e2e8f0 !important; border-radius: 16px !important; overflow: hidden; background: #fff; box-shadow: 0 2px 10px -2px rgba(0,0,0,0.03) !important; transition: all 0.2s ease; margin-bottom: 16px; }
    .accordion-header-custom { display: flex; align-items: center; justify-content: space-between; padding: 16px 24px; background: #fff; border-bottom: 1px solid transparent; }
    .accordion-title { flex-grow: 1; cursor: pointer; display: flex; align-items: center; gap: 12px; }
    .accordion-title::after { content: '\F282'; font-family: 'bootstrap-icons'; margin-left: auto; transition: transform 0.3s; font-size: 1.2rem; color: #64748b; }
    .accordion-title[aria-expanded="true"]::after { transform: rotate(180deg); }
    .nav-pills .nav-link { color: #64748b; font-weight: 600; font-size: 0.85rem; border-radius: 10px; padding: 8px 18px; transition: all 0.2s; }
    .nav-pills .nav-link:hover { background: #f1f5f9; color: var(--primary); }
    .nav-pills .nav-link.active { background: var(--primary); color: #fff; box-shadow: 0 4px 10px -2px rgba(37, 99, 235, 0.4); }
    .content-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; align-items: center; justify-content: space-between; gap: 16px; transition: all 0.2s; }
    .content-card:hover { background: #fff; border-color: #bfdbfe; box-shadow: 0 4px 12px -2px rgba(0,0,0,0.05); }
    .content-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
    .content-icon.materi { background: #eff6ff; color: #2563eb; }
    .content-icon.tugas  { background: #f0fdf4; color: #16a34a; }
    
    /* CSS Tombol Pilihan Aktivitas */
    .aktivitas-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 24px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        background: #fff;
        cursor: pointer;
        transition: all 0.2s;
        height: 100%;
        width: 100%;
    }
    .aktivitas-btn:hover { border-color: var(--primary); background: #f8fafc; }
    .aktivitas-btn.selected { border-color: var(--primary); background: #eff6ff; }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="breadcrumb-modern mb-3 animate-in">
                <a href="dashboard.php" class="text-decoration-none text-muted">Dashboard</a>
                <span class="sep mx-2">/</span>
                <span class="text-dark fw-bold"><?= e($mapel['nama_mapel']) ?></span>
            </div>

            <div class="class-hero animate-in">
                <div style="position: relative; z-index: 1;">
                    <span class="badge bg-white fw-bold mb-3 px-3 py-2" style="font-size: 0.85rem; color: <?= explode(' ', getMapelColor($mapel['id']))[1] ?>;">
                        <?= e($mapel['kode_kelas']) ?>
                    </span>
                    <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 8px; color: #ffffff;"><?= e($mapel['nama_mapel']) ?></h1>
                    <p style="font-size: 1.05rem; opacity: 0.9; margin-bottom: 0; color: #ffffff;">
                        <i class="bi bi-tag-fill me-1"></i> Kelas ID: <?= $mapel['id'] ?>
                    </p>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="accordion animate-in animate-delay-1" id="accordionPertemuan">
                <?php if (mysqli_num_rows($list_pertemuan) > 0): ?>
                    <?php $no = 1; while ($p = mysqli_fetch_assoc($list_pertemuan)): ?>
                        <div class="accordion-item" id="pertemuan-<?= $p['id'] ?>">
                            <div class="accordion-header-custom">
                                <div class="accordion-title" data-bs-toggle="collapse" data-bs-target="#collapsePertemuan<?= $p['id'] ?>" aria-expanded="<?= $no == 1 ? 'true' : 'false' ?>">
                                    <div>
                                        <div style="font-size: 1.05rem; font-weight: 700; color: #0f172a;"><?= e($p['nama_pertemuan']) ?></div>
                                        <small class="text-muted fw-normal" style="font-size: 0.8rem;"><i class="bi bi-calendar-event me-1"></i> <?= date('d F Y', strtotime($p['tanggal'])) ?></small>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 ms-3 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#modalPilihAktivitas<?= $p['id'] ?>">
                                        <i class="bi bi-plus-lg"></i> Aktivitas
                                    </button>
                                    <a href="edit_pertemuan.php?id=<?= $p['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="hapus_pertemuan.php?id=<?= $p['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a>
                                </div>
                            </div>

                            <div id="collapsePertemuan<?= $p['id'] ?>" class="accordion-collapse collapse <?= $no == 1 ? 'show' : '' ?>" data-bs-parent="#accordionPertemuan">
                                <div class="accordion-body bg-white p-4">
                                    
                                    <!-- ================= KARTU PRESENSI MENGAJAR DOSEN ================= -->
                                    <?php
                                    $q_presensi_dosen = mysqli_query($koneksi, "SELECT * FROM absensi_dosen WHERE pertemuan_id = {$p['id']} AND dosen_id = (SELECT id FROM dosen WHERE user_id = $user_id LIMIT 1) LIMIT 1");
                                    $presensi_dosen = mysqli_fetch_assoc($q_presensi_dosen);
                                    ?>
                                    <div class="card p-3 mb-4 rounded-3 <?= $presensi_dosen ? 'bg-success-subtle border-success' : 'bg-light border' ?>" style="border-left: 5px solid <?= $presensi_dosen ? '#10b981' : '#3b82f6' ?> !important;">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                            <div class="d-flex align-items-start gap-3">
                                                <div style="width: 44px; height: 44px; border-radius: 12px; background: <?= $presensi_dosen ? '#10b981' : '#3b82f6' ?>; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0;">
                                                    <i class="bi <?= $presensi_dosen ? 'bi-person-check-fill' : 'bi-person-badge' ?>"></i>
                                                </div>
                                                <div>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <h6 class="fw-bold mb-0 text-dark">Presensi Mengajar Instruktur:</h6>
                                                        <?php if ($presensi_dosen): ?>
                                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i><?= e($presensi_dosen['status']) ?> (<?= e($presensi_dosen['metode']) ?>)</span>
                                                            <span class="badge bg-light text-dark border"><i class="bi bi-clock me-1"></i>Masuk: <?= date('H:i', strtotime($presensi_dosen['waktu_masuk'])) ?></span>
                                                            <?php if (!empty($presensi_dosen['waktu_selesai'])): ?>
                                                                <span class="badge bg-light text-dark border">Selesai: <?= date('H:i', strtotime($presensi_dosen['waktu_selesai'])) ?></span>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning text-dark"><i class="bi bi-broadcast me-1"></i>Sesi Sedang Berlangsung</span>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary"><i class="bi bi-clock me-1"></i>Belum Presensi</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if ($presensi_dosen && !empty($presensi_dosen['materi_disampaikan'])): ?>
                                                        <div class="small text-muted mt-2">
                                                            <strong>Jurnal Pembahasan:</strong> <?= e($presensi_dosen['materi_disampaikan']) ?>
                                                        </div>
                                                    <?php elseif (!$presensi_dosen): ?>
                                                        <small class="text-muted d-block mt-1">Silakan lakukan presensi mengajar dan masukkan jurnal topik ajar pertemuan ini.</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="d-flex gap-2 align-items-center">
                                                <?php if (!$presensi_dosen): ?>
                                                    <button type="button" class="btn btn-sm btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalPresensiDosen<?= $p['id'] ?>">
                                                        <i class="bi bi-pencil-square me-1"></i> Presensi Mengajar
                                                    </button>
                                                <?php else: ?>
                                                    <?php if (empty($presensi_dosen['waktu_selesai'])): ?>
                                                        <form action="proses_absensi_dosen.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="aksi" value="checkout">
                                                            <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                                                            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-bold" onclick="return confirm('Selesaikan sesi mengajar pertemuan ini?')">
                                                                <i class="bi bi-box-arrow-right me-1"></i> Selesai
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPresensiDosen<?= $p['id'] ?>" title="Edit Jurnal">
                                                        <i class="bi bi-pencil me-1"></i> Edit Jurnal
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <?php $ada_aktivitas = ($p['ada_materi'] || $p['ada_tugas'] || $p['ada_kuis'] || $p['ada_absensi'] || $p['ada_forum']); ?>
                                    
                                    <?php if (!$ada_aktivitas): ?>
                                        <div class="text-center py-4 text-muted border rounded-3" style="background: #f8fafc;">
                                            <i class="bi bi-inbox fs-1 opacity-50 mb-3 d-block"></i>
                                            <h6 class="fw-bold">Belum ada aktivitas</h6>
                                            <p class="small mb-0">Klik "Tambah Aktivitas" untuk membuat Materi, Tugas, atau Daftar Hadir.</p>
                                        </div>
                                    <?php else: ?>
                                        <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                                            <?php if ($p['ada_materi']): ?>
                                                <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#materi-<?= $p['id'] ?>">Materi</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_tugas']): ?>
                                                <li class="nav-item"><button class="nav-link <?= !$p['ada_materi'] ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tugas-<?= $p['id'] ?>">Tugas</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_absensi']): ?>
                                                <li class="nav-item"><button class="nav-link <?= (!$p['ada_materi'] && !$p['ada_tugas']) ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#absensi-<?= $p['id'] ?>">Daftar Hadir</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_kuis']): ?>
                                                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#kuis-<?= $p['id'] ?>">Kuis</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_forum']): ?>
                                                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#forum-<?= $p['id'] ?>">Forum</button></li>
                                            <?php endif; ?>
                                        </ul>

                                        <div class="tab-content">
                                            <!-- TAB MATERI -->
                                            <?php if ($p['ada_materi']): ?>
                                            <div class="tab-pane fade show active" id="materi-<?= $p['id'] ?>">
                                                <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalUploadMateri<?= $p['id'] ?>"><i class="bi bi-upload me-1"></i> Upload Materi</button>
                                                <?php $q_mat = mysqli_query($koneksi, "SELECT * FROM materi WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id} ORDER BY created_at DESC"); if (mysqli_num_rows($q_mat) > 0): while($m = mysqli_fetch_assoc($q_mat)): ?>
                                                    <div class="content-card mb-2"><div class="d-flex align-items-center gap-3"><div class="content-icon materi"><i class="bi bi-file-earmark-pdf"></i></div><div><div class="fw-bold text-dark"><?= e($m['judul']) ?></div><small class="text-muted"><?= e($m['deskripsi']) ?></small></div></div><div class="d-flex gap-2"><a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a><a href="hapus_konten.php?tipe=materi&id=<?= $m['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a></div></div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-0'>Belum ada materi.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB TUGAS -->
                                            <?php if ($p['ada_tugas']): ?>
                                            <div class="tab-pane fade <?= !$p['ada_materi'] ? 'show active' : '' ?>" id="tugas-<?= $p['id'] ?>">
                                                <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalBuatTugas<?= $p['id'] ?>"><i class="bi bi-plus-lg me-1"></i> Buat Tugas</button>
                                                <?php $qt = mysqli_prepare($koneksi, "SELECT * FROM tugas WHERE pertemuan_id = ? AND kelas_id = ?"); mysqli_stmt_bind_param($qt, "ii", $p['id'], $kelas_id); mysqli_stmt_execute($qt); $res_t = mysqli_stmt_get_result($qt); if (mysqli_num_rows($res_t) > 0): while($t = mysqli_fetch_assoc($res_t)): ?>
                                                    <div class="content-card mb-2"><div class="d-flex align-items-center gap-3"><div class="content-icon tugas"><i class="bi bi-clipboard-check"></i></div><div><div class="fw-bold text-dark"><?= e($t['judul']) ?></div><small class="text-danger fw-semibold"><i class="bi bi-clock me-1"></i> <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></small></div></div><div class="d-flex gap-2"><a href="nilai_tugas.php?tugas_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-people"></i></a><a href="hapus_konten.php?tipe=tugas&id=<?= $t['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a></div></div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-0'>Belum ada tugas.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB DAFTAR HADIR (TARUNA) -->
                                            <?php if ($p['ada_absensi']): 
                                                $sekarang_absen = date('Y-m-d H:i:s');
                                                $is_absen_buka = false;
                                                if ($p['status_absensi'] === 'buka' || ($p['absensi_buka'] && $p['absensi_tutup'] && $sekarang_absen >= $p['absensi_buka'] && $sekarang_absen <= $p['absensi_tutup'])) {
                                                    $is_absen_buka = true;
                                                }
                                            ?>
                                            <div class="tab-pane fade" id="absensi-<?= $p['id'] ?>">
                                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
                                                    <div>
                                                        <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-calendar-check me-1"></i>Daftar Hadir Taruna/i</h6>
                                                        <small class="text-muted">
                                                            Status Sesi: 
                                                            <?php if ($is_absen_buka): ?>
                                                                <span class="badge bg-success"><i class="bi bi-unlock-fill me-1"></i>Sedang Dibuka</span>
                                                                <?php if (!empty($p['absensi_tutup'])): ?>
                                                                    s/d <?= date('d M Y, H:i', strtotime($p['absensi_tutup'])) ?>
                                                                <?php endif; ?>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary"><i class="bi bi-lock-fill me-1"></i>Ditutup</span>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <a href="toggle_absensi.php?id=<?= $p['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm <?= $is_absen_buka ? 'btn-outline-danger' : 'btn-success' ?>">
                                                            <i class="bi <?= $is_absen_buka ? 'bi-lock-fill' : 'bi-unlock-fill' ?> me-1"></i> <?= $is_absen_buka ? 'Tutup Sesi' : 'Buka Cepat (2 Jam)' ?>
                                                        </a>
                                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAbsen<?= $p['id'] ?>">
                                                            <i class="bi bi-clock me-1"></i> Atur Waktu
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered table-sm align-middle">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th>Nama Taruna</th>
                                                                <th class="text-center">Status</th>
                                                                <th class="text-center">Waktu</th>
                                                                <th class="text-center">Ubah Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php 
                                                            $jurusan_filter = ($mapel['jurusan'] ?? 'Semua') === 'Semua' ? "" : "AND t.jurusan = '{$mapel['jurusan']}'";
                                                            $q_taruna = mysqli_query($koneksi, "SELECT t.id AS taruna_id, t.nit, u.nama_lengkap FROM taruna t JOIN users u ON u.id = t.user_id WHERE u.status = 'aktif' $jurusan_filter ORDER BY u.nama_lengkap ASC"); 
                                                            if (mysqli_num_rows($q_taruna) > 0):
                                                                while($tr = mysqli_fetch_assoc($q_taruna)): 
                                                                    $q_absen = mysqli_query($koneksi, "SELECT status, waktu_absen FROM absensi WHERE pertemuan_id = {$p['id']} AND taruna_id = {$tr['taruna_id']} LIMIT 1"); 
                                                                    $absen = mysqli_fetch_assoc($q_absen); 
                                                                    $st = $absen['status'] ?? 'Belum';
                                                            ?>
                                                                <tr>
                                                                    <td>
                                                                        <div class="fw-semibold text-dark"><?= e($tr['nama_lengkap']) ?></div>
                                                                        <small class="text-muted">NPM: <?= e($tr['nit']) ?></small>
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <span class="badge <?= $st === 'Hadir' ? 'bg-success' : ($st === 'Izin' ? 'bg-warning text-dark' : ($st === 'Sakit' ? 'bg-info text-dark' : ($st === 'Alpha' ? 'bg-danger' : 'bg-secondary'))) ?>">
                                                                            <?= $st ?>
                                                                        </span>
                                                                    </td>
                                                                    <td class="text-center small text-muted">
                                                                        <?= $absen && $absen['waktu_absen'] ? date('H:i', strtotime($absen['waktu_absen'])) : '-' ?>
                                                                    </td>
                                                                    <td class="text-center">
                                                                        <form action="proses_ubah_absensi_taruna.php" method="POST" class="d-inline-flex gap-1 align-items-center">
                                                                            <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                                                                            <input type="hidden" name="taruna_id" value="<?= $tr['taruna_id'] ?>">
                                                                            <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                                                                            <select name="status" class="form-select form-select-sm" style="width: auto; font-size: 0.75rem; padding: 2px 6px;">
                                                                                <option value="Hadir" <?= $st === 'Hadir' ? 'selected' : '' ?>>Hadir</option>
                                                                                <option value="Izin" <?= $st === 'Izin' ? 'selected' : '' ?>>Izin</option>
                                                                                <option value="Sakit" <?= $st === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                                                                                <option value="Alpha" <?= $st === 'Alpha' ? 'selected' : '' ?>>Alpha</option>
                                                                            </select>
                                                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" title="Simpan status">
                                                                                <i class="bi bi-check"></i>
                                                                            </button>
                                                                        </form>
                                                                    </td>
                                                                </tr>
                                                            <?php endwhile; 
                                                            else: ?>
                                                                <tr><td colspan="4" class="text-center py-3 text-muted">Belum ada taruna terdaftar di kelas ini.</td></tr>
                                                            <?php endif; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB KUIS -->
                                            <?php if ($p['ada_kuis']): ?>
                                            <div class="tab-pane fade" id="kuis-<?= $p['id'] ?>">
                                                <div class="d-flex justify-content-between mb-3">
                                                    <h6 class="fw-bold text-primary">Daftar Kuis</h6>
                                                    <a href="buat_kuis.php?pertemuan_id=<?= $p['id'] ?>&mapel_id=<?= $mapel['mapel_id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-primary">Buat Kuis Baru</a>
                                                </div>
                                                
                                                <?php 
                                                // Query Kuis: filter berdasarkan pertemuan_id DAN kelas_id
                                                $q_kuis = mysqli_query($koneksi, "SELECT * FROM kuis WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id} ORDER BY id ASC"); 
                                                if (mysqli_num_rows($q_kuis) > 0): 
                                                    while($k = mysqli_fetch_assoc($q_kuis)): 
                                                ?>
                                                <div class="content-card mb-2">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="content-icon materi"><i class="bi bi-patch-question"></i></div>
                                                        <div><div class="fw-bold text-dark"><?= e($k['judul'] ?? 'Kuis') ?></div></div>
                                                    </div>
                                                    <a href="detail_kuis.php?kuis_id=<?= $k['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-success">Kelola</a>
                                                </div>
                                                <?php 
                                                    endwhile; 
                                                else: 
                                                    echo "<div class='alert alert-light border small py-2'>Belum ada kuis.</div>"; 
                                                endif; 
                                                ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB FORUM -->
                                            <?php if ($p['ada_forum']): ?>
                                            <div class="tab-pane fade" id="forum-<?= $p['id'] ?>">
                                                <div class="d-flex justify-content-between mb-3"><h6 class="fw-bold text-primary">Forum Diskusi</h6><a href="buat_forum.php?mapel_id=<?= $mapel['mapel_id'] ?>&kelas_id=<?= $kelas_id ?>&pertemuan_id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">Buat Topik</a></div>
                                                <?php $q_forum = mysqli_query($koneksi, "SELECT f.*, u.nama_lengkap FROM forum f JOIN users u ON u.id = f.user_id WHERE f.pertemuan_id = {$p['id']} AND f.kelas_id = {$kelas_id} ORDER BY f.created_at DESC"); if (mysqli_num_rows($q_forum) > 0): while($f = mysqli_fetch_assoc($q_forum)): ?><div class="content-card mb-2"><div class="d-flex align-items-center gap-3"><div class="content-icon tugas"><i class="bi bi-chat-dots"></i></div><div><div class="fw-bold text-dark"><?= e($f['judul']) ?></div></div></div><a href="<?= baseUrl() ?>/detail_forum.php?forum_id=<?= $f['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-primary">Buka</a></div><?php endwhile; else: echo "<div class='alert alert-light border small py-2'>Belum ada diskusi.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle-fill fs-5"></i><div>Belum ada pertemuan.</div></div>
                <?php endif; ?>
            </div>

            <div class="text-center mt-5 mb-5 animate-in">
                <button class="btn btn-outline-primary fw-bold rounded-pill px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalPertemuan" style="border-style: dashed; border-width: 2px;">
                    <i class="bi bi-plus-circle me-1"></i> Tambahkan Pertemuan Baru
                </button>
            </div>
        </main>
    </div>
</div>

<!-- ==================== MODAL PERTEMUAN ==================== -->
<div class="modal fade" id="modalPertemuan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 pb-0"><h5 class="modal-title fw-bold">Tambah Pertemuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="proses_pertemuan.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="mapel_id" value="<?= $mapel['mapel_id'] ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    <div class="mb-3"><label class="form-label small fw-bold">Nama Pertemuan</label><input type="text" name="nama_pertemuan" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label small fw-bold">Tanggal</label><input type="date" name="tanggal" class="form-control" required></div>
                </div>
                <div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary fw-bold">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL PILIH AKTIVITAS (SOLUSI JAVASCRIPT MURNI) ==================== -->
<?php mysqli_data_seek($list_pertemuan, 0); while ($p = mysqli_fetch_assoc($list_pertemuan)): ?>
    <div class="modal fade" id="modalPilihAktivitas<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-bottom-0 pb-0"><h5 class="modal-title fw-bold">Tambah Aktivitas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body p-4">
                    <form action="aktifkan_aktivitas.php" method="POST">
                        <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                        
                        <div class="row g-3">
                            <!-- Kartu Materi -->
                            <div class="col-md-4">
                                <div class="aktivitas-btn" onclick="toggleAktivitas(this, 'materi')">
                                    <i class="bi bi-file-earmark-text fs-1 text-primary mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Materi</h6>
                                    <?php if ($p['ada_materi']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="materi" id="cb_materi_<?= $p['id'] ?>" class="d-none" <?= $p['ada_materi'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Tugas -->
                            <div class="col-md-4">
                                <div class="aktivitas-btn" onclick="toggleAktivitas(this, 'tugas')">
                                    <i class="bi bi-clipboard-check fs-1 text-success mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Tugas</h6>
                                    <?php if ($p['ada_tugas']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="tugas" id="cb_tugas_<?= $p['id'] ?>" class="d-none" <?= $p['ada_tugas'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Daftar Hadir -->
                            <div class="col-md-4">
                                <div class="aktivitas-btn" onclick="toggleAktivitas(this, 'absensi')">
                                    <i class="bi bi-calendar-check fs-1 text-warning mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Daftar Hadir</h6>
                                    <?php if ($p['ada_absensi']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="absensi" id="cb_absensi_<?= $p['id'] ?>" class="d-none" <?= $p['ada_absensi'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Kuis -->
                            <div class="col-md-4">
                                <div class="aktivitas-btn" onclick="toggleAktivitas(this, 'kuis')">
                                    <i class="bi bi-patch-question fs-1 text-danger mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Kuis</h6>
                                    <?php if ($p['ada_kuis']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="kuis" id="cb_kuis_<?= $p['id'] ?>" class="d-none" <?= $p['ada_kuis'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Forum -->
                            <div class="col-md-4">
                                <div class="aktivitas-btn" onclick="toggleAktivitas(this, 'forum')">
                                    <i class="bi bi-chat-dots fs-1 text-info mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Forum</h6>
                                    <?php if ($p['ada_forum']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="forum" id="cb_forum_<?= $p['id'] ?>" class="d-none" <?= $p['ada_forum'] ? 'checked disabled' : '' ?>>
                            </div>
                        </div>
                        
                        <div class="alert alert-info py-2 small mt-4"><i class="bi bi-info-circle"></i> Klik kartu untuk memilih aktivitas. Klik "Simpan" untuk mengaktifkan.</div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2">Simpan Aktivitas</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- MODAL LAINNYA (Upload Materi, Tugas, dll) -->
    <!-- (Saya tidak menuliskan ulang semua modal upload di sini agar tidak kepanjangan, pastikan Anda tetap menyimpannya di file) -->
    <div class="modal fade" id="modalUploadMateri<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form action="proses_upload_materi.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="mapel_id" value="<?= $mapel['mapel_id'] ?>">
                        <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                        <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Materi (Utama)</label>
                            <input type="text" name="judul" class="form-control" placeholder="cth: Modul Aerodinamika" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">File (Bisa Pilih Banyak) <span class="text-danger">*</span></label>
                            <input type="file" name="file_materi[]" class="form-control" multiple required>
                            <small class="text-muted">Pilih beberapa file sekaligus dengan menekan Ctrl/Shift.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary fw-bold">Upload Semua</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL BUAT TUGAS -->
    <div class="modal fade" id="modalBuatTugas<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form action="proses_buat_tugas.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="mapel_id" value="<?= $mapel['mapel_id'] ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">

                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Buat Tugas Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Tugas <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" placeholder="Contoh: Analisis Gaya Angkat Sayap Pesawat" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Instruksi Tugas</label>
                            <textarea name="instruksi" class="form-control" rows="3" placeholder="Tuliskan petunjuk pengerjaan tugas..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Batas Waktu Pengumpulan (Deadline) <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="deadline" class="form-control" required value="<?= date('Y-m-d\TH:i', strtotime('+7 days')) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">File Lampiran (Opsional)</label>
                            <input type="file" name="file_lampiran" class="form-control">
                            <small class="text-muted">Format didukung: PDF, DOCX, ZIP.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Terbitkan Tugas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL ATUR JADWAL ABSENSI TARUNA -->
    <div class="modal fade" id="modalAbsen<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form action="proses_atur_absensi.php" method="POST">
                    <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">

                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Atur Jadwal Presensi Taruna/i</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">Tentukan rentang waktu bagi Taruna untuk mengisi presensi pada <strong><?= e($p['nama_pertemuan']) ?></strong>.</p>
                        
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Waktu Buka Presensi <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="absensi_buka" class="form-control" required 
                                   value="<?= !empty($p['absensi_buka']) ? date('Y-m-d\TH:i', strtotime($p['absensi_buka'])) : date('Y-m-d\TH:i') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Waktu Tutup Presensi <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="absensi_tutup" class="form-control" required 
                                   value="<?= !empty($p['absensi_tutup']) ? date('Y-m-d\TH:i', strtotime($p['absensi_tutup'])) : date('Y-m-d\TH:i', strtotime('+2 hours')) ?>">
                        </div>
                        <div class="alert alert-info small py-2 mb-0">
                            <i class="bi bi-bell-fill me-1"></i> Taruna di kelas ini akan menerima notifikasi bahwa presensi telah dibuka.
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PRESENSI MENGAJAR DOSEN -->
    <?php
    $q_ad_modal = mysqli_query($koneksi, "SELECT * FROM absensi_dosen WHERE pertemuan_id = {$p['id']} AND dosen_id = (SELECT id FROM dosen WHERE user_id = $user_id LIMIT 1) LIMIT 1");
    $ad_modal = mysqli_fetch_assoc($q_ad_modal);
    ?>
    <div class="modal fade" id="modalPresensiDosen<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form action="proses_absensi_dosen.php" method="POST">
                    <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    <input type="hidden" name="redirect" value="kelas">

                    <div class="modal-header border-bottom">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Presensi Mengajar Instruktur</h5>
                            <small class="text-muted"><?= e($mapel['nama_mapel']) ?> - <?= e($p['nama_pertemuan']) ?></small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Status Kehadiran Instruktur <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="Hadir" <?= ($ad_modal['status'] ?? '') === 'Hadir' ? 'selected' : '' ?>>Hadir Mengajar</option>
                                <option value="Izin" <?= ($ad_modal['status'] ?? '') === 'Izin' ? 'selected' : '' ?>>Izin Resmi</option>
                                <option value="Sakit" <?= ($ad_modal['status'] ?? '') === 'Sakit' ? 'selected' : '' ?>>Sakit</option>
                                <option value="Tugas Luar" <?= ($ad_modal['status'] ?? '') === 'Tugas Luar' ? 'selected' : '' ?>>Tugas Luar / Flight Training</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Metode Pembelajaran <span class="text-danger">*</span></label>
                            <select name="metode" class="form-select" required>
                                <option value="Tatap Muka" <?= ($ad_modal['metode'] ?? '') === 'Tatap Muka' ? 'selected' : '' ?>>Tatap Muka di Kelas</option>
                                <option value="Daring" <?= ($ad_modal['metode'] ?? '') === 'Daring' ? 'selected' : '' ?>>Daring (Online / Video Conference)</option>
                                <option value="Praktik/Simulator" <?= ($ad_modal['metode'] ?? '') === 'Praktik/Simulator' ? 'selected' : '' ?>>Praktik / Flight Simulator / Hanggar</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Jurnal Materi yang Disampaikan <span class="text-danger">*</span></label>
                            <textarea name="materi_disampaikan" class="form-control" rows="3" placeholder="Contoh: Pengenalan Cockpit Instruments, Altimeter, Airspeed Indicator dan latihan kalkulasi." required><?= e($ad_modal['materi_disampaikan'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Catatan Perkuliahan (Opsional)</label>
                            <input type="text" name="catatan" class="form-control" placeholder="Contoh: Seluruh taruna hadir tepat waktu, pemahaman modul 90%" value="<?= e($ad_modal['catatan'] ?? '') ?>">
                        </div>

                        <?php if (empty($ad_modal)): ?>
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="auto_buka_taruna" id="autoBukaKelas<?= $p['id'] ?>" checked>
                                    <label class="form-check-label fw-semibold small" for="autoBukaKelas<?= $p['id'] ?>">
                                        Otomatis Buka Presensi untuk Seluruh Taruna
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
<?php endwhile; ?>

<!-- SCRIPT JAVASCRIPT UNTUK KLIK KARTU -->
<script>
function toggleAktivitas(element, tipe) {
    // Cari checkbox di dalam container parent
    const parent = element.closest('.col-md-4');
    const checkbox = parent.querySelector('input[type="checkbox"]');
    
    // Jika checkbox disabled (sudah aktif sebelumnya), jangan lakukan apa-apa
    if (checkbox.disabled) return;

    // Toggle status checked
    checkbox.checked = !checkbox.checked;

    // Toggle class 'selected' untuk efek visual
    if (checkbox.checked) {
        element.classList.add('selected');
    } else {
        element.classList.remove('selected');
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>