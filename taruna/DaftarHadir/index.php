<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('taruna');

$user_id = $_SESSION['user_id'];
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

// Ambil riwayat absensi
$sql = "SELECT a.*, p.nama_pertemuan, mp.nama_mapel
        FROM absensi a
        JOIN pertemuan p ON p.id = a.pertemuan_id
        JOIN mata_pelajaran mp ON mp.id = p.mapel_id
        WHERE a.taruna_id = $taruna_id
        ORDER BY a.waktu_absen DESC";
$result = mysqli_query($koneksi, $sql);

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
                <h1>Riwayat Kehadiran</h1>
                <p>Daftar kehadiran Anda di setiap pertemuan.</p>
            </div>

            <div class="card-modern animate-in animate-delay-1">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Mata Pelajaran</th>
                                <th>Pertemuan</th>
                                <th>Waktu Absen</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($a = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="fw-bold"><?= e($a['nama_mapel']) ?></td>
                                        <td><?= e($a['nama_pertemuan']) ?></td>
                                        <td><?= date('d M Y, H:i', strtotime($a['waktu_absen'])) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $a['status']=='Hadir'?'bg-success':($a['status']=='Sakit'?'bg-warning text-dark':'bg-danger') ?>">
                                                <?= $a['status'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada riwayat absensi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>