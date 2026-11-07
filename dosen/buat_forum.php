<?php
require_once __DIR__ . '/../koneksi.php';
// Ubah cekRole di bawah ini sesuai folder (taruna/dosen)
cekRole('dosen'); 

$mapel_id = (int)$_GET['mapel_id'];
$kelas_id = (int)$_POST['kelas_id'];
$pertemuan_id = (int)$_GET['pertemuan_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul']);
    $isi = trim($_POST['isi']);
    $user_id = $_SESSION['user_id'];

    if (!empty($judul) && !empty($isi)) {
        // Simpan dengan pertemuan_id
        $stmt = mysqli_prepare($koneksi, "INSERT INTO forum (mapel_id, pertemuan_id, user_id, judul, isi) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiiss", $mapel_id, $pertemuan_id, $user_id, $judul, $isi);
        
        if ($role_pembuat === 'dosen') {
            notifKeTarunaDiKelas($koneksi, $kelas_id, "Forum Baru", "Dosen memulai diskusi: $judul.", "/detail_forum.php?forum_id=$forum_id&kelas_id=$kelas_id");
        }
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Topik diskusi berhasil dibuat!";
            header("Location: kelas.php?mapel_id=$mapel_id");
            exit;
        }
    } else {
        $error = "Judul dan isi topik wajib diisi.";
    }
}

$page_title = 'Buat Topik Forum'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/../config/branding.php';
include __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern animate-in">
                <h3 class="fw-bold mb-4">Mulai Diskusi Baru</h3>
                <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Judul Topik</label>
                        <input type="text" name="judul" class="form-control" placeholder="cth: Tanya jawab materi minggu lalu" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Isi Diskusi</label>
                        <textarea name="isi" class="form-control" rows="5" placeholder="Tulis pertanyaan atau pendapat Anda di sini..." required></textarea>
                    </div>
                    <button type="submit" class="btn-modern primary"><i class="bi bi-send"></i> Kirim Topik</button>
                    <a href="kelas.php?mapel_id=<?= $mapel_id ?>" class="btn-modern ghost">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>