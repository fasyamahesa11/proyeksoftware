<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$user_id = $_SESSION['user_id'];

// Ambil data absensi dari kelas dosen ini
$sql = "SELECT a.*, u.nama_lengkap AS nama_taruna, t.nit, p.nama_pertemuan, mp.nama_mapel
        FROM absensi a
        JOIN pertemuan p ON p.id = a.pertemuan_id
        JOIN mata_pelajaran mp ON mp.id = p.mapel_id
        JOIN pengampu pg ON pg.mapel_id = mp.id
        JOIN dosen d ON d.id = pg.dosen_id
        JOIN taruna t ON t.id = a.taruna_id
        JOIN users u ON u.id = t.user_id
        WHERE d.user_id = ?
        ORDER BY a.waktu_absen DESC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Absensi Saya'; $menu_active = 'absensi';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Rekap Absensi</h1>
                <p>Daftar kehadiran taruna dari kelas yang Anda ampu.</p>
            </div>

            <div class="card-modern animate-in animate-delay-1">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Taruna</th>
                                <th>Mata Pelajaran / Pertemuan</th>
                                <th>Waktu Absen</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($a = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?= e($a['nama_taruna']) ?></div>
                                            <small class="text-muted">NPM: <?= e($a['nit']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-primary"><?= e($a['nama_mapel']) ?></div>
                                            <small class="text-muted"><?= e($a['nama_pertemuan']) ?></small>
                                        </td>
                                        <td><?= date('d M Y, H:i', strtotime($a['waktu_absen'])) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $a['status']=='Hadir'?'bg-success':($a['status']=='Sakit'?'bg-warning text-dark':'bg-danger') ?>">
                                                <?= $a['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada data absensi dari taruna.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>