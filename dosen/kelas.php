<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
if ($mapel_id <= 0) { header("Location: dashboard.php"); exit; }

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, 
    "SELECT mp.id, mp.nama_mapel, mp.kode_mapel 
     FROM mata_pelajaran mp
     JOIN pengampu p ON p.mapel_id = mp.id
     JOIN dosen d ON d.id = p.dosen_id
     WHERE mp.id = ? AND d.user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ii", $mapel_id, $user_id);
mysqli_stmt_execute($stmt);
$mapel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mapel) {
    $_SESSION['error'] = "Anda tidak memiliki akses ke kelas ini.";
    header("Location: dashboard.php"); exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM pertemuan WHERE mapel_id = ? ORDER BY id ASC"); 
mysqli_stmt_bind_param($stmt, "i", $mapel_id);
mysqli_stmt_execute($stmt);
$list_pertemuan = mysqli_stmt_get_result($stmt);

$page_title  = 'Ruang Kelas';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* --- CUSTOM CSS UNTUK HALAMAN RUANG KELAS --- */
    .class-hero {
        background: <?= getMapelColor($mapel['id']) ?>;
        color: #ffffff;
        border-radius: 20px;
        padding: 32px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px -10px rgba(0,0,0,0.2);
        margin-bottom: 24px;
    }
    .class-hero::before {
        content: '';
        position: absolute;
        top: -50%; right: -10%;
        width: 300px; height: 300px;
        background: rgba(255,255,255,.1);
        border-radius: 50%;
    }
    
    .accordion-item {
        border: 1px solid #e2e8f0 !important;
        border-radius: 16px !important;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 2px 10px -2px rgba(0,0,0,0.03) !important;
        transition: all 0.2s ease;
        margin-bottom: 16px;
    }
    .accordion-item:has(.accordion-button:not(.collapsed)) {
        box-shadow: 0 8px 25px -5px rgba(37, 99, 235, 0.1) !important;
        border-color: #bfdbfe !important;
    }
    .accordion-button {
        background: #fff;
        padding: 20px 24px;
        font-weight: 700;
        color: #0f172a;
        box-shadow: none !important;
    }
    .accordion-button:not(.collapsed) {
        background: #f8fafc;
        color: var(--primary);
    }
    .accordion-button::after { background-size: 1rem; width: 1rem; height: 1rem; }
    .accordion-body { padding: 24px; border-top: 1px solid #e2e8f0; }

    .nav-pills .nav-link {
        color: #64748b;
        font-weight: 600;
        font-size: 0.85rem;
        border-radius: 10px;
        padding: 8px 18px;
        transition: all 0.2s;
    }
    .nav-pills .nav-link:hover { background: #f1f5f9; color: var(--primary); }
    .nav-pills .nav-link.active {
        background: var(--primary);
        color: #fff;
        box-shadow: 0 4px 10px -2px rgba(37, 99, 235, 0.4);
    }

    .content-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        transition: all 0.2s;
    }
    .content-card:hover {
        background: #fff;
        border-color: #bfdbfe;
        box-shadow: 0 4px 12px -2px rgba(0,0,0,0.05);
    }
    .content-icon {
        width: 44px; height: 44px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .content-icon.materi { background: #eff6ff; color: #2563eb; }
    .content-icon.tugas  { background: #f0fdf4; color: #16a34a; }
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

            <!-- HERO KELAS (Warna Teks Diperbaiki) -->
            <div class="class-hero animate-in">
                <div style="position: relative; z-index: 1;">
                    <span class="badge bg-white fw-bold mb-3 px-3 py-2" style="font-size: 0.85rem; letter-spacing: 0.5px; color: <?= explode(' ', getMapelColor($mapel['id']))[1] ?>;">
                        <?= e($mapel['kode_mapel']) ?>
                    </span>
                    <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 8px; color: #ffffff;"><?= e($mapel['nama_mapel']) ?></h1>
                    <p style="font-size: 1.05rem; opacity: 0.9; margin-bottom: 0; color: #ffffff;">
                        <i class="bi bi-tag-fill me-1"></i> Kode: <?= e($mapel['kode_mapel']) ?>
                    </p>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <!-- ACCORDION PERTEMUAN -->
            <div class="accordion animate-in animate-delay-1" id="accordionPertemuan">
                <?php if (mysqli_num_rows($list_pertemuan) > 0): ?>
                    <?php $no = 1; while ($p = mysqli_fetch_assoc($list_pertemuan)): ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?= $no > 1 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePertemuan<?= $p['id'] ?>">
                                    <div class="d-flex align-items-center gap-3 w-100">
                                        <div>
                                            <div style="font-size: 1.05rem; font-weight: 700; color: #0f172a;"><?= e($p['nama_pertemuan']) ?></div>
                                            <small class="text-muted fw-normal" style="font-size: 0.8rem;">
                                                <i class="bi bi-calendar-event me-1"></i> <?= date('d F Y', strtotime($p['tanggal'])) ?>
                                            </small>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapsePertemuan<?= $p['id'] ?>" class="accordion-collapse collapse <?= $no == 1 ? 'show' : '' ?>" data-bs-parent="#accordionPertemuan">
                                <div class="accordion-body">
                                    
                                    <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                                        <li class="nav-item">
                                            <button class="nav-link active" data-bs-toggle="pill" data-bs-target="#materi-<?= $p['id'] ?>"><i class="bi bi-file-earmark-text me-1"></i> Materi</button>
                                        </li>
                                        <li class="nav-item">
                                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#tugas-<?= $p['id'] ?>"><i class="bi bi-clipboard-check me-1"></i> Tugas</button>
                                        </li>
                                        <li class="nav-item">
                                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#absensi-<?= $p['id'] ?>"><i class="bi bi-calendar-check me-1"></i> Daftar Hadir</button>
                                        </li>
                                        <li class="nav-item">
                                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#kuis-<?= $p['id'] ?>"><i class="bi bi-patch-question me-1"></i> Kuis</button>
                                        </li>
                                        <li class="nav-item">
                                            <button class="nav-link" data-bs-toggle="pill" data-bs-target="#forum-<?= $p['id'] ?>"><i class="bi bi-chat-dots me-1"></i> Forum</button>
                                        </li>
                                    </ul>

                                    <div class="tab-content">
                                        
                                        <!-- TAB MATERI -->
                                        <div class="tab-pane fade show active" id="materi-<?= $p['id'] ?>">
                                            <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalUploadMateri<?= $p['id'] ?>"><i class="bi bi-upload me-1"></i> Upload Materi</button>
                                            <?php 
                                            $q_mat = mysqli_query($koneksi, "SELECT * FROM materi WHERE pertemuan_id = {$p['id']} ORDER BY created_at DESC");
                                            if (mysqli_num_rows($q_mat) > 0):
                                                while($m = mysqli_fetch_assoc($q_mat)): ?>
                                                    <div class="content-card mb-2">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="content-icon materi"><i class="bi bi-file-earmark-pdf"></i></div>
                                                            <div>
                                                                <div class="fw-bold text-dark"><?= e($m['judul']) ?></div>
                                                                <small class="text-muted"><?= e($m['deskripsi'] ?? 'Tidak ada deskripsi') ?></small>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex gap-2 flex-shrink-0">
                                                            <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Lihat"><i class="bi bi-eye"></i></a>
                                                            <a href="hapus_konten.php?tipe=materi&id=<?= $m['id'] ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus materi ini?')" title="Hapus"><i class="bi bi-trash"></i></a>
                                                        </div>
                                                    </div>
                                                <?php endwhile; else: ?>
                                                <div class="alert alert-light border small py-2 mb-0"><i class="bi bi-info-circle me-1"></i> Belum ada materi diupload.</div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- TAB TUGAS -->
                                        <div class="tab-pane fade" id="tugas-<?= $p['id'] ?>">
                                            <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalBuatTugas<?= $p['id'] ?>"><i class="bi bi-plus-lg me-1"></i> Buat Tugas</button>
                                            <?php 
                                            $qt = mysqli_prepare($koneksi, "SELECT * FROM tugas WHERE pertemuan_id = ?");
                                            mysqli_stmt_bind_param($qt, "i", $p['id']);
                                            mysqli_stmt_execute($qt);
                                            $res_t = mysqli_stmt_get_result($qt);
                                            if (mysqli_num_rows($res_t) > 0): 
                                                while($t = mysqli_fetch_assoc($res_t)): ?>
                                                    <div class="content-card mb-2">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="content-icon tugas"><i class="bi bi-clipboard-check"></i></div>
                                                            <div>
                                                                <div class="fw-bold text-dark"><?= e($t['judul']) ?></div>
                                                                <small class="text-danger fw-semibold"><i class="bi bi-clock me-1"></i> Deadline: <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></small>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex gap-2 flex-shrink-0">
                                                            <a href="nilai_tugas.php?tugas_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success" title="Nilai"><i class="bi bi-people"></i> Nilai</a>
                                                            <a href="hapus_konten.php?tipe=tugas&id=<?= $t['id'] ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus tugas ini?')" title="Hapus"><i class="bi bi-trash"></i></a>
                                                        </div>
                                                    </div>
                                                <?php endwhile; else: ?>
                                                <div class="alert alert-light border small py-2 mb-0"><i class="bi bi-info-circle me-1"></i> Belum ada tugas dibuat.</div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- TAB DAFTAR HADIR -->
                                        <div class="tab-pane fade" id="absensi-<?= $p['id'] ?>">
                                            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                                <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-calendar-check"></i> Sesi Daftar Hadir</h6>
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAbsen<?= $p['id'] ?>"><i class="bi bi-gear"></i> Atur Waktu</button>
                                            </div>
                                            <?php 
                                            $sekarang = date('Y-m-d H:i:s');
                                            $is_buka = false;
                                            if ($p['absensi_buka'] && $p['absensi_tutup']) {
                                                if ($sekarang >= $p['absensi_buka'] && $sekarang <= $p['absensi_tutup']) { $is_buka = true; }
                                            }
                                            ?>
                                            <div class="mb-3 small">
                                                <?php if ($p['absensi_buka'] && $p['absensi_tutup']): ?>
                                                    <div>Dibuka: <strong><?= date('d M Y, H:i', strtotime($p['absensi_buka'])) ?></strong></div>
                                                    <div>Ditutup: <strong><?= date('d M Y, H:i', strtotime($p['absensi_tutup'])) ?></strong></div>
                                                    <?php if ($is_buka): ?><span class="badge bg-success mt-2">Sedang Dibuka</span><?php else: ?><span class="badge bg-danger mt-2">Ditutup / Belum Dimulai</span><?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Waktu belum diatur</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-sm align-middle">
                                                    <thead class="table-light">
                                                        <tr><th>Nama Taruna</th><th class="text-center">Status</th><th class="text-center">Waktu</th></tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php 
                                                        $q_taruna = mysqli_query($koneksi, "SELECT t.id AS taruna_id, u.nama_lengkap FROM taruna t JOIN users u ON u.id = t.user_id WHERE u.status = 'aktif' ORDER BY u.nama_lengkap ASC");
                                                        while($tr = mysqli_fetch_assoc($q_taruna)):
                                                            $q_absen = mysqli_query($koneksi, "SELECT status, waktu_absen FROM absensi WHERE pertemuan_id = {$p['id']} AND taruna_id = {$tr['taruna_id']}");
                                                            $absen = mysqli_fetch_assoc($q_absen);
                                                        ?>
                                                            <tr>
                                                                <td><?= e($tr['nama_lengkap']) ?></td>
                                                                <td class="text-center">
                                                                    <?php if ($absen): ?>
                                                                        <span class="badge <?= $absen['status']=='Hadir'?'bg-success':($absen['status']=='Sakit'?'bg-warning text-dark':'bg-danger') ?>"><?= $absen['status'] ?></span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary">Belum Absen</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="text-center small text-muted"><?= $absen ? date('H:i', strtotime($absen['waktu_absen'])) : '-' ?></td>
                                                            </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- TAB KUIS -->
                                        <div class="tab-pane fade" id="kuis-<?= $p['id'] ?>">
                                            <div class="d-flex justify-content-between mb-3">
                                                <h6 class="fw-bold text-primary">Daftar Kuis</h6>
                                                <a href="buat_kuis.php?pertemuan_id=<?= $p['id'] ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Buat Kuis Baru</a>
                                            </div>
                                            <?php 
                                            $q_kuis = mysqli_query($koneksi, "SELECT * FROM kuis WHERE pertemuan_id = {$p['id']}");
                                            if (mysqli_num_rows($q_kuis) > 0):
                                                while($k = mysqli_fetch_assoc($q_kuis)): ?>
                                                    <div class="content-card mb-2">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="content-icon materi"><i class="bi bi-patch-question"></i></div>
                                                            <div>
                                                                <div class="fw-bold text-dark"><?= e($k['judul']) ?></div>
                                                                <small class="text-muted"><?= e($k['deskripsi']) ?></small>
                                                            </div>
                                                        </div>
                                                        <a href="detail_kuis.php?kuis_id=<?= $k['id'] ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-success">Kelola Soal & Nilai</a>
                                                    </div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2'>Belum ada kuis.</div>"; endif; ?>
                                        </div>

                                        <!-- TAB FORUM -->
                                        <div class="tab-pane fade" id="forum-<?= $p['id'] ?>">
                                            <div class="d-flex justify-content-between mb-3">
                                                <h6 class="fw-bold text-primary">Forum Diskusi</h6>
                                                <a href="buat_forum.php?mapel_id=<?= $mapel_id ?>&pertemuan_id=<?= $p['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Buat Topik</a>
                                            </div>
                                            <?php 
                                            $q_forum = mysqli_query($koneksi, "SELECT f.*, u.nama_lengkap FROM forum f JOIN users u ON u.id = f.user_id WHERE f.pertemuan_id = {$p['id']} ORDER BY f.created_at DESC");
                                            if (mysqli_num_rows($q_forum) > 0):
                                                while($f = mysqli_fetch_assoc($q_forum)): ?>
                                                    <div class="content-card mb-2">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="content-icon tugas"><i class="bi bi-chat-dots"></i></div>
                                                            <div>
                                                                <div class="fw-bold text-dark"><?= e($f['judul']) ?></div>
                                                                <small class="text-muted">Oleh: <?= e($f['nama_lengkap']) ?> • <?= date('d M Y', strtotime($f['created_at'])) ?></small>
                                                            </div>
                                                        </div>
                                                        <a href="<?= baseUrl() ?>/detail_forum.php?forum_id=<?= $f['id'] ?>&mapel_id=<?= $mapel_id ?>" class="btn btn-sm btn-outline-primary">Buka Diskusi</a>
                                                    </div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2'>Belum ada diskusi.</div>"; endif; ?>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <div>Belum ada pertemuan yang dibuat untuk kelas ini.</div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TOMBOL TAMBAH PERTEMUAN DI BAGIAN PALING BAWAH (Gaya SIBEDA) -->
            <div class="text-center mt-4 mb-5 animate-in">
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
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Tambah Pertemuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_pertemuan.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Pertemuan</label>
                        <input type="text" name="nama_pertemuan" class="form-control" placeholder="cth: Pertemuan 1: Pengantar" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL PER PERTEMUAN (LOOPING) ==================== -->
<?php 
mysqli_data_seek($list_pertemuan, 0); 
while ($p = mysqli_fetch_assoc($list_pertemuan)): 
?>
    <!-- Modal Upload Materi -->
    <div class="modal fade" id="modalUploadMateri<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Upload Materi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_upload_materi.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                        <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Materi</label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">File (PDF/DOC/PPT/ZIP)</label>
                            <input type="file" name="file_materi" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="submit" class="btn btn-primary">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Buat Tugas -->
    <div class="modal fade" id="modalBuatTugas<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Buat Tugas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_buat_tugas.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                        <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Judul Tugas</label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Instruksi</label>
                            <textarea name="instruksi" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Deadline</label>
                            <input type="datetime-local" name="deadline" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Atur Waktu Absensi -->
    <div class="modal fade" id="modalAbsen<?= $p['id'] ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Atur Waktu Daftar Hadir</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="proses_atur_absensi.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Waktu Buka</label>
                            <input type="datetime-local" name="absensi_buka" class="form-control" value="<?= $p['absensi_buka'] ? date('Y-m-d\TH:i:s', strtotime($p['absensi_buka'])) : '' ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Waktu Tutup</label>
                            <input type="datetime-local" name="absensi_tutup" class="form-control" value="<?= $p['absensi_tutup'] ? date('Y-m-d\TH:i:s', strtotime($p['absensi_tutup'])) : '' ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="submit" class="btn btn-primary w-100">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endwhile; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>