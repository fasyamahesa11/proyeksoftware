<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
if ($kelas_id <= 0) { header("Location: dashboard.php"); exit; }

$user_id = $_SESSION['user_id'];

// 1. Ambil ID Taruna & Jurusan
$stmt = mysqli_prepare($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'] ?? 0;
$jurusan_taruna = $taruna['jurusan'] ?? 'Semua';

// 2. Ambil info kelas & Dosen
$stmt = mysqli_prepare($koneksi, 
    "SELECT k.id AS kelas_id, k.kode_kelas, mp.nama_mapel, mp.deskripsi, mp.jurusan, mp.id AS mapel_id, 
            u.nama_lengkap AS nama_dosen, u.foto_profil AS foto_dosen
     FROM kelas k
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id
     JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
     JOIN dosen d ON d.id = k.dosen_id
     JOIN users u ON u.id = d.user_id
     WHERE k.id = ? AND ta.status = 'aktif' LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $kelas_id);
mysqli_stmt_execute($stmt);
$mapel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mapel) {
    $_SESSION['error'] = "Kelas tidak ditemukan atau sudah tidak aktif.";
    header("Location: dashboard.php"); exit;
}

// Validasi Jurusan
if ($mapel['jurusan'] !== 'Semua' && $mapel['jurusan'] !== $jurusan_taruna) {
    $_SESSION['error'] = "Anda tidak memiliki akses ke kelas jurusan lain.";
    header("Location: dashboard.php"); exit;
}

// 3. Ambil daftar Pertemuan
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
    .accordion-item { border: 1px solid #e2e8f0 !important; border-radius: 16px !important; overflow: hidden; background: #fff; box-shadow: 0 2px 10px -2px rgba(0,0,0,0.03) !important; transition: all 0.2s ease; margin-bottom: 16px; }
    .accordion-button { background: #fff; padding: 20px 24px; font-weight: 700; color: #0f172a; box-shadow: none !important; }
    .accordion-button:not(.collapsed) { background: #f8fafc; color: #2563eb; }
    .accordion-body { padding: 24px; border-top: 1px solid #e2e8f0; }
    .nav-pills .nav-link { color: #64748b; font-weight: 600; font-size: 0.85rem; border-radius: 10px; padding: 8px 18px; transition: all 0.2s; }
    .nav-pills .nav-link:hover { background: #f1f5f9; color: #2563eb; }
    .nav-pills .nav-link.active { background: #2563eb; color: #fff; box-shadow: 0 4px 10px -2px rgba(37, 99, 235, 0.4); }
    .material-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; align-items: center; justify-content: space-between; gap: 16px; transition: all 0.2s; margin-bottom: 12px; }
    .material-card:hover { border-color: #bfdbfe; box-shadow: 0 4px 12px -2px rgba(0,0,0,0.05); }
    .material-icon { width: 44px; height: 44px; border-radius: 10px; background: #fef2f2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
    .assignment-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin-bottom: 16px; transition: all 0.2s; }
    .assignment-card:hover { border-color: #bfdbfe; background: #fff; box-shadow: 0 4px 12px -2px rgba(0,0,0,0.05); }
    .deadline-badge { font-size: 0.75rem; font-weight: 700; padding: 6px 12px; border-radius: 8px; display: inline-flex; align-items: center; gap: 4px; }
    .deadline-badge.urgent { background: #fee2e2; color: #dc2626; }
    .deadline-badge.normal { background: #f1f5f9; color: #475569; }
    .score-badge { background: linear-gradient(135deg, #2563eb, #60a5fa); color: #fff; font-size: 1rem; font-weight: 800; padding: 8px 16px; border-radius: 10px; box-shadow: 0 4px 10px -2px rgba(37, 99, 235, 0.3); }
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
            
            <!-- HEADER KELAS (HERO) -->
            <div class="animate-in mb-4">
                <div style="background: <?= getMapelColor($mapel['kelas_id']) ?>; border-radius: 20px; padding: 32px; color: #ffffff; position: relative; overflow: hidden; box-shadow: 0 10px 30px -10px rgba(0,0,0,0.2);">
                    <div style="position: absolute; top: -50%; right: -10%; width: 300px; height: 300px; background: rgba(255,255,255,0.15); border-radius: 50%;"></div>
                    <div style="position: absolute; bottom: -60%; left: 10%; width: 250px; height: 250px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
                    
                    <div style="position: relative; z-index: 1;">
                        <span class="badge bg-white fw-bold mb-3 px-3 py-2" style="font-size: 0.85rem; letter-spacing: 0.5px; color: #333;">
                            <?= e($mapel['kode_kelas']) ?>
                        </span>
                        <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 8px; text-shadow: 0 2px 4px rgba(0,0,0,0.1); color: #ffffff;"><?= e($mapel['nama_mapel']) ?></h1>
                        
                        <p style="font-size: 1rem; opacity: 0.95; margin-bottom: 16px; max-width: 700px; color: #ffffff;">
                            <?= e($mapel['deskripsi'] ?: 'Belum ada deskripsi.') ?>
                        </p>

                        <div style="display: flex; align-items: center; gap: 10px; margin-top: 8px;">
                            <?php if (!empty($mapel['foto_dosen']) && file_exists(__DIR__ . '/../uploads/profil/' . $mapel['foto_dosen'])): ?>
                                <img src="<?= baseUrl() ?>/uploads/profil/<?= e($mapel['foto_dosen']) ?>" alt="Foto Dosen" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover; border: 2px solid rgba(255,255,255,0.8);">
                            <?php endif; ?>
                            <p style="font-size: 1.05rem; opacity: 0.95; margin-bottom: 0; color: #ffffff;">
                                <i class="bi bi-person-badge me-1"></i> Dosen Pengampu: <strong><?= e($mapel['nama_dosen']) ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ALERTS -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show animate-in" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- ACCORDION PERTEMUAN -->
            <div class="accordion animate-in animate-delay-1" id="accordionTaruna">
                <?php if (mysqli_num_rows($list_pertemuan) > 0): ?>
                    <?php $no = 1; while ($p = mysqli_fetch_assoc($list_pertemuan)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?= $no > 1 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePertemuan<?= $p['id'] ?>">
                                    <div class="d-flex align-items-center gap-2 w-100">
                                        <div>
                                            <div style="font-size: 1.05rem; font-weight: 700; color: #0f172a;"><?= e($p['nama_pertemuan']) ?></div>
                                            <small class="text-muted fw-normal" style="font-size: 0.8rem;">
                                                <i class="bi bi-calendar-event me-1"></i> <?= date('d F Y', strtotime($p['tanggal'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapsePertemuan<?= $p['id'] ?>" class="accordion-collapse collapse <?= $no == 1 ? 'show' : '' ?>" data-bs-parent="#accordionTaruna">
                                <div class="accordion-body">
                                    
                                    <?php if (!empty($p['url_aktivitas'])): ?>
                                        <div class="alert alert-success bg-success bg-opacity-10 border-0 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2" style="border-left: 4px solid #16a34a !important;">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-link-45deg text-success fs-4"></i>
                                                <div>
                                                    <h6 class="fw-bold mb-0 text-success">URL Aktivitas / Link Referensi</h6>
                                                    <small class="text-muted text-break"><?= e($p['url_aktivitas']) ?></small>
                                                </div>
                                            </div>
                                            <a href="<?= e($p['url_aktivitas']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success fw-bold flex-shrink-0">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> Buka Link
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?php 
                                    // ==============================================================
                                    // LOGIKA DETEKSI ABSENSI SEDERHANA
                                    // Mengecek apakah dosen sudah mengaktifkan absensi (ada di kolom absensi_buka)
                                    // ==============================================================
                                    $ada_absensi = false;
                                    if (!empty($p['absensi_buka']) || !empty($p['absensi_tutup'])) {
                                        $ada_absensi = true;
                                    }
                                    
                                    // Cek juga dari flag 'ada_absensi' di tabel pertemuan
                                    if (isset($p['ada_absensi']) && $p['ada_absensi'] == 1) {
                                        $ada_absensi = true;
                                    }
                                    
                                    // FIX: Cek dari tabel absensi_dosen — jika dosen sudah check-in untuk pertemuan ini
                                    // Tab Daftar Hadir HARUS muncul meski toggle auto_buka tidak dicentang
                                    if (!$ada_absensi) {
                                        $q_dosen_hadir = mysqli_query($koneksi, 
                                            "SELECT id FROM absensi_dosen WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id} LIMIT 1"
                                        );
                                        if ($q_dosen_hadir && mysqli_num_rows($q_dosen_hadir) > 0) {
                                            $ada_absensi = true;
                                        }
                                    }
                                    ?>
                                    
                                    <?php $ada_aktivitas = ($p['ada_materi'] || $p['ada_tugas'] || $p['ada_kuis'] || $ada_absensi || $p['ada_forum']); ?>
                                    
                                    <?php if (!$ada_aktivitas): ?>
                                        <div class="text-center py-4 text-muted">
                                            <i class="bi bi-inbox fs-1 opacity-50 mb-3 d-block"></i>
                                            <h6 class="fw-bold">Belum ada aktivitas</h6>
                                            <p class="small mb-0">Dosen belum membuka materi, tugas, atau daftar hadir untuk pertemuan ini.</p>
                                        </div>
                                    <?php else: ?>
                                        <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                                            <?php if ($p['ada_materi']): ?>
                                                <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#materi-<?= $p['id'] ?>">Materi</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_tugas']): ?>
                                                <li class="nav-item"><button class="nav-link <?= !$p['ada_materi'] ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#tugas-<?= $p['id'] ?>">Tugas</button></li>
                                            <?php endif; ?>
                                            
                                            <!-- TAB DAFTAR HADIR -->
                                            <?php if ($ada_absensi): ?>
                                                <li class="nav-item"><button class="nav-link <?= (!$p['ada_materi'] && !$p['ada_tugas']) ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#absensi-<?= $p['id'] ?>">Daftar Hadir</button></li>
                                            <?php endif; ?>
                                            
                                            <?php if ($p['ada_kuis']): ?>
                                                <li class="nav-item"><button class="nav-link <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$ada_absensi) ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#kuis-<?= $p['id'] ?>">Asesmen</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_forum']): ?>
                                                <li class="nav-item"><button class="nav-link <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$ada_absensi && !$p['ada_kuis']) ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#forum-<?= $p['id'] ?>">Forum</button></li>
                                            <?php endif; ?>
                                        </ul>

                                        <div class="tab-content">
                                            
                                            <!-- TAB MATERI -->
                                            <?php if ($p['ada_materi']): ?>
                                            <div class="tab-pane fade show active" id="materi-<?= $p['id'] ?>">
                                                <h6 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2"><i class="bi bi-folder2-open text-primary"></i> Materi Pembelajaran</h6>
                                                <?php 
                                                $q_mat = mysqli_query($koneksi, "SELECT * FROM materi WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id} ORDER BY created_at DESC");
                                                if (mysqli_num_rows($q_mat) > 0): while($m = mysqli_fetch_assoc($q_mat)): 
                                                    $ext = strtolower(pathinfo($m['file_path'], PATHINFO_EXTENSION));
                                                ?>
                                                    
                                                    <!-- CARD MATERI -->
                                                    <div class="material-card flex-column align-items-stretch">
                                                        <div class="d-flex align-items-center justify-content-between w-100">
                                                            <div class="d-flex align-items-center gap-3">
                                                                <div class="material-icon"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                                                                <div>
                                                                    <div class="fw-bold text-dark"><?= e($m['judul']) ?></div>
                                                                    <small class="text-muted"><?= e($m['deskripsi'] ?: 'Tidak ada deskripsi') ?></small>
                                                                </div>
                                                            </div>
                                                            <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                                                                <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-download me-1"></i> Download
                                                                </a>
                                                                <?php if (!empty($m['url_lampiran'])): ?>
                                                                    <a href="<?= e($m['url_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success">
                                                                        <i class="bi bi-link-45deg me-1"></i> Link Referensi
                                                                    </a>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-shrink-0"><i class="bi bi-download me-1"></i> Download</a>
                                                    </div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-4'><i class='bi bi-info-circle me-1'></i> Belum ada materi.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB TUGAS -->
                                            <?php if ($p['ada_tugas']): ?>
                                            <div class="tab-pane fade <?= !$p['ada_materi'] ? 'show active' : '' ?>" id="tugas-<?= $p['id'] ?>">
                                                <h6 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2"><i class="bi bi-clipboard-check text-primary"></i> Tugas</h6>
                                                <?php 
                                                $q_tgs = mysqli_query($koneksi, "SELECT * FROM tugas WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id} ORDER BY created_at DESC");
                                                if (mysqli_num_rows($q_tgs) > 0): while($t = mysqli_fetch_assoc($q_tgs)): 
                                                    $q_kumpul = mysqli_query($koneksi, "SELECT * FROM pengumpulan_tugas WHERE tugas_id = {$t['id']} AND taruna_id = $taruna_id");
                                                    $kumpul = mysqli_fetch_assoc($q_kumpul);
                                                    $is_terlambat = (date('Y-m-d H:i:s') > $t['deadline']);
                                                ?>
                                                    <div class="assignment-card">
                                                        <div class="d-flex justify-content-between align-items-start mb-2 flex-wrap gap-2">
                                                            <div class="fw-bold text-dark fs-6"><i class="bi bi-journal-check text-primary me-1"></i> <?= e($t['judul']) ?></div>
                                                            <span class="deadline-badge <?= $is_terlambat ? 'urgent' : 'normal' ?>"><i class="bi bi-clock"></i> <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></span>
                                                        </div>
                                                        <p class="small text-muted mb-3"><?= e($t['instruksi']) ?></p>
                                                        
                                                        <?php if (!empty($t['file_lampiran']) || !empty($t['url_lampiran'])): ?>
                                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                                <?php if (!empty($t['file_lampiran'])): ?>
                                                                    <a href="<?= baseUrl() ?>/uploads/tugas/<?= e($t['file_lampiran']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                                        <i class="bi bi-paperclip me-1"></i> Unduh Lampiran
                                                                    </a>
                                                                <?php endif; ?>
                                                                <?php if (!empty($t['url_lampiran'])): ?>
                                                                    <a href="<?= e($t['url_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success">
                                                                        <i class="bi bi-link-45deg me-1"></i> Link Referensi
                                                                    </a>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if ($kumpul): ?>
                                                            <?php $kumpul_terlambat = (strtotime($kumpul['waktu_kumpul']) > strtotime($t['deadline'])); ?>
                                                            <div class="p-3 rounded-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                                                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                                                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                                                    <span class="fw-bold text-success">Sudah Dikumpulkan</span>
                                                                    <?php if ($kumpul_terlambat): ?>
                                                                        <span class="badge bg-danger">Terlambat</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-success">Tepat Waktu</span>
                                                                    <?php endif; ?>
                                                                    <small class="text-muted ms-auto"><?= date('d M Y, H:i', strtotime($kumpul['waktu_kumpul'])) ?></small>
                                                                </div>
                                                                <?php if ($kumpul['nilai'] !== null): ?>
                                                                    <div class="d-flex align-items-center gap-3 mt-3 pt-3 border-top border-success border-opacity-25">
                                                                        <div class="score-badge"><?= $kumpul['nilai'] ?></div>
                                                                        <?php if($kumpul['catatan_dosen']): ?><small class="text-muted fst-italic">"<?= e($kumpul['catatan_dosen']) ?>"</small><?php endif; ?>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <small class="text-muted d-block mt-2"><i class="bi bi-hourglass-split me-1"></i> Menunggu penilaian.</small>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <?php if ($is_terlambat): ?>
                                                                <div class="alert alert-warning py-2 small mb-2">
                                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                                                    Anda sudah melewati tenggat waktu. Tugas masih bisa dikumpulkan, tetapi akan ditandai terlambat.
                                                                </div>
                                                            <?php endif; ?>
                                                            <form action="proses_kumpul_tugas.php" method="POST" enctype="multipart/form-data" class="d-flex flex-column flex-sm-row gap-2 mt-2">
                                                                <input type="hidden" name="tugas_id" value="<?= $t['id'] ?>">
                                                                <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                                                                <input type="file" name="file_jawaban" class="form-control form-control-sm" required>
                                                                <button type="submit" class="btn btn-sm btn-primary fw-bold text-nowrap"><i class="bi bi-upload"></i> Kumpulkan</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2'><i class='bi bi-info-circle me-1'></i> Tidak ada tugas.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB DAFTAR HADIR -->
                                            <?php if ($ada_absensi): ?>
                                            <div class="tab-pane fade <?= (!$p['ada_materi'] && !$p['ada_tugas']) ? 'show active' : '' ?>" id="absensi-<?= $p['id'] ?>">
                                                <?php 
                                                $q_absen = mysqli_query($koneksi, "SELECT status FROM absensi WHERE pertemuan_id = {$p['id']} AND taruna_id = $taruna_id");
                                                $sudah_absen = mysqli_fetch_assoc($q_absen);
                                                ?>
                                                
                                                <?php if ($sudah_absen): ?>
                                                    <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> Anda sudah absen: <strong><?= $sudah_absen['status'] ?></strong></div>
                                                <?php else: ?>
                                                    <div class="alert alert-info py-2 small"><i class="bi bi-clock-history"></i> Silakan isi daftar hadir Anda.</div>
                                                    <form action="proses_absensi.php" method="POST" class="d-flex align-items-center gap-2">
                                                        <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                                                        <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                                                        <select name="status" class="form-select form-select-sm" style="width: auto;" required>
                                                            <option value="Hadir">Hadir</option>
                                                            <option value="Izin">Izin</option>
                                                            <option value="Sakit">Sakit</option>
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-primary">Kirim Daftar Hadir</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB KUIS -->
                                            <?php if ($p['ada_kuis']): ?>
                                            <div class="tab-pane fade <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$ada_absensi) ? 'show active' : '' ?>" id="kuis-<?= $p['id'] ?>">
                                                <h6 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="bi bi-patch-question"></i> Asesmen</h6>
                                                <?php 
                                                $q_kuis = mysqli_query($koneksi, "SELECT k.*, (SELECT skor FROM kuis_jawaban kj WHERE kj.kuis_id = k.id AND kj.taruna_id = $taruna_id) AS skor_taruna FROM kuis k WHERE k.pertemuan_id = {$p['id']} AND k.kelas_id = {$kelas_id}");
                                                if (mysqli_num_rows($q_kuis) > 0): $now_kuis = date('Y-m-d H:i:s'); while($k = mysqli_fetch_assoc($q_kuis)):
                                                    $wb = $k['waktu_buka'] ?? null;
                                                    $wt = $k['waktu_tutup'] ?? null;
                                                ?>
                                                    <div class="border rounded p-3 mb-3" style="background: #f8fafc;">
                                                        <div class="fw-bold text-dark mb-1"><i class="bi bi-patch-question text-primary"></i> <?= e($k['judul']) ?></div>
                                                        <p class="small text-muted mb-2"><?= e($k['deskripsi']) ?></p>
                                                        <?php if ($k['skor_taruna'] !== null): ?>
                                                            <div class="alert alert-success py-2 small mb-0 d-flex justify-content-between align-items-center">
                                                                <span><i class="bi bi-check-circle-fill"></i> <strong>Selesai!</strong></span>
                                                                <span class="badge bg-primary fs-6">Skor: <?= $k['skor_taruna'] ?> / 100</span>
                                                            </div>
                                                        <?php elseif (!empty($wb) && $now_kuis < $wb): ?>
                                                            <div class="alert alert-warning py-2 small mb-2">
                                                                <i class="bi bi-hourglass-top me-1"></i> Kuis dibuka pada <strong><?= e(date('d M Y, H:i', strtotime($wb))) ?> WIB</strong>.
                                                            </div>
                                                            <button type="button" class="btn btn-sm btn-secondary w-100" disabled><i class="bi bi-lock"></i> Belum Dibuka</button>
                                                        <?php elseif (!empty($wt) && $now_kuis > $wt): ?>
                                                            <div class="alert alert-danger py-2 small mb-2">
                                                                <i class="bi bi-lock-fill me-1"></i> Kuis ditutup pada <?= e(date('d M Y, H:i', strtotime($wt))) ?> WIB.
                                                            </div>
                                                            <button type="button" class="btn btn-sm btn-danger w-100" disabled><i class="bi bi-x-circle"></i> Kuis Ditutup</button>
                                                        <?php else: ?>
                                                            <?php if (!empty($wt)): ?>
                                                                <div class="small text-danger fw-semibold mb-2">
                                                                    <i class="bi bi-alarm me-1"></i> Batas akhir: <?= e(date('d M Y, H:i', strtotime($wt))) ?> WIB
                                                                </div>
                                                            <?php endif; ?>
                                                            <a href="kerjakan_kuis.php?kuis_id=<?= $k['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-primary w-100"><i class="bi bi-pencil-square"></i> Kerjakan Kuis</a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-0'>Belum ada asesmen.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB FORUM -->
                                            <?php if ($p['ada_forum']): ?>
                                            <div class="tab-pane fade <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$ada_absensi && !$p['ada_kuis']) ? 'show active' : '' ?>" id="forum-<?= $p['id'] ?>">
                                                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                                    <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-chat-dots"></i> Forum Diskusi</h6>
                                                    <a href="buat_forum.php?kelas_id=<?= $kelas_id ?>&pertemuan_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">+ Topik Baru</a>
                                                </div>
                                                <?php 
                                                $q_forum = mysqli_query($koneksi, "SELECT f.*, u.nama_lengkap FROM forum f JOIN users u ON u.id = f.user_id WHERE f.pertemuan_id = {$p['id']} AND f.kelas_id = {$kelas_id} ORDER BY f.created_at DESC");
                                                if (mysqli_num_rows($q_forum) > 0): while($f = mysqli_fetch_assoc($q_forum)): ?>
                                                    <div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-center" style="background:#f8fafc;">
                                                        <div>
                                                            <div class="fw-bold text-dark"><i class="bi bi-chat-square-text text-primary"></i> <?= e($f['judul']) ?></div>
                                                            <small class="text-muted">Oleh: <?= e($f['nama_lengkap']) ?></small>
                                                        </div>
                                                        <a href="<?= baseUrl() ?>/detail_forum.php?forum_id=<?= $f['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-primary">Buka</a>
                                                    </div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-0'>Belum ada diskusi.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php $no++; endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                        <div>Dosen belum membuka pertemuan untuk kelas ini.</div>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>