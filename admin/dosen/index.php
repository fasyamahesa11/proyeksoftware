<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Fitur Pencarian
$keyword = trim($_GET['q'] ?? '');

$sql = "SELECT d.id, d.nip, d.bidang_keahlian, d.jabatan, 
               u.nama_lengkap, u.email, u.status, u.foto_profil
        FROM dosen d
        JOIN users u ON u.id = d.user_id";

if ($keyword !== '') {
    $sql .= " WHERE u.nama_lengkap LIKE ? OR d.nip LIKE ? OR u.email LIKE ?";
}
$sql .= " ORDER BY u.nama_lengkap ASC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($keyword !== '') {
    $search = "%$keyword%";
    mysqli_stmt_bind_param($stmt, "sss", $search, $search, $search);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title  = 'Kelola Dosen';
$menu_active = 'dosen';
$branding    = require __DIR__ . '/../../config/branding.php';

include __DIR__ . '/../../includes/header.php';
?>

<style>
    /* --- CUSTOM STYLING MODERN --- */
    :root {
        --primary-color: #3b82f6;
        --surface-color: #ffffff;
        --text-main: #1e293b;
        --text-muted: #64748b;
        --border-color: #e2e8f0;
    }

    /* Card Modern */
    .card-modern {
        background: var(--surface-color);
        border: 1px solid var(--border-color);
        border-radius: 20px;
        box-shadow: 0 4px 20px -5px rgba(0,0,0,0.03);
        overflow: hidden;
    }

    /* Table Styling */
    .table-modern {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .table-modern thead th {
        background: #f8fafc;
        color: var(--text-muted);
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 16px 24px;
        border-bottom: 1px solid var(--border-color);
        border-top: none;
    }
    .table-modern tbody td {
        padding: 16px 24px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: var(--text-main);
    }
    .table-modern tbody tr:hover {
        background-color: #f8fafc;
        transition: background-color 0.2s ease;
    }
    .table-modern tbody tr:last-child td {
        border-bottom: none;
    }

    /* Avatar Modern */
    .avatar-circle {
        width: 42px; height: 42px;
        border-radius: 14px; /* Kotak rounded ala SaaS */
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        color: #2563eb;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 1rem;
        border: 1px solid #bfdbfe;
    }

    /* Badges */
    .badge-soft-primary {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        font-weight: 600;
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
    }
    .badge-soft-success { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
    .badge-soft-danger { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

    /* Buttons */
    .btn-action {
        width: 34px; height: 34px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        transition: all 0.2s;
        background: #f8fafc;
        color: var(--text-muted);
        border: 1px solid var(--border-color);
    }
    .btn-action:hover {
        background: #fff;
        color: var(--primary-color);
        border-color: var(--primary-color);
        box-shadow: 0 2px 8px rgba(59,130,246,0.15);
    }
    .btn-action.delete:hover {
        color: #ef4444;
        border-color: #ef4444;
        box-shadow: 0 2px 8px rgba(239,68,68,0.15);
    }
    .btn-primary-modern {
        background: linear-gradient(135deg, #1e40af, #3b82f6);
        border: none;
        border-radius: 12px;
        font-weight: 600;
        padding: 10px 20px;
        box-shadow: 0 4px 12px rgba(59,130,246,0.25);
        transition: all 0.2s;
    }
    .btn-primary-modern:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(59,130,246,0.35);
    }

    /* Input Search */
    .search-input {
        border-radius: 12px 0 0 12px !important;
        border: 1px solid var(--border-color);
        padding-left: 16px;
    }
    .search-btn {
        border-radius: 0 12px 12px 0 !important;
        border: 1px solid var(--border-color);
        border-left: none;
        background: #f8fafc;
        color: var(--text-main);
        font-weight: 600;
    }
</style>

<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>

        <main class="app-content">
            
            <!-- Header Halaman -->
            <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 animate-in">
                <div>
                    <div class="text-muted small mb-1 fw-semibold" style="letter-spacing: 0.5px;">
                        <a href="<?= baseUrl() ?>/admin/dashboard.php" class="text-decoration-none text-muted">Beranda</a>
                        <i class="bi bi-chevron-right mx-1" style="font-size:0.6rem;"></i>
                        Data Master
                        <i class="bi bi-chevron-right mx-1" style="font-size:0.6rem;"></i>
                        <span class="text-primary">Dosen</span>
                    </div>
                    <h2 class="mb-0 fw-bold">Daftar Dosen</h2>
                </div>
                <a href="tambah.php" class="btn btn-primary-modern text-white mt-3 mt-md-0">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Dosen
                </a>
            </div>

            <!-- Pesan Sukses/Gagal (Alert Modern) -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 border-0 shadow-sm animate-in" style="border-radius: 12px; background: #f0fdf4; color: #15803d;">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div class="fw-semibold"><?= e($_SESSION['success']) ?></div>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 border-0 shadow-sm animate-in" style="border-radius: 12px; background: #fef2f2; color: #b91c1c;">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div class="fw-semibold"><?= e($_SESSION['error']) ?></div>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- Card Tabel Modern -->
            <div class="card-modern animate-in animate-delay-1">
                
                <!-- Toolbar Pencarian -->
                <div class="p-4 d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom">
                    <form action="" method="GET" class="d-flex" style="max-width: 400px; width: 100%;">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 12px 0 0 12px; border: 1px solid var(--border-color);">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" name="q" class="form-control search-input border-start-0 ps-0" placeholder="Cari nama, NIP, atau email..." value="<?= e($keyword) ?>">
                            <button type="submit" class="btn search-btn px-3">Cari</button>
                        </div>
                    </form>
                    
                    <?php if ($keyword !== ''): ?>
                        <a href="index.php" class="text-danger small fw-semibold text-decoration-none bg-danger bg-opacity-10 px-3 py-2" style="border-radius: 8px;">
                            <i class="bi bi-x-circle me-1"></i> Reset Pencarian
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Tabel -->
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead>
                            <tr>
                                <th width="60" class="text-center">No</th>
                                <th>Profil Dosen</th>
                                <th>NIP</th>
                                <th>Jabatan / Keahlian</th>
                                <th>Kontak</th>
                                <th width="120" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td class="text-center fw-semibold text-muted"><?= $no++ ?></td>
                                        
                                        <!-- Kolom Profil -->
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if (!empty($row['foto_profil']) && file_exists(__DIR__ . '/../../uploads/profil/' . $row['foto_profil'])): ?>
                                                    <img src="<?= baseUrl() ?>/uploads/profil/<?= e($row['foto_profil']) ?>" alt="Foto" class="rounded-circle" style="width:42px;height:42px;object-fit:cover;border:2px solid var(--border-color);">
                                                <?php else: ?>
                                                    <div class="avatar-circle">
                                                        <?= strtoupper(substr($row['nama_lengkap'], 0, 1)) ?>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-bold" style="font-size: 0.95rem;"><?= e($row['nama_lengkap']) ?></div>
                                                    <div class="mt-1">
                                                        <span class="badge <?= $row['status']=='aktif'?'badge-soft-success':'badge-soft-danger' ?>">
                                                            <i class="bi bi-circle-fill me-1" style="font-size: 0.4rem; vertical-align: middle;"></i>
                                                            <?= e(ucfirst($row['status'])) ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Kolom NIP -->
                                        <td>
                                            <span class="badge-soft-primary font-monospace">
                                                <?= e($row['nip'] ?: '-') ?>
                                            </span>
                                        </td>

                                        <!-- Kolom Jabatan -->
                                        <td>
                                            <div class="fw-semibold text-dark" style="font-size: 0.85rem;"><?= e($row['jabatan'] ?: '-') ?></div>
                                            <div class="text-muted mt-1" style="font-size: 0.75rem;"><?= e($row['bidang_keahlian'] ?: '-') ?></div>
                                        </td>

                                        <!-- Kolom Kontak -->
                                        <td>
                                            <div class="d-flex align-items-center gap-2" style="font-size: 0.85rem;">
                                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                                    <i class="bi bi-envelope-fill text-muted" style="font-size: 0.7rem;"></i>
                                                </div>
                                                <?= e($row['email']) ?>
                                            </div>
                                        </td>

                                        <!-- Kolom Aksi -->
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-2">
                                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-action" title="Edit Data">
                                                    <i class="bi bi-pencil-fill" style="font-size: 0.8rem;"></i>
                                                </a>
                                                <button type="button" class="btn btn-action delete" title="Hapus Data" onclick="konfirmasiHapus(<?= $row['id'] ?>, '<?= e($row['nama_lengkap']) ?>')">
                                                    <i class="bi bi-trash3-fill" style="font-size: 0.8rem;"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <div class="d-inline-flex align-items-center justify-content-center bg-light rounded-circle mb-3" style="width: 80px; height: 80px;">
                                            <i class="bi bi-inbox fs-1 opacity-50"></i>
                                        </div>
                                        <h6 class="fw-bold">Tidak ada data ditemukan</h6>
                                        <p class="small mb-0">Coba gunakan kata kunci pencarian lain.</p>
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
    if (confirm('Apakah Anda yakin ingin menghapus dosen "' + nama + '"?\nData akun login juga akan terhapus.')) {
        window.location.href = 'hapus.php?id=' + id;
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>