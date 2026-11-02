<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
if ($mapel_id <= 0) { header("Location: dashboard.php"); exit; }

$user_id = $_SESSION['user_id'];
// Ambil ID taruna
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'] ?? 0;

// Ambil info mapel & Dosen
$stmt = mysqli_prepare($koneksi, 
    "SELECT mp.id, mp.nama_mapel, mp.kode_mapel, u.nama_lengkap AS nama_dosen
     FROM mata_pelajaran mp
     JOIN pengampu p ON p.mapel_id = mp.id
     JOIN dosen d ON d.id = p.dosen_id
     JOIN users u ON u.id = d.user_id
     WHERE mp.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $mapel_id);
mysqli_stmt_execute($stmt);
$mapel = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mapel) { $_SESSION['error'] = "Kelas tidak ditemukan."; header("Location: dashboard.php"); exit; }

// Ambil Pertemuan
$stmt = mysqli_prepare($koneksi, "SELECT * FROM pertemuan WHERE mapel_id = ? ORDER BY tanggal ASC");
mysqli_stmt_bind_param($stmt, "i", $mapel_id);
mysqli_stmt_execute($stmt);
$list_pertemuan = mysqli_stmt_get_result($stmt);

$page_title  = 'Ruang Kelas Taruna';
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';

include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <div class="breadcrumb-modern">
                    <a href="dashboard.php">Dashboard</a> / <a href="dashboard.php">Dosen</a> / <span>Kelas</span>
                </div>
                <h1><?= e($mapel['nama_mapel']) ?></h1>
                <p>Dosen Pengampu: <strong><?= e($mapel['nama_dosen']) ?></strong></p>
            </div>

            <div class="accordion animate-in animate-delay-1" id="accordionTaruna">
                <?php if (mysqli_num_rows($list_pertemuan) > 0): ?>
                    <?php $no = 1; while ($p = mysqli_fetch_assoc($list_pertemuan)): ?>
                        <div class="accordion-item border-0 mb-3 shadow-sm" style="border-radius: var(--radius-md);">
                            <h2 class="accordion-header">
                                <button class="accordion-button fw-bold <?= $no > 1 ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapseT<?= $p['id'] ?>">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                            <?= $no++ ?>
                                        </div>
                                        <div>
                                            <div class="text-dark"><?= e($p['nama_pertemuan']) ?></div>
                                            <small class="text-muted fw-normal"><?= date('d M Y', strtotime($p['tanggal'])) ?></small>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapseT<?= $p['id'] ?>" class="accordion-collapse collapse <?= $no == 1 ? 'show' : '' ?>" data-bs-parent="#accordionTaruna">
                                <div class="accordion-body bg-white">
                                    
                                    <h6 class="fw-bold mb-3 border-bottom pb-2">Materi Pembelajaran</h6>
                                    <?php 
                                    $q_mat = mysqli_query($koneksi, "SELECT * FROM materi WHERE pertemuan_id = {$p['id']} ORDER BY created_at DESC");
                                    if (mysqli_num_rows($q_mat) > 0):
                                        while($m = mysqli_fetch_assoc($q_mat)): ?>
                                            <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded mb-2">
                                                <div><i class="bi bi-file-earmark-pdf text-danger"></i> <?= e($m['judul']) ?></div>
                                                <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>
                                            </div>
                                        <?php endwhile; 
                                    else: echo "<p class='small text-muted'>Belum ada materi.</p>"; endif; ?>

                                    <h6 class="fw-bold mb-3 mt-4 border-bottom pb-2">Tugas</h6>
                                    <?php 
                                    $q_tgs = mysqli_query($koneksi, "SELECT * FROM tugas WHERE pertemuan_id = {$p['id']} ORDER BY created_at DESC");
                                    if (mysqli_num_rows($q_tgs) > 0):
                                        while($t = mysqli_fetch_assoc($q_tgs)): 
                                            // Cek apakah taruna sudah kumpul
                                            $q_kumpul = mysqli_query($koneksi, "SELECT * FROM pengumpulan_tugas WHERE tugas_id = {$t['id']} AND taruna_id = $taruna_id");
                                            $kumpul = mysqli_fetch_assoc($q_kumpul);
                                        ?>
                                            <div class="border rounded p-3 mb-3" style="background: #f8f9fa;">
                                                <div class="d-flex justify-content-between mb-2">
                                                    <div class="fw-bold text-primary"><i class="bi bi-clipboard"></i> <?= e($t['judul']) ?></div>
                                                    <span class="badge bg-danger">Tenggat: <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></span>
                                                </div>
                                                <p class="small text-muted"><?= e($t['instruksi']) ?></p>
                                                
                                                <?php if ($kumpul): ?>
                                                    <div class="alert alert-success py-2 small mb-0">
                                                        <i class="bi bi-check-circle-fill"></i> <strong>Sudah dikumpulkan</strong> pada <?= date('d M Y, H:i', strtotime($kumpul['waktu_kumpul'])) ?>
                                                        <?php if($kumpul['nilai'] !== null): ?>
                                                            <br>Nilai: <strong><?= $kumpul['nilai'] ?></strong>
                                                        <?php else: ?>
                                                            <br><span class="text-muted">(Menunggu penilaian dosen)</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <!-- Form Upload Tugas Taruna -->
                                                    <form action="proses_kumpul_tugas.php" method="POST" enctype="multipart/form-data" class="d-flex gap-2">
                                                        <input type="hidden" name="tugas_id" value="<?= $t['id'] ?>">
                                                        <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                                                        <input type="file" name="file_jawaban" class="form-control form-control-sm" required>
                                                        <button type="submit" class="btn btn-sm btn-primary fw-bold text-nowrap">Kumpulkan</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endwhile; 
                                    else: echo "<p class='small text-muted'>Belum ada tugas.</p>"; endif; ?>

                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="alert-modern warning">Belum ada pertemuan di kelas ini.</div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>