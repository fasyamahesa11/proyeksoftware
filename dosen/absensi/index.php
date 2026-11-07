<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil data dosen
$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosen_id = $dosen['id'] ?? 0;

// Ambil rekapan kehadiran dari semua kelas yang diampu dosen ini di tahun aktif
$sql = "SELECT a.waktu_absen, a.status, p.nama_pertemuan, p.tanggal, mp.nama_mapel, 
               u.nama_lengkap AS nama_taruna, t.nit
        FROM absensi a
        JOIN pertemuan p ON p.id = a.pertemuan_id
        JOIN mata_pelajaran mp ON mp.id = p.mapel_id
        JOIN kelas k ON k.mapel_id = mp.id AND k.tahun_ajaran_id = (SELECT id FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1)
        JOIN taruna t ON t.id = a.taruna_id
        JOIN users u ON u.id = t.user_id
        WHERE k.dosen_id = ?
        ORDER BY a.waktu_absen DESC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $dosen_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Daftar Hadir'; $menu_active = 'absensi';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1>Rekap Daftar Hadir</h1>
                <p>Pantau kehadiran Taruna dari seluruh kelas yang Anda ampu.</p>
            </div>

            <div class="card-modern animate-in animate-delay-1">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Taruna</th>
                                <th>Mata Pelajaran / Pertemuan</th>
                                <th>Waktu Absen</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($row['nama_taruna']) ?></div>
                                            <small class="text-muted">NPM: <?= e($row['nit']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary"><?= e($row['nama_mapel']) ?></div>
                                            <small class="text-muted"><?= e($row['nama_pertemuan']) ?></small>
                                        </td>
                                        <td><?= date('d M Y, H:i', strtotime($row['waktu_absen'])) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $row['status']=='Hadir'?'bg-success':($row['status']=='Sakit'?'bg-warning text-dark':'bg-danger') ?>">
                                                <?= $row['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted">Belum ada data absensi dari taruna.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>