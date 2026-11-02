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

if ($forum) {
    // Cek Hak Akses (Hanya pemilik atau Dosen)
    if ($forum['user_id'] == $user_id || $role == 'dosen') {
        // Hapus forum (balasan otomatis terhapus karena ON DELETE CASCADE)
        mysqli_query($koneksi, "DELETE FROM forum WHERE id = $forum_id");
        $_SESSION['success'] = "Topik diskusi berhasil dihapus.";
    } else {
        $_SESSION['error'] = "Anda tidak berhak menghapus forum ini.";
    }
}

header("Location: " . baseUrl() . "/" . $role . "/kelas.php?mapel_id=$mapel_id");
exit;
?>