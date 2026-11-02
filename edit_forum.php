<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$forum_id = (int)$_GET['forum_id'];
$mapel_id = (int)$_GET['mapel_id'];
$user_id  = $_SESSION['user_id'];
$role     = $_SESSION['role'];

// Ambil data forum
$q = mysqli_query($koneksi, "SELECT * FROM forum WHERE id = $forum_id");
$forum = mysqli_fetch_assoc($q);

if (!$forum) { header("Location: " . baseUrl() . "/" . $role . "/dashboard.php"); exit; }

// Cek Hak Akses (Hanya pemilik atau Dosen)
if ($forum['user_id'] != $user_id && $role != 'dosen') {
    $_SESSION['error'] = "Anda tidak memiliki akses untuk mengedit forum ini.";
    header("Location: detail_forum.php?forum_id=$forum_id&mapel_id=$mapel_id"); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul']);
    $isi = trim($_POST['isi']);
    
    $stmt = mysqli_prepare($koneksi, "UPDATE forum SET judul = ?, isi = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $judul, $isi, $forum_id);
    mysqli_stmt_execute($stmt);
    
    $_SESSION['success'] = "Topik diskusi berhasil diperbarui!";
    header("Location: detail_forum.php?forum_id=$forum_id&mapel_id=$mapel_id");
    exit;
}

$page_title = 'Edit Forum'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/config/branding.php';
include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern animate-in">
                <h3 class="fw-bold mb-4">Edit Topik Diskusi</h3>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Judul Topik</label>
                        <input type="text" name="judul" class="form-control" value="<?= e($forum['judul']) ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">Isi Diskusi</label>
                        <textarea name="isi" class="form-control" rows="5" required><?= e($forum['isi']) ?></textarea>
                    </div>
                    <button type="submit" class="btn-modern primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                    <a href="detail_forum.php?forum_id=<?= $forum_id ?>&mapel_id=<?= $mapel_id ?>" class="btn-modern ghost">Batal</a>
                </form>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>