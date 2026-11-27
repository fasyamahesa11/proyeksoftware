<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$kelas_id = (int)$_GET['kelas_id'];
$user_id = $_SESSION['user_id'];

// 1. Validasi Kelas & Ambil Jurusan Mapel
$stmt = mysqli_prepare($koneksi, "
    SELECT mp.nama_mapel, mp.jurusan 
    FROM kelas k 
    JOIN mata_pelajaran mp ON mp.id = k.mapel_id 
    WHERE k.id = ? AND k.dosen_id = (SELECT id FROM dosen WHERE user_id = ?)
");
mysqli_stmt_bind_param($stmt, "ii", $kelas_id, $user_id);
mysqli_stmt_execute($stmt);
$kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$kelas) { header("Location: rekap_nilai.php"); exit; }

$jurusan_mapel = $kelas['jurusan'];
$filter_jurusan = ($jurusan_mapel === 'Semua') ? "" : "AND t.jurusan = '" . mysqli_real_escape_string($koneksi, $jurusan_mapel) . "'";

// 2. Ambil Taruna (Hanya yang Jurusannya Cocok, atau Semua Jika Mapel 'Semua')
$sql = "SELECT t.id AS taruna_id, u.nama_lengkap, t.nit,
        (SELECT AVG(nilai) FROM pengumpulan_tugas pt 
         JOIN tugas tgs ON tgs.id = pt.tugas_id 
         WHERE pt.taruna_id = t.id AND tgs.kelas_id = ? AND pt.nilai IS NOT NULL) as rata_tugas,
        (SELECT AVG(skor) FROM kuis_jawaban kj 
         JOIN kuis k ON k.id = kj.kuis_id 
         WHERE kj.taruna_id = t.id AND k.kelas_id = ?) as rata_kuis
        FROM taruna t
        JOIN users u ON u.id = t.user_id
        WHERE u.status = 'aktif' $filter_jurusan
        ORDER BY u.nama_lengkap ASC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "ii", $kelas_id, $kelas_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Nilai Kelas'; $menu_active = 'rekap_dosen';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <!-- Tombol Kembali di Atas -->
            <div class="mb-3 animate-in">
                <a href="rekap_nilai.php" class="btn btn-light border fw-bold">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Rekap Nilai
                </a>
            </div>

            <!-- Judul Halaman -->
            <div class="page-header animate-in mb-4">
                <h1 class="mb-1">Rekap Nilai: <?= e($kelas['nama_mapel']) ?></h1>
                <p class="mb-0">
                    <?php if ($jurusan_mapel === 'Semua'): ?>
                        <span class="badge bg-info"><i class="bi bi-globe"></i> Mata Pelajaran Umum (Semua Jurusan)</span>
                    <?php else: ?>
                        <span class="badge bg-primary"><i class="bi bi-mortarboard"></i> Jurusan: <?= e($jurusan_mapel) ?></span>
                    <?php endif; ?>
                </p>
            </div>

            <div class="card-modern animate-in">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Taruna</th>
                                <th>NPM</th>
                                <th class="text-center">Rata Tugas</th>
                                <th class="text-center">Rata Kuis</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($r = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="fw-bold"><?= e($r['nama_lengkap']) ?></td>
                                        <td><?= e($r['nit']) ?></td>
                                        <td class="text-center"><span class="badge bg-primary fs-6"><?= round($r['rata_tugas'] ?? 0) ?></span></td>
                                        <td class="text-center"><span class="badge bg-success fs-6"><?= round($r['rata_kuis'] ?? 0) ?></span></td>
                                        <td class="text-center">
                                            <button class="btn btn-sm btn-outline-primary" disabled>Detail</button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada Taruna di jurusan ini.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>