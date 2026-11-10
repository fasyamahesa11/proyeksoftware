<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Ambil tahun ajaran aktif
$ta = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT * FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1"));
$ta_id = $ta['id'] ?? 0;

// Proses Assign Dosen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_dosen'])) {
    $kelas_id = (int)$_POST['kelas_id'];
    $dosen_id = (int)$_POST['dosen_id'];
    
    // Jika dosen_id kosong (0), maka set NULL
    $dosen_id_val = ($dosen_id > 0) ? $dosen_id : NULL;
    
    $stmt = mysqli_prepare($koneksi, "UPDATE kelas SET dosen_id = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $dosen_id_val, $kelas_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if ($dosen_id > 0) {
        $q_info = mysqli_query($koneksi, "SELECT k.kode_kelas, mp.nama_mapel FROM kelas k JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.id = $kelas_id LIMIT 1");
        $info = mysqli_fetch_assoc($q_info);
        $nama_mapel = $info['nama_mapel'] ?? 'Mata Pelajaran';
        $kode_kelas = $info['kode_kelas'] ?? '';

        notifKeDosen($koneksi, $dosen_id, "Penugasan Kelas Baru", "Anda telah ditugaskan oleh Admin untuk mengampu $nama_mapel ($kode_kelas).", "/dosen/kelas.php?kelas_id=$kelas_id");
    }
    
    $_SESSION['success'] = "Dosen berhasil di-assign ke kelas dan notifikasi telah dikirim!";
    header("Location: index.php"); exit;
}

// Ambil semua kelas di tahun ajaran aktif
$sql = "SELECT k.*, mp.nama_mapel, u.nama_lengkap AS nama_dosen
        FROM kelas k
        JOIN mata_pelajaran mp ON mp.id = k.mapel_id
        LEFT JOIN dosen d ON d.id = k.dosen_id
        LEFT JOIN users u ON u.id = d.user_id
        WHERE k.tahun_ajaran_id = $ta_id
        ORDER BY mp.nama_mapel ASC";
$result = mysqli_query($koneksi, $sql);

// Ambil semua dosen untuk dropdown (dipisah di luar tabel)
$list_dosen = mysqli_query($koneksi, "SELECT d.id, u.nama_lengkap FROM dosen d JOIN users u ON u.id = d.user_id ORDER BY u.nama_lengkap");

$page_title = 'Kelola Kelas'; $menu_active = 'kelas';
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
                    <h1 class="mb-0">Kelola Kelas</h1>
                    <p class="text-muted mb-0">Tahun Ajaran Aktif: <strong><?= e($ta['tahun'] ?? '-') ?> (<?= e($ta['semester'] ?? '-') ?>)</strong></p>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="card-modern animate-in">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Kode Kelas</th>
                                <th>Mata Pelajaran</th>
                                <th>Dosen Pengampu</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($k = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border"><?= e($k['kode_kelas']) ?></span></td>
                                    <td class="fw-bold"><?= e($k['nama_mapel']) ?></td>
                                    <td>
                                        <?php if ($k['nama_dosen']): ?>
                                            <span class="badge bg-primary"><?= e($k['nama_dosen']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Belum Ada Dosen</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAssign<?= $k['id'] ?>">
                                            <i class="bi bi-person-plus"></i> Assign Dosen
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- ============================================== -->
<!-- SEMUA MODAL DILETAKKAN DI SINI (DI LUAR TABEL) -->
<!-- ============================================== -->
<?php 
mysqli_data_seek($result, 0); // Reset pointer untuk loop modal
while($k = mysqli_fetch_assoc($result)): 
?>
    <div class="modal fade" id="modalAssign<?= $k['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Assign Dosen</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="bi bi-info-circle"></i> Mapel: <strong><?= e($k['nama_mapel']) ?></strong><br>
                            Kode Kelas: <?= e($k['kode_kelas']) ?>
                        </div>
                        <input type="hidden" name="kelas_id" value="<?= $k['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Pilih Dosen Pengampu</label>
                            <select name="dosen_id" class="form-select" required>
                                <option value="">-- Pilih Dosen --</option>
                                <?php 
                                mysqli_data_seek($list_dosen, 0); 
                                while($d = mysqli_fetch_assoc($list_dosen)): 
                                ?>
                                    <option value="<?= $d['id'] ?>" <?= ($k['dosen_id'] == $d['id']) ? 'selected' : '' ?>>
                                        <?= e($d['nama_lengkap']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="assign_dosen" class="btn btn-primary fw-bold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endwhile; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>