<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$keyword = trim($_GET['q'] ?? '');

// Ambil mapel + jumlah dosen pengampu
$sql = "SELECT mp.*, 
               (SELECT COUNT(*) FROM pengampu p WHERE p.mapel_id = mp.id) AS total_pengampu
        FROM mata_pelajaran mp";

if ($keyword !== '') {
    $sql .= " WHERE mp.nama_mapel LIKE ? OR mp.kode_mapel LIKE ?";
}
$sql .= " ORDER BY mp.nama_mapel ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($keyword !== '') {
    $search = "%$keyword%";
    mysqli_stmt_bind_param($stmt, "ss", $search, $search);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title  = 'Mata Pelajaran';
$menu_active = 'mapel';
$branding    = require __DIR__ . '/../../config/branding.php';

include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="app-content">
            
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 animate-in">
                <div>
                    <div class="breadcrumb-modern mb-1">
                        <a href="<?= baseUrl() ?>/admin/dashboard.php">Beranda</a>
                        <span class="sep">/</span>
                        <span>Data Master</span>
                        <span class="sep">/</span>
                        <span>Mata Pelajaran</span>
                    </div>
                    <h1 class="mb-0">Daftar Mata Pelajaran</h1>
                </div>
                <a href="tambah.php" class="btn-modern primary mt-2 mt-md-0">
                    <i class="bi bi-plus-lg"></i> Tambah Mapel
                </a>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert-modern success animate-in">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div><?= $_SESSION['success'] ?></div>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert-modern danger animate-in">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div><?= $_SESSION['error'] ?></div>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="card-modern animate-in animate-delay-1">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <form action="" method="GET" class="d-flex gap-2" style="max-width: 350px; width: 100%;">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" name="q" class="form-control" placeholder="Cari mapel atau kode..." value="<?= e($keyword) ?>">
                        </div>
                        <button type="submit" class="btn-modern outline px-3">Cari</button>
                    </form>
                    
                    <?php if ($keyword !== ''): ?>
                        <a href="index.php" class="text-danger small text-decoration-none">
                            <i class="bi bi-x-circle"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle" style="border-color: var(--border);">
                        <thead style="background: var(--bg-body);">
                            <tr>
                                <th width="50" class="text-center py-3">No</th>
                                <th class="py-3">Kode</th>
                                <th class="py-3">Nama Mata Pelajaran</th>
                                <th class="py-3">Deskripsi</th>
                                <th class="py-3 text-center">Pengampu</th>
                                <th width="150" class="text-center py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $no++ ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= e($row['kode_mapel']) ?></span></td>
                                        <td class="fw-bold text-dark"><?= e($row['nama_mapel']) ?></td>
                                        <td class="text-muted small" style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                            <?= e($row['deskripsi'] ?: '-') ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge" style="background:var(--primary);">
                                                <?= $row['total_pengampu'] ?> Dosen
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus" onclick="konfirmasiHapus(<?= $row['id'] ?>, '<?= e($row['nama_mapel']) ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                        Tidak ada data mata pelajaran.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function konfirmasiHapus(id, nama) {
    if (confirm('Hapus mata pelajaran "' + nama + '"?\nRelasi pengampu dengan dosen juga akan terhapus.')) {
        window.location.href = 'hapus.php?id=' + id;
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>