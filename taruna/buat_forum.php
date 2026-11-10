<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna'); 

$mapel_id     = (int)($_GET['mapel_id'] ?? $_POST['mapel_id'] ?? 0);
$kelas_id     = (int)($_GET['kelas_id'] ?? $_POST['kelas_id'] ?? 0);
$pertemuan_id = (int)($_GET['pertemuan_id'] ?? $_POST['pertemuan_id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $isi   = trim($_POST['isi'] ?? '');
    $user_id = $_SESSION['user_id'];

    if (!empty($judul) && !empty($isi)) {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO forum (mapel_id, kelas_id, pertemuan_id, user_id, judul, isi) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiiiss", $mapel_id, $kelas_id, $pertemuan_id, $user_id, $judul, $isi);
        
        if (mysqli_stmt_execute($stmt)) {
            $forum_id = mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt);

            // Aktifkan flag ada_forum pada pertemuan jika ada
            if ($pertemuan_id > 0) {
                mysqli_query($koneksi, "UPDATE pertemuan SET ada_forum = 1 WHERE id = $pertemuan_id");
            }

            $nama_taruna = $_SESSION['nama_lengkap'] ?? 'Taruna';

            // Notifikasi ke Dosen pengampu
            notifKeDosenKelas($koneksi, $kelas_id, "Diskusi Baru dari Taruna", "$nama_taruna memulai topik diskusi baru: '$judul'.", "/detail_forum.php?forum_id=$forum_id&kelas_id=$kelas_id");

            $_SESSION['success'] = "Topik diskusi berhasil dikirim!";
            header("Location: kelas.php?kelas_id=$kelas_id");
            exit;
        } else {
            $error = "Gagal membuat topik diskusi: " . mysqli_error($koneksi);
        }
    } else {
        $error = "Judul dan isi topik wajib diisi.";
    }
}

$page_title  = 'Buat Topik Forum'; 
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern animate-in" style="max-width: 800px; margin: 0 auto;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="fw-bold mb-1">Mulai Diskusi Baru</h3>
                        <p class="text-muted small mb-0">Ajukan pertanyaan atau diskusikan materi bersama dosen dan rekan taruna.</p>
                    </div>
                    <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali
                    </a>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="mapel_id" value="<?= $mapel_id ?>">
                    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                    <input type="hidden" name="pertemuan_id" value="<?= $pertemuan_id ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Judul Topik <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control" placeholder="Contoh: Pertanyaan Rumus Aerodinamika" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small">Isi Pertanyaan / Pembahasan <span class="text-danger">*</span></label>
                        <textarea name="isi" class="form-control" rows="6" placeholder="Tuliskan pertanyaan atau materi yang ingin didiskusikan..." required></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="kelas.php?kelas_id=<?= $kelas_id ?>" class="btn btn-light px-4">Batal</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold"><i class="bi bi-send me-1"></i> Kirim Diskusi</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
