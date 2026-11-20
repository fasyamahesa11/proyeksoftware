<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];

// 1. Ambil ID Taruna dan Jurusan
$stmt = mysqli_prepare($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id      = (int)($taruna['id'] ?? 0);
$jurusan_taruna = $taruna['jurusan'] ?? 'AVSEC';

// 2. Ambil materi yang hanya ada di kelas-kelas aktif untuk jurusan Taruna
$sql = "SELECT m.*, mp.nama_mapel, p.nama_pertemuan
        FROM materi m
        JOIN mata_pelajaran mp ON mp.id = m.mapel_id
        JOIN pertemuan p ON p.id = m.pertemuan_id
        JOIN kelas k ON k.id = m.kelas_id
        JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
        WHERE ta.status = 'aktif' 
          AND (mp.jurusan = 'Semua' OR mp.jurusan = ?)
        ORDER BY m.created_at DESC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "s", $jurusan_taruna);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Materi Saya'; $menu_active = 'materi';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1>Materi Pembelajaran</h1>
                <p>Kumpulan materi dari semua mata pelajaran Anda.</p>
            </div>

            <div class="row g-3 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($m = mysqli_fetch_assoc($result)): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card-modern h-100 d-flex flex-column">
                                
                                <!-- HEADER CARD: Badge Mapel & Tanggal -->
                                <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
                                    <!-- Badge Mapel dibuat agar teks panjang terpotong rapi -->
                                    <span class="badge bg-primary text-truncate" style="max-width: 70%; text-align: left; font-weight: 500;">
                                        <?= e($m['nama_mapel']) ?>
                                    </span>
                                    <small class="text-muted flex-shrink-0" style="font-size:0.75rem; margin-top: 2px;">
                                        <?= date('d M Y', strtotime($m['created_at'])) ?>
                                    </small>
                                </div>

                                <!-- Judul Materi -->
                                <h5 class="fw-bold mb-2" style="font-size:1.1rem; line-height: 1.4;"><?= e($m['judul']) ?></h5>
                                
                                <!-- Pertemuan -->
                                <small class="text-muted mb-3 d-block">
                                    <i class="bi bi-calendar-event"></i> <?= e($m['nama_pertemuan']) ?>
                                </small>
                                
                                <!-- Deskripsi -->
                                <p class="small text-muted flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?= e($m['deskripsi'] ?: 'Tidak ada deskripsi.') ?>
                                </p>
                                
                                <!-- Tombol Download -->
                                <a href="<?= baseUrl() ?>/uploads/materi/<?= e($m['file_path']) ?>" target="_blank" class="btn-modern primary w-100 mt-2 justify-content-center">
                                    <i class="bi bi-download"></i> Unduh Materi
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle-fill me-2"></i> Belum ada materi yang tersedia untuk jurusan <strong><?= e($jurusan_taruna) ?></strong>.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>