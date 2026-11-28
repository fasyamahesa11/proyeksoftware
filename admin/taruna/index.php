<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$keyword = trim($_GET['q'] ?? '');

$sql = "SELECT t.id, t.nit AS npm, t.angkatan, t.jurusan, 
               u.nama_lengkap, u.email, u.status, u.username, u.foto_profil
        FROM taruna t
        JOIN users u ON u.id = t.user_id";

if ($keyword !== '') {
    $sql .= " WHERE u.nama_lengkap LIKE ? OR t.nit LIKE ? OR u.email LIKE ?";
}
$sql .= " ORDER BY u.nama_lengkap ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($keyword !== '') {
    $search = "%$keyword%";
    mysqli_stmt_bind_param($stmt, "sss", $search, $search, $search);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title  = 'Kelola Taruna';
$menu_active = 'taruna';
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
                        <span>Taruna</span>
                    </div>
                    <h1 class="mb-0">Daftar Taruna</h1>
                </div>
                <a href="tambah.php" class="btn-modern primary mt-2 mt-md-0">
                    <i class="bi bi-plus-lg"></i> Tambah Taruna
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
                            <input type="text" name="q" class="form-control" placeholder="Cari nama, NPM, atau email..." value="<?= e($keyword) ?>">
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
                                <th class="py-3">Nama Lengkap</th>
                                <th class="py-3">NPM</th>
                                <th class="py-3">Angkatan / Jurusan</th>
                                <th class="py-3">Status</th>
                                <th width="150" class="text-center py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="text-center text-muted"><?= $no++ ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <?php if (!empty($row['foto_profil']) && file_exists(__DIR__ . '/../../uploads/profil/' . $row['foto_profil'])): ?>
                                                    <img src="<?= baseUrl() ?>/uploads/profil/<?= e($row['foto_profil']) ?>" alt="Foto" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;border:2px solid var(--border);">
                                                <?php else: ?>
                                                    <div style="width:36px;height:36px;border-radius:50%;background:var(--info);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.9rem;">
                                                        <?= strtoupper(substr($row['nama_lengkap'], 0, 1)) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-bold text-dark"><?= e($row['nama_lengkap']) ?></div>
                                                    <small class="text-muted" style="font-size:0.75rem;"><?= e($row['email']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e($row['npm'] ?: '-') ?></span></td>
                                        <td>
                                            <div class="text-dark small"><?= e($row['angkatan'] ?: '-') ?></div>
                                            <div class="text-muted" style="font-size:0.75rem;"><?= e($row['jurusan'] ?: '-') ?></div>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] === 'aktif'): ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php elseif ($row['status'] === 'pending'): ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus" onclick="konfirmasiHapus(<?= $row['id'] ?>, '<?= e($row['nama_lengkap']) ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                        Tidak ada data taruna ditemukan.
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
    if (confirm('Apakah Anda yakin ingin menghapus taruna "' + nama + '"?\nData akun login juga akan terhapus.')) {
        window.location.href = 'hapus.php?id=' + id;
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>