<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Tangkap parameter filter
$filter_role    = $_GET['role'] ?? '';
$filter_status  = $_GET['status'] ?? '';
$filter_tahun   = $_GET['tahun'] ?? '';
$filter_jurusan = $_GET['jurusan'] ?? '';
$keyword        = trim($_GET['q'] ?? '');

// Bangun Query Dinamis (Gunakan LEFT JOIN untuk taruna agar bisa filter tahun/jurusan)
$sql = "SELECT u.*, t.nit AS npm, t.angkatan, t.jurusan 
        FROM users u
        LEFT JOIN taruna t ON t.user_id = u.id
        WHERE 1=1";
$params = [];
$types = "";

if (!empty($filter_role)) {
    $sql .= " AND u.role = ?";
    $params[] = $filter_role;
    $types .= "s";
}
if (!empty($filter_status)) {
    $sql .= " AND u.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
if (!empty($filter_tahun)) {
    $sql .= " AND t.angkatan = ?";
    $params[] = $filter_tahun;
    $types .= "s";
}
if (!empty($filter_jurusan)) {
    $sql .= " AND t.jurusan = ?";
    $params[] = $filter_jurusan;
    $types .= "s";
}
if (!empty($keyword)) {
    $sql .= " AND (u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.no_induk LIKE ?)";
    $search = "%$keyword%";
    $params[] = $search; $params[] = $search; $params[] = $search; $params[] = $search;
    $types .= "ssss";
}

$sql .= " ORDER BY u.status ASC, u.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Ambil daftar angkatan unik untuk dropdown (dari tabel taruna)
$q_angkatan = mysqli_query($koneksi, "SELECT DISTINCT angkatan FROM taruna WHERE angkatan IS NOT NULL ORDER BY angkatan DESC");

$page_title = 'Manajemen User'; $menu_active = 'users';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Tambahan CSS Khusus untuk merapikan tampilan (bisa dipindah ke file CSS utama) -->
<style>
    .table-custom th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        color: #6c757d;
        background-color: #f8f9fa;
        border-bottom: 2px solid #e9ecef;
    }
    .table-custom td {
        vertical-align: middle;
        padding: 1rem 0.75rem;
    }
    .user-info .name { font-weight: 600; color: #212529; }
    .user-info .contact { font-size: 0.85rem; color: #6c757d; }
    .badge-role { font-size: 0.75rem; padding: 0.4em 0.8em; font-weight: 600; }
    .filter-card { border-radius: 12px; border: 1px solid #e9ecef; }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            
            <!-- Page Header -->
            <div class="page-header animate-in mb-4 d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 fw-bold mb-1">Manajemen User</h1>
                    <p class="text-muted mb-0">Kelola akun Admin, Dosen, dan Taruna dalam satu tempat.</p>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <!-- FILTER & PENCARIAN -->
            <div class="card border-0 shadow-sm mb-4 animate-in animate-delay-1" style="border-radius: 12px;">
                <div class="card-body p-4">
                    <form method="GET" class="row g-3">
                        <!-- Baris 1: Input Fields -->
                        <div class="col-xl-3 col-lg-4 col-md-6">
                            <label class="form-label small fw-bold text-muted">Pencarian</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" class="form-control border-start-0 ps-0" value="<?= e($keyword) ?>" placeholder="Nama, Username, NPM...">
                            </div>
                        </div>
                        <div class="col-xl-2 col-lg-2 col-md-6">
                            <label class="form-label small fw-bold text-muted">Role</label>
                            <select name="role" class="form-select">
                                <option value="">Semua Role</option>
                                <option value="admin" <?= $filter_role=='admin'?'selected':'' ?>>Admin</option>
                                <option value="dosen" <?= $filter_role=='dosen'?'selected':'' ?>>Dosen</option>
                                <option value="taruna" <?= $filter_role=='taruna'?'selected':'' ?>>Taruna</option>
                            </select>
                        </div>
                        <div class="col-xl-2 col-lg-2 col-md-6">
                            <label class="form-label small fw-bold text-muted">Status</label>
                            <select name="status" class="form-select">
                                <option value="">Semua Status</option>
                                <option value="pending" <?= $filter_status=='pending'?'selected':'' ?>>Pending</option>
                                <option value="aktif" <?= $filter_status=='aktif'?'selected':'' ?>>Aktif</option>
                                <option value="nonaktif" <?= $filter_status=='nonaktif'?'selected':'' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-xl-2 col-lg-2 col-md-6">
                            <label class="form-label small fw-bold text-muted">Angkatan</label>
                            <select name="tahun" class="form-select">
                                <option value="">Semua Angkatan</option>
                                <?php while($a = mysqli_fetch_assoc($q_angkatan)): ?>
                                    <option value="<?= e($a['angkatan']) ?>" <?= $filter_tahun==$a['angkatan']?'selected':'' ?>>
                                        <?= e($a['angkatan']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-xl-3 col-lg-2 col-md-6">
                            <label class="form-label small fw-bold text-muted">Jurusan</label>
                            <select name="jurusan" class="form-select">
                                <option value="">Semua Jurusan</option>
                                <option value="AVSEC" <?= $filter_jurusan=='AVSEC'?'selected':'' ?>>AVSEC</option>
                                <option value="Airlines Crew" <?= $filter_jurusan=='Airlines Crew'?'selected':'' ?>>Airlines Crew</option>
                            </select>
                        </div>

                        <!-- Baris 2: Tombol Aksi (Dipisah agar tidak sesak) -->
                        <div class="col-12 d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="index.php" class="btn btn-light border px-4 fw-semibold" title="Reset Filter">
                                <i class="bi bi-arrow-clockwise me-1"></i> Reset
                            </a>
                            <button type="submit" class="btn btn-primary px-4 fw-bold text-nowrap">
                                <i class="bi bi-funnel me-1"></i> Terapkan Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TABEL USER -->
            <div class="card card-modern animate-in animate-delay-2 border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-custom mb-0">
                            <thead>
                                <tr>
                                    <th width="30%">Nama & Kontak</th>
                                    <th width="10%">Role</th>
                                    <th width="20%">No. Induk / NPM</th>
                                    <th width="15%">Tgl Daftar</th>
                                    <th width="10%" class="text-center">Status</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td>
                                                <div class="user-info">
                                                    <div class="name"><?= e($row['nama_lengkap']) ?></div>
                                                    <div class="contact"><i class="bi bi-at"></i> <?= e($row['username']) ?> &bull; <i class="bi bi-envelope"></i> <?= e($row['email']) ?></div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php 
                                                    // Color coding untuk role
                                                    $roleClass = 'bg-secondary';
                                                    if($row['role'] == 'admin') $roleClass = 'bg-primary';
                                                    elseif($row['role'] == 'dosen') $roleClass = 'bg-info text-dark';
                                                    elseif($row['role'] == 'taruna') $roleClass = 'bg-success';
                                                ?>
                                                <span class="badge badge-role rounded-pill <?= $roleClass ?> text-uppercase">
                                                    <?= e($row['role']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark"><?= e($row['no_induk'] ?: '-') ?></div>
                                                <?php if ($row['role'] == 'taruna' && $row['angkatan']): ?>
                                                    <small class="text-muted">Angkatan <?= e($row['angkatan']) ?> <br> (<?= e($row['jurusan']) ?>)</small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted small">
                                                <?= date('d M Y', strtotime($row['created_at'])) ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($row['status'] === 'pending'): ?>
                                                    <span class="badge rounded-pill bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i> Pending</span>
                                                <?php elseif ($row['status'] === 'aktif'): ?>
                                                    <span class="badge rounded-pill bg-success"><i class="bi bi-check-circle me-1"></i> Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill bg-danger"><i class="bi bi-x-circle me-1"></i> Nonaktif</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($row['status'] === 'pending'): ?>
                                                    <a href="aksi.php?id=<?= $row['id'] ?>&aksi=setujui" class="btn btn-sm btn-success fw-semibold mb-1" onclick="return confirm('Setujui akun ini?')">
                                                        <i class="bi bi-check-lg"></i> Setujui
                                                    </a>
                                                    <a href="aksi.php?id=<?= $row['id'] ?>&aksi=tolak" class="btn btn-sm btn-outline-danger mb-1" onclick="return confirm('Tolak dan hapus pendaftaran ini?')">
                                                        <i class="bi bi-x-lg"></i> Tolak
                                                    </a>
                                                <?php else: ?>
                                                    <?php if ($row['status'] === 'aktif'): ?>
                                                        <a href="aksi.php?id=<?= $row['id'] ?>&aksi=blokir" class="btn btn-sm btn-outline-danger" onclick="return confirm('Nonaktifkan akun ini?')">
                                                            <i class="bi bi-slash-circle"></i> Nonaktifkan
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="aksi.php?id=<?= $row['id'] ?>&aksi=aktifkan" class="btn btn-sm btn-outline-success">
                                                            <i class="bi bi-check-circle"></i> Aktifkan
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                                <h6 class="fw-bold mb-1">Tidak Ada Data</h6>
                                                <p class="mb-0 small">Tidak ada user yang cocok dengan filter pencarian Anda.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>