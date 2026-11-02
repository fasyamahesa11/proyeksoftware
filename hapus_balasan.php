<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$id       = (int)$_GET['id'];
$forum_id = (int)$_GET['forum_id'];
$mapel_id = (int)$_GET['mapel_id'];
$user_id  = $_SESSION['user_id'];
$role     = $_SESSION['role'];

// Ambil data balasan
$q = mysqli_query($koneksi, "SELECT * FROM forum_balasan WHERE id = $id");
$balasan = mysqli_fetch_assoc($q);

if ($balasan) {
    // Cek Hak Akses (Hanya pemilik atau Dosen)
    if ($balasan['user_id'] == $user_id || $role == 'dosen') {
        mysqli_query($koneksi, "DELETE FROM forum_balasan WHERE id = $id");
        $_SESSION['success'] = "Balasan berhasil dihapus.";
    } else {
        $_SESSION['error'] = "Anda tidak berhak menghapus balasan ini.";
    }
}

header("Location: detail_forum.php?forum_id=$forum_id&mapel_id=$mapel_id");
exit;
?>