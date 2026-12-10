<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
if ($kelas_id <= 0) { header("Location: dashboard.php"); exit; }

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, 
    "SELECT k.id, k.kode_kelas, mp.nama_mapel, mp.deskripsi, mp.jurusan, mp.id AS mapel_id
     FROM kelas k
     JOIN mata_pelajaran mp ON mp.id = k.mapel_id
     JOIN dosen d ON d.id = k.dosen_id
     WHERE k.id = ? AND d.user_id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ii", $kelas_id, $user_id);
mysqli_stmt_execute($stmt);
$mapel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mapel) { $_SESSION['error'] = "Akses ditolak."; header("Location: dashboard.php"); exit; }

$jurusan_mapel = $mapel['jurusan'];
$filter_jurusan = ($jurusan_mapel === 'Semua') ? "" : "AND t.jurusan = '" . mysqli_real_escape_string($koneksi, $jurusan_mapel) . "'";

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
    
    /* CSS UNTUK KARTU AKTIVITAS */
    .activity-card {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 24px;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s;
        height: 100%;
        text-align: center;
        background: #fff;
    }
    .activity-card:hover {
        border-color: var(--primary);
        background: #f8fafc;
    }
    .activity-card.selected {
        border-color: var(--primary);
        background: #eff6ff;
    }
    .activity-card.disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }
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
                        <i class="bi bi-tag-fill me-1"></i> Jurusan: <?= e($jurusan_mapel) ?>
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
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show animate-in">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="accordion animate-in animate-delay-1" id="accordionPertemuan">
                <?php if (mysqli_num_rows($list_pertemuan) > 0): ?>
                    <?php $no = 1; while ($p = mysqli_fetch_assoc($list_pertemuan)): ?>
                        <div class="accordion-item">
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
                                    
                                    <?php if (!empty($p['deskripsi'])): ?>
                                        <div class="alert alert-primary bg-primary bg-opacity-10 border-0 mb-3" style="border-left: 4px solid #2563eb !important;">
                                            <div class="d-flex gap-2">
                                                <i class="bi bi-info-circle-fill text-primary fs-5"></i>
                                                <div>
                                                    <h6 class="fw-bold mb-1 text-primary">Deskripsi Materi</h6>
                                                    <p class="mb-0 small text-dark"><?= nl2br(e($p['deskripsi'])) ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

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
                                                <li class="nav-item"><button class="nav-link <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$p['ada_absensi']) ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#kuis-<?= $p['id'] ?>">Kuis</button></li>
                                            <?php endif; ?>
                                            <?php if ($p['ada_forum']): ?>
                                                <li class="nav-item"><button class="nav-link <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$p['ada_absensi'] && !$p['ada_kuis']) ? 'active' : '' ?>" data-bs-toggle="pill" data-bs-target="#forum-<?= $p['id'] ?>">Forum</button></li>
                                            <?php endif; ?>
                                        </ul>

                                        <div class="tab-content">
                                            <!-- KONTEN TAB (Materi, Tugas, Absensi, Kuis, Forum) TETAP SAMA -->
                                            <!-- Anda bisa copy-paste dari file sebelumnya, atau biarkan seperti ini -->
                                            
                                            <!-- TAB MATERI -->
                                            <?php if ($p['ada_materi']): ?>
                                            <div class="tab-pane fade show active" id="materi-<?= $p['id'] ?>">
                                                <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalUploadMateri<?= $p['id'] ?>"><i class="bi bi-upload me-1"></i> Upload Materi</button>
                                                <?php 
                                                $q_mat = mysqli_query($koneksi, "SELECT * FROM materi WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id} ORDER BY created_at DESC");
                                                if (mysqli_num_rows($q_mat) > 0): while($m = mysqli_fetch_assoc($q_mat)): ?>
                                                    <div class="content-card mb-2"><div class="d-flex align-items-center gap-3"><div class="content-icon materi"><i class="bi bi-file-earmark-pdf"></i></div><div><div class="fw-bold text-dark"><?= e($m['judul']) ?></div><small class="text-muted"><?= e($m['deskripsi']) ?></small></div></div><div class="d-flex gap-2"><?php if (!empty($m['url_lampiran'])): ?><a href="<?= e($m['url_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" title="Link Referensi"><i class="bi bi-link-45deg"></i></a><?php endif; ?><a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a><a href="hapus_konten.php?tipe=materi&id=<?= $m['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a></div></div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-0'>Belum ada materi.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB TUGAS -->
                                            <?php if ($p['ada_tugas']): ?>
                                            <div class="tab-pane fade <?= !$p['ada_materi'] ? 'show active' : '' ?>" id="tugas-<?= $p['id'] ?>">
                                                <button class="btn btn-sm btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalBuatTugas<?= $p['id'] ?>"><i class="bi bi-plus-lg me-1"></i> Buat Tugas</button>
                                                <?php 
                                                $qt = mysqli_prepare($koneksi, "SELECT * FROM tugas WHERE pertemuan_id = ? AND kelas_id = ?"); 
                                                mysqli_stmt_bind_param($qt, "ii", $p['id'], $kelas_id); 
                                                mysqli_stmt_execute($qt); 
                                                $res_t = mysqli_stmt_get_result($qt); 
                                                if (mysqli_num_rows($res_t) > 0): while($t = mysqli_fetch_assoc($res_t)): ?>
                                                    <div class="content-card mb-2"><div class="d-flex align-items-center gap-3"><div class="content-icon tugas"><i class="bi bi-clipboard-check"></i></div><div><div class="fw-bold text-dark"><?= e($t['judul']) ?></div><small class="text-danger fw-semibold"><i class="bi bi-clock me-1"></i> <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></small></div></div><div class="d-flex gap-2"><?php if (!empty($t['url_lampiran'])): ?><a href="<?= e($t['url_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" title="Link Referensi"><i class="bi bi-link-45deg"></i></a><?php endif; ?><a href="nilai_tugas.php?tugas_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-people"></i></a><a href="hapus_konten.php?tipe=tugas&id=<?= $t['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a></div></div>
                                                <?php endwhile; else: echo "<div class='alert alert-light border small py-2 mb-0'>Belum ada tugas.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB DAFTAR HADIR -->
                                            <?php if ($p['ada_absensi']): ?>
                                            <div class="tab-pane fade <?= (!$p['ada_materi'] && !$p['ada_tugas']) ? 'show active' : '' ?>" id="absensi-<?= $p['id'] ?>">
                                                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2"><h6 class="fw-bold mb-0 text-primary">Sesi Daftar Hadir</h6><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAbsen<?= $p['id'] ?>">Atur Waktu</button></div>
                                                <div class="table-responsive"><table class="table table-bordered table-sm align-middle"><thead class="table-light"><tr><th>Nama Taruna</th><th class="text-center">Status</th><th class="text-center">Waktu</th></tr></thead><tbody><?php $q_taruna = mysqli_query($koneksi, "SELECT t.id AS taruna_id, u.nama_lengkap FROM taruna t JOIN users u ON u.id = t.user_id WHERE u.status = 'aktif' $filter_jurusan ORDER BY u.nama_lengkap ASC"); if(mysqli_num_rows($q_taruna) > 0): while($tr = mysqli_fetch_assoc($q_taruna)): $q_absen = mysqli_query($koneksi, "SELECT status, waktu_absen FROM absensi WHERE pertemuan_id = {$p['id']} AND taruna_id = {$tr['taruna_id']}"); $absen = mysqli_fetch_assoc($q_absen); ?><tr><td><?= e($tr['nama_lengkap']) ?></td><td class="text-center"><?= $absen ? "<span class='badge bg-success'>{$absen['status']}</span>" : "<span class='badge bg-secondary'>Belum</span>" ?></td><td class="text-center small text-muted"><?= $absen ? date('H:i', strtotime($absen['waktu_absen'])) : '-' ?></td></tr><?php endwhile; else: echo "<tr><td colspan='3' class='text-center py-3 text-muted'>Tidak ada Taruna di jurusan ini.</td></tr>"; endif; ?></tbody></table></div>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB KUIS -->
                                            <?php if ($p['ada_kuis']): ?>
                                            <div class="tab-pane fade <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$p['ada_absensi']) ? 'show active' : '' ?>" id="kuis-<?= $p['id'] ?>">
                                                <div class="d-flex justify-content-between mb-3"><h6 class="fw-bold text-primary">Daftar Kuis</h6><a href="buat_kuis.php?pertemuan_id=<?= $p['id'] ?>&mapel_id=<?= $mapel['mapel_id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-primary">Buat Kuis Baru</a></div>
                                                <?php $q_kuis = mysqli_query($koneksi, "SELECT * FROM kuis WHERE pertemuan_id = {$p['id']} AND kelas_id = {$kelas_id}"); if (mysqli_num_rows($q_kuis) > 0): $now_kuis = date('Y-m-d H:i:s'); while($k = mysqli_fetch_assoc($q_kuis)):
                                                    $wb = $k['waktu_buka'] ?? null;
                                                    $wt = $k['waktu_tutup'] ?? null;
                                                    if (!empty($wb) && $now_kuis < $wb) {
                                                        $status_kuis_label = 'Belum Dibuka';
                                                        $status_kuis_badge = 'bg-warning text-dark';
                                                    } elseif (!empty($wt) && $now_kuis > $wt) {
                                                        $status_kuis_label = 'Ditutup';
                                                        $status_kuis_badge = 'bg-danger';
                                                    } else {
                                                        $status_kuis_label = 'Sedang Berjalan';
                                                        $status_kuis_badge = 'bg-success';
                                                    }
                                                ?><div class="content-card mb-2"><div class="d-flex align-items-center gap-3"><div class="content-icon materi"><i class="bi bi-patch-question"></i></div><div><div class="fw-bold text-dark d-flex align-items-center gap-2 flex-wrap"><?= e($k['judul']) ?> <span class="badge <?= $status_kuis_badge ?>"><?= e($status_kuis_label) ?></span></div><?php if (!empty($wb) || !empty($wt)): ?><small class="text-muted"><?= !empty($wb) ? 'Buka: ' . e(date('d M Y, H:i', strtotime($wb))) : '' ?><?= (!empty($wb) && !empty($wt)) ? ' &bull; ' : '' ?><?= !empty($wt) ? 'Tutup: ' . e(date('d M Y, H:i', strtotime($wt))) : '' ?></small><?php endif; ?></div></div><a href="detail_kuis.php?kuis_id=<?= $k['id'] ?>&kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-success">Kelola</a></div><?php endwhile; else: echo "<div class='alert alert-light border small py-2'>Belum ada kuis.</div>"; endif; ?>
                                            </div>
                                            <?php endif; ?>

                                            <!-- TAB FORUM -->
                                            <?php if ($p['ada_forum']): ?>
                                            <div class="tab-pane fade <?= (!$p['ada_materi'] && !$p['ada_tugas'] && !$p['ada_absensi'] && !$p['ada_kuis']) ? 'show active' : '' ?>" id="forum-<?= $p['id'] ?>">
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
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Pertemuan</label>
                        <input type="text" name="nama_pertemuan" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Deskripsi Materi (Opsional)</label>
                        <textarea name="deskripsi" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">URL Aktivitas / Link Referensi (Opsional)</label>
                        <input type="url" name="url_aktivitas" class="form-control" placeholder="https://zoom.us/... atau https://drive.google.com/...">
                        <small class="text-muted" style="font-size:0.7rem;">Contoh: Link Zoom meeting, Google Drive materi, atau video YouTube.</small>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary fw-bold">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== MODAL PILIH AKTIVITAS (PERBAIKAN KLIK) ==================== -->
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
                                <div class="activity-card <?= $p['ada_materi'] ? 'disabled' : '' ?>" onclick="toggleAktivitas(this, 'cb_materi_<?= $p['id'] ?>')">
                                    <i class="bi bi-file-earmark-text fs-1 text-primary mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Materi</h6>
                                    <?php if ($p['ada_materi']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="materi" id="cb_materi_<?= $p['id'] ?>" class="d-none" <?= $p['ada_materi'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Tugas -->
                            <div class="col-md-4">
                                <div class="activity-card <?= $p['ada_tugas'] ? 'disabled' : '' ?>" onclick="toggleAktivitas(this, 'cb_tugas_<?= $p['id'] ?>')">
                                    <i class="bi bi-clipboard-check fs-1 text-success mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Tugas</h6>
                                    <?php if ($p['ada_tugas']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="tugas" id="cb_tugas_<?= $p['id'] ?>" class="d-none" <?= $p['ada_tugas'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Daftar Hadir -->
                            <div class="col-md-4">
                                <div class="activity-card <?= $p['ada_absensi'] ? 'disabled' : '' ?>" onclick="toggleAktivitas(this, 'cb_absensi_<?= $p['id'] ?>')">
                                    <i class="bi bi-calendar-check fs-1 text-warning mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Daftar Hadir</h6>
                                    <?php if ($p['ada_absensi']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="absensi" id="cb_absensi_<?= $p['id'] ?>" class="d-none" <?= $p['ada_absensi'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Kuis -->
                            <div class="col-md-4">
                                <div class="activity-card <?= $p['ada_kuis'] ? 'disabled' : '' ?>" onclick="toggleAktivitas(this, 'cb_kuis_<?= $p['id'] ?>')">
                                    <i class="bi bi-patch-question fs-1 text-danger mb-2"></i>
                                    <h6 class="fw-bold text-dark mb-1">Kuis</h6>
                                    <?php if ($p['ada_kuis']): ?><span class="badge bg-success mt-2">Aktif</span><?php endif; ?>
                                </div>
                                <input type="checkbox" name="aktivitas[]" value="kuis" id="cb_kuis_<?= $p['id'] ?>" class="d-none" <?= $p['ada_kuis'] ? 'checked disabled' : '' ?>>
                            </div>

                            <!-- Kartu Forum -->
                            <div class="col-md-4">
                                <div class="activity-card <?= $p['ada_forum'] ? 'disabled' : '' ?>" onclick="toggleAktivitas(this, 'cb_forum_<?= $p['id'] ?>')">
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

    <!-- Modal Upload Materi, Tugas, Absen (Sama seperti sebelumnya) -->
    <div class="modal fade" id="modalUploadMateri<?= $p['id'] ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;"><form action="proses_upload_materi.php" method="POST" enctype="multipart/form-data"><div class="modal-body"><input type="hidden" name="mapel_id" value="<?= $mapel['mapel_id'] ?>"><input type="hidden" name="kelas_id" value="<?= $kelas_id ?>"><input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>"><div class="mb-3"><label class="form-label small fw-bold">Judul Materi</label><input type="text" name="judul" class="form-control" required></div><div class="mb-3"><label class="form-label small fw-bold">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="2"></textarea></div><div class="mb-3"><label class="form-label small fw-bold">File (PDF, DOCX, PPT, XLSX, CSV, JPG, ZIP, dll)</label><input type="file" name="file_materi[]" class="form-control" multiple required></div><div class="mb-3"><label class="form-label small fw-bold">URL Referensi Tambahan (Opsional)</label><input type="url" name="url_lampiran" class="form-control" placeholder="https://..."></div></div><div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary">Upload Semua</button></div></form></div></div></div>

    <div class="modal fade" id="modalBuatTugas<?= $p['id'] ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;"><form action="proses_buat_tugas.php" method="POST" enctype="multipart/form-data"><div class="modal-body"><input type="hidden" name="mapel_id" value="<?= $mapel['mapel_id'] ?>"><input type="hidden" name="kelas_id" value="<?= $kelas_id ?>"><input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>"><div class="mb-3"><label class="form-label small fw-bold">Judul Tugas</label><input type="text" name="judul" class="form-control" required></div><div class="mb-3"><label class="form-label small fw-bold">Instruksi</label><textarea name="instruksi" class="form-control" rows="3"></textarea></div><div class="mb-3"><label class="form-label small fw-bold">Deadline</label><input type="datetime-local" name="deadline" class="form-control" required></div><div class="mb-3"><label class="form-label small fw-bold">File Lampiran (Opsional)</label><input type="file" name="file_lampiran" class="form-control"></div><div class="mb-3"><label class="form-label small fw-bold">URL Lampiran / Referensi (Opsional)</label><input type="url" name="url_lampiran" class="form-control" placeholder="https://..."></div></div><div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div></div>

    <div class="modal fade" id="modalAbsen<?= $p['id'] ?>" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 20px;"><form action="proses_atur_absensi.php" method="POST"><div class="modal-body"><input type="hidden" name="pertemuan_id" value="<?= $p['id'] ?>"><input type="hidden" name="mapel_id" value="<?= $mapel['mapel_id'] ?>"><input type="hidden" name="kelas_id" value="<?= $kelas_id ?>"><div class="mb-3"><label class="form-label small fw-bold">Waktu Buka</label><input type="datetime-local" name="absensi_buka" class="form-control" value="<?= $p['absensi_buka'] ? date('Y-m-d\TH:i:s', strtotime($p['absensi_buka'])) : '' ?>" required></div><div class="mb-3"><label class="form-label small fw-bold">Waktu Tutup</label><input type="datetime-local" name="absensi_tutup" class="form-control" value="<?= $p['absensi_tutup'] ? date('Y-m-d\TH:i:s', strtotime($p['absensi_tutup'])) : '' ?>" required></div></div><div class="modal-footer border-0 pt-0"><button type="submit" class="btn btn-primary w-100">Simpan</button></div></form></div></div></div>
<?php endwhile; ?>

<!-- SCRIPT JAVASCRIPT UNTUK KLIK KARTU -->
<script>
function toggleAktivitas(element, checkboxId) {
    const checkbox = document.getElementById(checkboxId);
    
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