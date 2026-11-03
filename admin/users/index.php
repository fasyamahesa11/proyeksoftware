<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Tangkap parameter filter
$filter_role = $_GET['role'] ?? '';
$filter_status = $_GET['status'] ?? '';
$keyword = trim($_GET['q'] ?? '');

// Bangun Query Dinamis
$sql = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = "";

if (!empty($filter_role)) {
    $sql .= " AND role = ?";
    $params[] = $filter_role;
    $types .= "s";
}
if (!empty($filter_status)) {
    $sql .= " AND status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
if (!empty($keyword)) {
    $sql .= " AND (nama_lengkap LIKE ? OR username LIKE ? OR email LIKE ? OR no_induk LIKE ?)";
    $search = "%$keyword%";
    $params[] = $search; $params[] = $search; $params[] = $search; $params[] = $search;
    $types .= "ssss";
}

$sql .= " ORDER BY status ASC, created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Manajemen User'; $menu_active = 'users';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <h1>Manajemen User</h1>
                <p>Kelola akun Admin, Dosen, dan Taruna dalam satu tempat.</p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <!-- BAGIAN FILTER & PENCARIAN -->
            <div class="card-modern mb-4 animate-in animate-delay-1">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Cari Nama / Username / Email / NIP-NPM</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                            <input type="text" name="q" class="form-control" value="<?= e($keyword) ?>" placeholder="Ketik kata kunci...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Filter Role</label>
                        <select name="role" class="form-select">
                            <option value="">Semua Role</option>
                            <option value="admin" <?= $filter_role=='admin'?'selected':'' ?>>Admin</option>
                            <option value="dosen" <?= $filter_role=='dosen'?'selected':'' ?>>Dosen</option>
                            <option value="taruna" <?= $filter_role=='taruna'?'selected':'' ?>>Taruna</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold">Filter Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="pending" <?= $filter_status=='pending'?'selected':'' ?>>Pending (Menunggu)</option>
                            <option value="aktif" <?= $filter_status=='aktif'?'selected':'' ?>>Aktif</option>
                            <option value="nonaktif" <?= $filter_status=='nonaktif'?'selected':'' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 fw-bold">Terapkan</button>
                        <a href="index.php" class="btn btn-light border w-50" title="Reset Filter"><i class="bi bi-arrow-clockwise"></i></a>
                    </div>
                </form>
            </div>

            <!-- TABEL USER -->
            <div class="card-modern animate-in animate-delay-2">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nama & Kontak</th>
                                <th>Role</th>
                                <th>No. Induk</th>
                                <th>Tgl Daftar</th>
                                <th class="text-center">Status</th>
                                <th width="180" class="text-center">Aksi</th>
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
                                        <td><?= e($row['no_induk'] ?: '-') ?></td>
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
                                                <a href="aksi.php?id=<?= $row['id'] ?>&aksi=setujui" class="btn btn-sm btn-success fw-semibold" onclick="return confirm('Setujui akun ini?')">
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
                                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i> Tidak ada user yang cocok dengan filter.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>