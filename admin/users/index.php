<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Ambil semua user yang pendaftarannya perlu perhatian (pending atau taruna)
$sql = "SELECT id, nama_lengkap, username, email, role, status, created_at 
        FROM users 
        WHERE role != 'admin' 
        ORDER BY status ASC, created_at DESC"; // Pending di atas
$result = mysqli_query($koneksi, $sql);

$page_title  = 'Manajemen User';
$menu_active = 'users';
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
                    <span>Manajemen User</span>
                </div>
                <h1>Manajemen User & Pendaftar</h1>
                <p>Setujui pendaftaran Taruna baru atau kelola akun yang ada.</p>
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
                <div class="table-responsive">
                    <table class="table table-hover align-middle" style="border-color: var(--border);">
                        <thead style="background: var(--bg-body);">
                            <tr>
                                <th class="py-3">Nama & Email</th>
                                <th class="py-3">Role</th>
                                <th class="py-3">Tgl Daftar</th>
                                <th class="py-3 text-center">Status</th>
                                <th width="200" class="text-center py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($row['nama_lengkap']) ?></div>
                                            <div class="text-muted small">@<?= e($row['username']) ?> • <?= e($row['email']) ?></div>
                                        </td>
                                        <td><span class="badge bg-secondary text-uppercase"><?= e($row['role']) ?></span></td>
                                        <td class="small text-muted"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                                        <td class="text-center">
                                            <?php if ($row['status'] === 'pending'): ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Pending</span>
                                            <?php elseif ($row['status'] === 'aktif'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle"></i> Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($row['status'] === 'pending'): ?>
                                                <a href="aksi.php?id=<?= $row['id'] ?>&aksi=setujui" class="btn btn-sm btn-success fw-semibold">
                                                    <i class="bi bi-check-lg"></i> Setujui
                                                </a>
                                                <a href="aksi.php?id=<?= $row['id'] ?>&aksi=tolak" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak dan hapus pendaftaran ini?')">
                                                    <i class="bi bi-x-lg"></i>
                                                </a>
                                            <?php else: ?>
                                                <?php if ($row['status'] === 'aktif'): ?>
                                                    <a href="aksi.php?id=<?= $row['id'] ?>&aksi=blokir" class="btn btn-sm btn-outline-warning" onclick="return confirm('Nonaktifkan akun ini?')">Nonaktifkan</a>
                                                <?php else: ?>
                                                    <a href="aksi.php?id=<?= $row['id'] ?>&aksi=aktifkan" class="btn btn-sm btn-outline-success">Aktifkan</a>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center py-5">Belum ada data user.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>