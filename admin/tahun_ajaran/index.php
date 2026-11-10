<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Proses tambah tahun ajaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tahun = trim($_POST['tahun']);
    $semester = $_POST['semester'];
    
    mysqli_begin_transaction($koneksi);
    try {
        // 1. Nonaktifkan tahun ajaran lama
        mysqli_query($koneksi, "UPDATE tahun_ajaran SET status = 'nonaktif'");
        
        // 2. Insert tahun ajaran baru
        $stmt = mysqli_prepare($koneksi, "INSERT INTO tahun_ajaran (tahun, semester, status) VALUES (?, ?, 'aktif')");
        mysqli_stmt_bind_param($stmt, "ss", $tahun, $semester);
        mysqli_stmt_execute($stmt);
        $tahun_id_baru = mysqli_insert_id($koneksi);

        // 3. AMBIL SEMUA MAPEL MASTER & DUPLIKASI JADI KELAS BARU (Kosong)
        $q_mapel = mysqli_query($koneksi, "SELECT id, kode_mapel FROM mata_pelajaran");
        $tahun_angka = substr($tahun, 0, 4); // Ambil 4 digit depan (2026)
        
        $stmt_kelas = mysqli_prepare($koneksi, "INSERT INTO kelas (tahun_ajaran_id, mapel_id, kode_kelas) VALUES (?, ?, ?)");
        
        while ($mp = mysqli_fetch_assoc($q_mapel)) {
            $kode_kelas_baru = $mp['kode_mapel'] . '-' . $tahun_angka . '-' . str_pad($mp['id'], 3, '0', STR_PAD_LEFT);
            mysqli_stmt_bind_param($stmt_kelas, "iis", $tahun_id_baru, $mp['id'], $kode_kelas_baru);
            mysqli_stmt_execute($stmt_kelas);
        }
        
        mysqli_commit($koneksi);
        $_SESSION['success'] = "Tahun ajaran baru berhasil dibuat! Kelas-kelas baru telah disiapkan (kosong).";
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = "Gagal membuat tahun ajaran: " . $e->getMessage();
    }
    
    header("Location: index.php"); exit;
}

$q = mysqli_query($koneksi, "SELECT * FROM tahun_ajaran ORDER BY id DESC");

$page_title = 'Tahun Ajaran'; $menu_active = 'tahun_ajaran';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="d-flex justify-content-between align-items-center mb-4 animate-in">
                <div>
                    <h1 class="mb-0">Tahun Ajaran</h1>
                    <p class="text-muted mb-0">Kelola periode akademik sekolah.</p>
                </div>
                <button class="btn-modern primary" data-bs-toggle="modal" data-bs-target="#modalTahun">
                    <i class="bi bi-plus-lg"></i> Buat Tahun Ajaran Baru
                </button>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="card-modern animate-in animate-delay-1">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr><th>Tahun</th><th>Semester</th><th class="text-center">Status</th></tr>
                    </thead>
                    <tbody>
                        <?php while($t = mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td class="fw-bold"><?= e($t['tahun']) ?></td>
                                <td><?= e($t['semester']) ?></td>
                                <td class="text-center">
                                    <?php if ($t['status'] == 'aktif'): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalTahun" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title fw-bold">Buat Tahun Ajaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <div class="modal-body">
                    <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle"></i> Membuat tahun ajaran baru akan menonaktifkan tahun ajaran sebelumnya.</div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tahun (Format: 2027/2028)</label>
                        <input type="text" name="tahun" class="form-control" placeholder="2027/2028" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary w-100">Aktifkan Tahun Ajaran</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
