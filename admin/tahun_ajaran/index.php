<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Proses buat tahun ajaran baru
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tahun = trim($_POST['tahun']);
    $semester = $_POST['semester'];
    
    if (!preg_match('/^\d{4}\/\d{4}$/', $tahun)) {
        $_SESSION['error'] = "Format tahun ajaran salah. Gunakan format: 2026/2027";
        header("Location: index.php"); exit;
    }
    
    mysqli_begin_transaction($koneksi);
    try {
        $cek = mysqli_prepare($koneksi, "SELECT id FROM tahun_ajaran WHERE tahun = ? AND semester = ?");
        mysqli_stmt_bind_param($cek, "ss", $tahun, $semester);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        if (mysqli_stmt_num_rows($cek) > 0) {
            throw new Exception("Tahun ajaran $tahun Semester $semester sudah ada.");
        }
        mysqli_stmt_close($cek);
        
        mysqli_query($koneksi, "UPDATE tahun_ajaran SET status = 'nonaktif'");
        
        $stmt = mysqli_prepare($koneksi, "INSERT INTO tahun_ajaran (tahun, semester, status) VALUES (?, ?, 'aktif')");
        mysqli_stmt_bind_param($stmt, "ss", $tahun, $semester);
        mysqli_stmt_execute($stmt);
        $tahun_id_baru = mysqli_insert_id($koneksi);
        mysqli_stmt_close($stmt);
        
        $q_mapel = mysqli_query($koneksi, "SELECT id, kode_mapel FROM mata_pelajaran");
        $tahun_angka = substr($tahun, 0, 4);
        
        $stmt_kelas = mysqli_prepare($koneksi, "INSERT INTO kelas (tahun_ajaran_id, mapel_id, kode_kelas, batch) VALUES (?, ?, ?, 'Semua')");
        $total_kelas_dibuat = 0;
        while ($mp = mysqli_fetch_assoc($q_mapel)) {
            $kode_kelas_baru = $mp['kode_mapel'] . '-' . $tahun_angka . '-' . str_pad($mp['id'], 3, '0', STR_PAD_LEFT);
            mysqli_stmt_bind_param($stmt_kelas, "iis", $tahun_id_baru, $mp['id'], $kode_kelas_baru);
            if (mysqli_stmt_execute($stmt_kelas)) $total_kelas_dibuat++;
        }
        mysqli_stmt_close($stmt_kelas);
        
        mysqli_commit($koneksi);
        $_SESSION['success'] = "✅ Tahun ajaran <strong>$tahun ($semester)</strong> aktif! <br><strong>$total_kelas_dibuat</strong> kelas baru disiapkan (kosong).";
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = "Gagal: " . $e->getMessage();
    }
    
    header("Location: index.php"); exit;
}

$q_tahun = mysqli_query($koneksi, "
    SELECT ta.*, 
           (SELECT COUNT(*) FROM kelas k WHERE k.tahun_ajaran_id = ta.id) AS total_kelas
    FROM tahun_ajaran ta 
    ORDER BY ta.id DESC
");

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
                    <h1 class="mb-0 fw-bold">Tahun Ajaran & Arsip</h1>
                    <p class="text-muted mb-0">Kelola periode akademik sekolah dan lihat riwayat tahun lalu.</p>
                </div>
                <button class="btn btn-primary fw-bold px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalTahun">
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
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show animate-in">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $_SESSION['error'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- CARD GRID TAHUN AJARAN & ARSIP -->
            <div class="row g-4 animate-in animate-delay-1">
                <?php while($t = mysqli_fetch_assoc($q_tahun)): 
                    $is_aktif = ($t['status'] == 'aktif');
                ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card-modern h-100 d-flex flex-column" style="border-top: 4px solid <?= $is_aktif ? '#10b981' : '#94a3b8' ?>;">
                            
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="badge <?= $is_aktif ? 'bg-success' : 'bg-secondary' ?> fw-bold">
                                    <i class="bi <?= $is_aktif ? 'bi-check-circle-fill' : 'bi-archive-fill' ?>"></i>
                                    <?= $is_aktif ? 'Aktif' : 'Arsip' ?>
                                </span>
                                <i class="bi bi-calendar-range fs-3 text-muted opacity-50"></i>
                            </div>

                            <h3 class="fw-bold mb-1"><?= e($t['tahun']) ?></h3>
                            <p class="text-muted small mb-3">Semester <?= e($t['semester']) ?></p>

                            <div class="d-flex gap-2 mb-4 flex-wrap">
                                <span class="badge bg-light text-dark border p-2">
                                    <i class="bi bi-door-open text-primary"></i> <strong><?= $t['total_kelas'] ?></strong> Kelas
                                </span>
                            </div>

                            <!-- Tombol Aksi -->
                            <div class="mt-auto d-flex gap-2">
                                <a href="arsip.php?ta_id=<?= $t['id'] ?>" class="btn btn-outline-primary fw-bold flex-grow-1">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <?php if (!$is_aktif): ?>
                                    <!-- Tombol Aktifkan Kembali -->
                                    <button type="button" class="btn btn-outline-success fw-bold px-3" 
                                            onclick="konfirmasiAktifkan(<?= $t['id'] ?>, '<?= e($t['tahun']) ?>')" 
                                            title="Aktifkan Kembali">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                    <!-- Tombol Hapus -->
                                    <button type="button" class="btn btn-outline-danger fw-bold px-3" 
                                            onclick="konfirmasiHapus(<?= $t['id'] ?>, '<?= e($t['tahun']) ?>')" 
                                            title="Hapus Tahun Ajaran">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>

                <?php if (mysqli_num_rows($q_tahun) === 0): ?>
                    <div class="col-12">
                        <div class="alert alert-info"><i class="bi bi-info-circle-fill me-2"></i> Belum ada tahun ajaran.</div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<!-- MODAL BUAT -->
<div class="modal fade" id="modalTahun" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Buat Tahun Ajaran Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle-fill"></i> <strong>Penting:</strong> Tahun sebelumnya akan diarsipkan.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Tahun (Format: 2027/2028)</label>
                        <input type="text" name="tahun" class="form-control" placeholder="2027/2028" pattern="\d{4}/\d{4}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Semester</label>
                        <select name="semester" class="form-select" required>
                            <option value="Ganjil">Ganjil</option>
                            <option value="Genap">Genap</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">Aktifkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function konfirmasiHapus(id, tahun) {
    if (confirm('⚠️ PERINGATAN!\n\nMenghapus tahun ajaran "' + tahun + '" akan menghapus:\n- Semua Kelas\n- Semua Materi\n- Semua Tugas\n- Semua Kuis\n- Semua Forum\n- Semua Nilai\n\nData TIDAK bisa dikembalikan. Yakin?')) {
        window.location.href = 'hapus.php?id=' + id;
    }
}

function konfirmasiAktifkan(id, tahun) {
    if (confirm('Aktifkan kembali tahun ajaran "' + tahun + '"?\n\nTahun ajaran yang sedang aktif akan diarsipkan.')) {
        window.location.href = 'aktifkan.php?id=' + id;
    }
}
</script> 

<?php include __DIR__ . '/../../includes/footer.php'; ?>