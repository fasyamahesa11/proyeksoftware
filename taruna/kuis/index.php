<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

// 1. Ambil ID Taruna & Jurusan
$stmt = mysqli_prepare($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'] ?? 0;
$jurusan_taruna = $taruna['jurusan'] ?? 'Semua';

// 2. Ambil Tahun Ajaran Aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = $ta['id'] ?? 0;

// 3. Filter Jurusan
$filter_jurusan = ($jurusan_taruna === 'Semua') ? "" : "AND (mp.jurusan = 'Semua' OR mp.jurusan = '$jurusan_taruna')";

// ==========================================
// AMBIL DATA KUIS
// ==========================================
$sql_kuis = "SELECT k.*, mp.nama_mapel, p.nama_pertemuan, kj.skor, kj.waktu_selesai
             FROM kuis k
             JOIN mata_pelajaran mp ON mp.id = k.mapel_id
             JOIN pertemuan p ON p.id = k.pertemuan_id
             JOIN kelas kl ON kl.id = k.kelas_id
             LEFT JOIN kuis_jawaban kj ON kj.kuis_id = k.id AND kj.taruna_id = $taruna_id
             WHERE kl.tahun_ajaran_id = ? $filter_jurusan
             ORDER BY k.created_at DESC";
$stmt = mysqli_prepare($koneksi, $sql_kuis);
mysqli_stmt_bind_param($stmt, "i", $ta_id);
mysqli_stmt_execute($stmt);
$result_kuis = mysqli_stmt_get_result($stmt);

// ==========================================
// AMBIL DATA FORUM
// ==========================================
$sql_forum = "SELECT f.*, mp.nama_mapel, p.nama_pertemuan, u.nama_lengkap AS nama_pembuat
              FROM forum f
              JOIN mata_pelajaran mp ON mp.id = f.mapel_id
              JOIN pertemuan p ON p.id = f.pertemuan_id
              JOIN kelas kl ON kl.id = f.kelas_id
              JOIN users u ON u.id = f.user_id
              WHERE kl.tahun_ajaran_id = ? $filter_jurusan
              ORDER BY f.created_at DESC";
$stmt = mysqli_prepare($koneksi, $sql_forum);
mysqli_stmt_bind_param($stmt, "i", $ta_id);
mysqli_stmt_execute($stmt);
$result_forum = mysqli_stmt_get_result($stmt);

$page_title = 'Asesmen & Forum'; $menu_active = 'kuis';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1>Asesmen & Forum</h1>
                <p>Daftar asesmen (kuis) dan forum diskusi dari semua mata pelajaran Anda.</p>
            </div>

            <!-- SECTION 1: ASESMEN (KUIS) -->
            <div class="mb-5 animate-in animate-delay-1">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-patch-question text-primary"></i> Asesmen (Kuis)
                </h5>
                
                <div class="row g-3">
                    <?php if (mysqli_num_rows($result_kuis) > 0): ?>
                        <?php while($k = mysqli_fetch_assoc($result_kuis)): 
                            $sudah_selesai = ($k['skor'] !== null);
                        ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card-modern h-100 d-flex flex-column <?= $sudah_selesai ? 'border-top border-4 border-success' : 'border-top border-4 border-warning' ?>" style="border-top-width: 4px !important;">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge bg-primary"><?= e($k['nama_mapel']) ?></span>
                                        <small class="text-muted" style="font-size:0.75rem;"><?= e($k['nama_pertemuan']) ?></small>
                                    </div>
                                    <h5 class="fw-bold mb-2"><?= e($k['judul']) ?></h5>
                                    <p class="small text-muted flex-grow-1"><?= e($k['deskripsi'] ?: 'Tidak ada deskripsi.') ?></p>
                                    
                                    <?php if ($sudah_selesai): ?>
                                        <div class="bg-success bg-opacity-10 text-success p-3 rounded mt-2 text-center">
                                            <div style="font-size:0.8rem;">Skor Anda:</div>
                                            <div style="font-size:1.8rem; font-weight:800; line-height:1;"><?= $k['skor'] ?><span style="font-size:1rem; font-weight:500;">/100</span></div>
                                            <small style="font-size:0.7rem;"><?= date('d M Y, H:i', strtotime($k['waktu_selesai'])) ?></small>
                                        </div>
                                    <?php else: ?>
                                        <a href="<?= baseUrl() ?>/taruna/kerjakan_kuis.php?kuis_id=<?= $k['id'] ?>&kelas_id=<?= $k['kelas_id'] ?>" class="btn-modern primary w-100 mt-2 justify-content-center">
                                            <i class="bi bi-pencil-square"></i> Kerjakan Sekarang
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12"><div class="alert alert-info"><i class="bi bi-info-circle-fill me-2"></i> Belum ada asesmen yang tersedia.</div></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SECTION 2: FORUM DISKUSI -->
            <div class="animate-in animate-delay-2">
                <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                    <i class="bi bi-chat-dots text-info"></i> Forum Diskusi
                </h5>
                
                <div class="row g-3">
                    <?php if (mysqli_num_rows($result_forum) > 0): ?>
                        <?php while($f = mysqli_fetch_assoc($result_forum)): ?>
                            <div class="col-md-6">
                                <div class="card-modern h-100 d-flex flex-column">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="badge bg-info text-white"><?= e($f['nama_mapel']) ?></span>
                                        <small class="text-muted" style="font-size:0.75rem;"><?= e($f['nama_pertemuan']) ?></small>
                                    </div>
                                    <h6 class="fw-bold mb-1"><?= e($f['judul']) ?></h6>
                                    <small class="text-muted mb-3 d-block">
                                        Oleh: <?= e($f['nama_pembuat']) ?> • <?= date('d M Y', strtotime($f['created_at'])) ?>
                                    </small>
                                    <p class="small text-muted flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?= e($f['isi']) ?>
                                    </p>
                                    <a href="<?= baseUrl() ?>/detail_forum.php?forum_id=<?= $f['id'] ?>&kelas_id=<?= $f['kelas_id'] ?>" class="btn-modern outline w-100 mt-3 justify-content-center">
                                        <i class="bi bi-chat-square-text"></i> Buka Diskusi
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12"><div class="alert alert-info"><i class="bi bi-info-circle-fill me-2"></i> Belum ada forum diskusi yang tersedia.</div></div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>