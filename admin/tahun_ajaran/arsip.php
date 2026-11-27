<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$ta_id = isset($_GET['ta_id']) ? (int)$_GET['ta_id'] : 0;

// Jika tidak ada ta_id, langsung alihkan ke halaman Tahun Ajaran
if ($ta_id <= 0) {
    header("Location: index.php");
    exit;
}

// =============================================
// DETAIL TAHUN AJARAN
// =============================================
$q_ta = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE id = $ta_id");
$ta = mysqli_fetch_assoc($q_ta);

if (!$ta) { header("Location: index.php"); exit; }

// Statistik
$total_kelas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM kelas WHERE tahun_ajaran_id = $ta_id"))['c'];
$total_materi = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM materi m JOIN kelas k ON k.id = m.kelas_id WHERE k.tahun_ajaran_id = $ta_id"))['c'];
$total_tugas = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE k.tahun_ajaran_id = $ta_id"))['c'];
$total_kuis = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS c FROM kuis ku JOIN kelas k ON k.id = ku.kelas_id WHERE k.tahun_ajaran_id = $ta_id"))['c'];

// Ambil Kelas
$q_kelas = mysqli_query($koneksi, "
    SELECT k.id, k.kode_kelas, 
           COALESCE(k.batch, 'Semua') AS batch,
           mp.nama_mapel, 
           u.nama_lengkap AS nama_dosen
    FROM kelas k
    JOIN mata_pelajaran mp ON mp.id = k.mapel_id
    LEFT JOIN dosen d ON d.id = k.dosen_id
    LEFT JOIN users u ON u.id = d.user_id
    WHERE k.tahun_ajaran_id = $ta_id
    ORDER BY mp.nama_mapel ASC
");

$page_title = 'Detail Arsip Tahun Ajaran'; $menu_active = 'tahun_ajaran';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <!-- TOMBOL KEMBALI KE TAHUN AJARAN (BUKAN ARSIP) -->
            <div class="mb-3 animate-in">
                <a href="index.php" class="text-decoration-none text-muted">
                    <i class="bi bi-arrow-left"></i> Kembali ke Tahun Ajaran
                </a>
            </div>

            <div class="page-header animate-in mb-4">
                <h1>Tahun Ajaran <?= e($ta['tahun']) ?> (<?= e($ta['semester']) ?>)</h1>
                <p class="mb-0">
                    Status: 
                    <span class="badge <?= $ta['status'] == 'aktif' ? 'bg-success' : 'bg-secondary' ?>">
                        <?= $ta['status'] == 'aktif' ? 'Aktif' : 'Arsip (Read-Only)' ?>
                    </span>
                </p>
            </div>

            <!-- Statistik -->
            <div class="row g-3 mb-4 animate-in animate-delay-1">
                <div class="col-md-3">
                    <div class="card-modern text-center">
                        <div class="fs-3 fw-bold text-primary"><?= $total_kelas ?></div>
                        <small class="text-muted">Kelas</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-modern text-center">
                        <div class="fs-3 fw-bold text-primary"><?= $total_materi ?></div>
                        <small class="text-muted">Materi</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-modern text-center">
                        <div class="fs-3 fw-bold text-primary"><?= $total_tugas ?></div>
                        <small class="text-muted">Tugas</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card-modern text-center">
                        <div class="fs-3 fw-bold text-primary"><?= $total_kuis ?></div>
                        <small class="text-muted">Kuis</small>
                    </div>
                </div>
            </div>

            <!-- Tabel Kelas -->
            <div class="card-modern animate-in animate-delay-2">
                <h5 class="fw-bold mb-3"><i class="bi bi-door-open text-primary me-2"></i> Daftar Kelas</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kode Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Dosen Pengampu</th>
                                <th>Batch</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($q_kelas) > 0): ?>
                                <?php while($k = mysqli_fetch_assoc($q_kelas)): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?= e($k['kode_kelas']) ?></span></td>
                                        <td class="fw-bold"><?= e($k['nama_mapel']) ?></td>
                                        <td>
                                            <?php if ($k['nama_dosen']): ?>
                                                <span class="badge bg-primary"><?= e($k['nama_dosen']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic">Tidak ada dosen</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($k['batch']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada kelas di tahun ajaran ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>