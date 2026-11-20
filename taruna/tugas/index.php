<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT id, jurusan FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna_row['id'] ?? 0;
$jurusan_taruna = $taruna_row['jurusan'] ?? 'AVSEC';

// Ambil semua tugas yang cocok jurusannya (Semua atau sesuai jurusan Taruna)
$sql = "SELECT t.*, mp.nama_mapel, p.nama_pertemuan, pt.nilai, pt.waktu_kumpul, pt.file_jawaban
        FROM tugas t
        JOIN mata_pelajaran mp ON mp.id = t.mapel_id
        JOIN pertemuan p ON p.id = t.pertemuan_id
        JOIN kelas k ON k.id = t.kelas_id
        JOIN tahun_ajaran ta ON ta.id = k.tahun_ajaran_id
        LEFT JOIN pengumpulan_tugas pt ON pt.tugas_id = t.id AND pt.taruna_id = $taruna_id
        WHERE ta.status = 'aktif'
          AND (mp.jurusan = 'Semua' OR mp.jurusan = ?)
        ORDER BY t.deadline ASC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "s", $jurusan_taruna);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Tugas Saya'; $menu_active = 'tugas';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Tambahan CSS Khusus untuk Card Tugas -->
<style>
    .task-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border-radius: 12px;
        overflow: hidden;
    }
    .task-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
    }
    .task-card .card-body {
        position: relative;
    }
    /* Garis warna di kiri */
    .task-card.border-pending { border-left: 5px solid #ffc107 !important; }
    .task-card.border-success { border-left: 5px solid #198754 !important; }
    .task-card.border-danger  { border-left: 5px solid #dc3545 !important; }
    
    .task-desc {
        display: -webkit-box;
        -webkit-line-clamp: 3; /* Batasi maksimal 3 baris */
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .badge-soft-primary { background-color: #e0e7ff; color: #3730a3; }
    .badge-soft-warning { background-color: #fef3c7; color: #92400e; }
    .badge-soft-success { background-color: #d1fae5; color: #065f46; }
    .badge-soft-danger  { background-color: #fee2e2; color: #991b1b; }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1 class="h3 fw-bold mb-1">Tugas Saya</h1>
                <p class="text-muted mb-0">Pantau tenggat waktu dan status pengumpulan tugas Anda.</p>
            </div>

            <div class="row g-4 animate-in animate-delay-1">
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($t = mysqli_fetch_assoc($result)): 
                        $is_terlambat = (date('Y-m-d H:i:s') > $t['deadline']);
                        $sudah_kumpul = !empty($t['waktu_kumpul']);
                        
                        // Tentukan warna border dan badge
                        if ($sudah_kumpul) {
                            $border_class = 'border-success';
                            $badge_class = 'badge-soft-success';
                            $status_text = '<i class="bi bi-check-circle-fill me-1"></i> Selesai';
                        } elseif ($is_terlambat) {
                            $border_class = 'border-danger';
                            $badge_class = 'badge-soft-danger';
                            $status_text = '<i class="bi bi-exclamation-triangle-fill me-1"></i> Terlewat';
                        } else {
                            $border_class = 'border-pending';
                            $badge_class = 'badge-soft-warning';
                            $status_text = '<i class="bi bi-clock-history me-1"></i> Belum Dikumpul';
                        }
                    ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="card task-card h-100 border-0 shadow-sm <?= $border_class ?>">
                                <div class="card-body d-flex flex-column p-4">
                                    
                                    <!-- Header: Mapel & Status -->
                                    <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
                                        <span class="badge badge-soft-primary rounded-pill px-3 py-1 text-truncate" style="max-width: 60%;" title="<?= e($t['nama_mapel']) ?>">
                                            <?= e($t['nama_mapel']) ?>
                                        </span>
                                        <span class="badge <?= $badge_class ?> rounded-pill px-3 py-1 text-nowrap">
                                            <?= $status_text ?>
                                        </span>
                                    </div>

                                    <!-- Judul Tugas -->
                                    <h5 class="fw-bold text-dark mb-2 lh-base"><?= e($t['judul']) ?></h5>

                                    <!-- Tenggat Waktu -->
                                    <div class="d-flex align-items-center mb-3 small <?= $is_terlambat && !$sudah_kumpul ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <i class="bi bi-calendar-event me-2"></i>
                                        <span>Tenggat: <?= date('d M Y, H:i', strtotime($t['deadline'])) ?></span>
                                    </div>

                                    <!-- Deskripsi (Dibatasi 3 baris) -->
                                    <p class="text-muted small task-desc mb-4 flex-grow-1">
                                        <?= e($t['instruksi']) ?>
                                    </p>
                                    
                                    <!-- Bagian Bawah: Info Pengumpulan / Tombol -->
                                    <div class="mt-auto pt-3 border-top">
                                        <?php if ($sudah_kumpul): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-2 small">
                                                <span class="text-muted"><i class="bi bi-cloud-check me-1"></i> Dikumpul:</span>
                                                <span class="fw-medium"><?= date('d M Y, H:i', strtotime($t['waktu_kumpul'])) ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <span class="text-muted"><i class="bi bi-star me-1"></i> Nilai:</span>
                                                <?php if ($t['nilai'] !== null): ?>
                                                    <span class="badge bg-primary fs-6 rounded-pill px-3"><?= $t['nilai'] ?></span>
                                                <?php else: ?>
                                                    <span class="text-warning fst-italic fw-bold">Menunggu penilaian</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <a href="<?= baseUrl() ?>/taruna/kelas.php?kelas_id=<?= $t['kelas_id'] ?>&mapel_id=<?= $t['mapel_id'] ?>#tugas-<?= $t['id'] ?>" class="btn btn-primary w-100 fw-bold py-2 shadow-sm d-flex justify-content-center align-items-center gap-2">
                                                <i class="bi bi-cloud-arrow-up"></i> Kumpulkan Tugas
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info border-0 shadow-sm d-flex align-items-center p-4">
                            <i class="bi bi-info-circle-fill fs-3 me-3 text-info"></i>
                            <div>
                                <h6 class="fw-bold mb-1">Belum Ada Tugas</h6>
                                <p class="mb-0 small">Saat ini belum ada tugas yang diberikan oleh dosen untuk Anda.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>