<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Ambil semua dosen dan mapel yang diampu
$sql = "SELECT d.id AS dosen_id, u.nama_lengkap, d.nip,
               GROUP_CONCAT(mp.nama_mapel SEPARATOR '||') AS daftar_mapel,
               GROUP_CONCAT(mp.kode_mapel SEPARATOR '||') AS kode_mapel,
               COUNT(p.mapel_id) AS total_mapel
        FROM dosen d
        JOIN users u ON u.id = d.user_id
        LEFT JOIN pengampu p ON p.dosen_id = d.id
        LEFT JOIN mata_pelajaran mp ON mp.id = p.mapel_id
        GROUP BY d.id
        ORDER BY u.nama_lengkap ASC";

$result = mysqli_query($koneksi, $sql);

$page_title  = 'Pengampu Mapel';
$menu_active = 'pengampu';
$branding    = require __DIR__ . '/../../config/branding.php';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <div class="breadcrumb-modern">
                    <a href="<?= baseUrl() ?>/admin/dashboard.php">Beranda</a>
                    <span class="sep">/</span>
                    <span>Data Master</span>
                    <span class="sep">/</span>
                    <span>Pengampu</span>
                </div>
                <h1>Dosen & Mata Pelajaran</h1>
                <p>Atur mata pelajaran yang diampu oleh masing-masing dosen.</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert-modern success animate-in"><i class="bi bi-check-circle-fill"></i> <?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="card-modern animate-in animate-delay-1">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead style="background: var(--bg-body);">
                            <tr>
                                <th class="py-3">Nama Dosen</th>
                                <th class="py-3">NIP</th>
                                <th class="py-3">Mata Pelajaran Diampu</th>
                                <th class="text-center py-3" width="100">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="fw-bold"><?= e($row['nama_lengkap']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= e($row['nip']) ?></span></td>
                                        <td>
                                            <?php if ($row['total_mapel'] > 0): ?>
                                                <div class="d-flex flex-wrap gap-1">
                                                    <?php 
                                                    $mapels = explode('||', $row['daftar_mapel']);
                                                    $kodes  = explode('||', $row['kode_mapel']);
                                                    foreach ($mapels as $i => $m): 
                                                    ?>
                                                        <span class="badge" style="background:rgba(13,71,161,0.1);color:var(--primary);font-weight:500;">
                                                            <?= e($kodes[$i]) ?> - <?= e($m) ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small fst-italic">Belum ada mapel</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="atur.php?dosen_id=<?= $row['dosen_id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-gear-fill"></i> Atur
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-5">Belum ada data dosen.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>