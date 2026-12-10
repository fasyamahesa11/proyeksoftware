<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$tugas_id = isset($_GET['tugas_id']) ? (int)$_GET['tugas_id'] : 0;
if ($tugas_id <= 0) { header("Location: dashboard.php"); exit; }

$stmt = mysqli_prepare($koneksi, 
    "SELECT t.judul, t.deadline, t.kelas_id, mp.nama_mapel, mp.id AS mapel_id 
     FROM tugas t JOIN mata_pelajaran mp ON mp.id = t.mapel_id 
     WHERE t.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $tugas_id);
mysqli_stmt_execute($stmt);
$tugas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$tugas) { $_SESSION['error'] = "Tugas tidak ditemukan."; header("Location: dashboard.php"); exit; }

$sql = "SELECT pt.id AS kumpul_id, pt.file_jawaban, pt.waktu_kumpul, pt.nilai, pt.catatan_dosen,
               u.nama_lengkap, t.nit 
        FROM pengumpulan_tugas pt
        JOIN taruna t ON t.id = pt.taruna_id
        JOIN users u ON u.id = t.user_id
        WHERE pt.tugas_id = ? ORDER BY pt.waktu_kumpul ASC";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $tugas_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$page_title = 'Nilai Tugas'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="page-header animate-in">
                <div class="breadcrumb-modern">
                    <a href="dashboard.php">Dashboard</a> / 
                    <a href="kelas.php?kelas_id=<?= (int)$tugas['kelas_id'] ?>"><?= e($tugas['nama_mapel']) ?></a> / 
                    <span>Nilai Tugas</span>
                </div>
                <h1><?= e($tugas['judul']) ?></h1>
                <p><span class="badge bg-danger"><i class="bi bi-clock"></i> Tenggat: <?= date('d M Y, H:i', strtotime($tugas['deadline'])) ?></span></p>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert-modern success animate-in"><i class="bi bi-check-circle-fill fs-5"></i> <?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="card-modern animate-in animate-delay-1">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead style="background: var(--bg-body);">
                            <tr>
                                <th>Nama Taruna</th>
                                <th>Waktu Kumpul</th>
                                <th>File</th>
                                <th width="250" class="text-center">Beri Nilai (0-100)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0): ?>
                                <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><div class="fw-bold text-dark"><?= e($row['nama_lengkap']) ?></div><small class="text-muted">NPM: <?= e($row['nit']) ?></small></td>
                                        <td>
                                            <div><?= e(date('d M Y, H:i', strtotime($row['waktu_kumpul']))) ?></div>
                                            <?php
                                            $ts_kumpul   = strtotime($row['waktu_kumpul']);
                                            $ts_deadline = strtotime($tugas['deadline']);
                                            if ($ts_kumpul > $ts_deadline):
                                                $dt_deadline = new DateTime($tugas['deadline']);
                                                $dt_kumpul   = new DateTime($row['waktu_kumpul']);
                                                $diff = $dt_deadline->diff($dt_kumpul);
                                                $bagian = [];
                                                if ($diff->d > 0) $bagian[] = $diff->d . ' hari';
                                                if ($diff->h > 0) $bagian[] = $diff->h . ' jam';
                                                if ($diff->i > 0) $bagian[] = $diff->i . ' menit';
                                                if (empty($bagian)) $bagian[] = $diff->s . ' detik';
                                                $selisih_teks = implode(' ', $bagian);
                                            ?>
                                                <span class="badge bg-danger mt-1">Terlambat <?= e($selisih_teks) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success mt-1">Tepat Waktu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><a href="<?= baseUrl() ?>/uploads/tugas/<?= e($row['file_jawaban']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-arrow-down"></i> Buka</a></td>
                                        <td>
                                            <form action="proses_nilai.php" method="POST" class="d-flex flex-column gap-2">
                                                <input type="hidden" name="kumpul_id" value="<?= $row['kumpul_id'] ?>">
                                                <input type="hidden" name="tugas_id" value="<?= $tugas_id ?>">
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="nilai" class="form-control" value="<?= $row['nilai'] ?>" min="0" max="100" placeholder="Nilai" required>
                                                    <button type="submit" class="btn btn-success fw-bold">Simpan</button>
                                                </div>
                                                <input type="text" name="catatan_dosen" class="form-control form-control-sm" value="<?= e($row['catatan_dosen']) ?>" placeholder="Catatan (opsional)">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada pengumpulan.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>