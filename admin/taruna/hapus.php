<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['error'] = "ID Taruna tidak valid.";
    header("Location: index.php");
    exit;
}

// Ambil user_id dan nama untuk konfirmasi
$stmt = mysqli_prepare($koneksi, 
    "SELECT t.user_id, u.nama_lengkap 
     FROM taruna t JOIN users u ON u.id = t.user_id 
     WHERE t.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$taruna) {
    $_SESSION['error'] = "Data taruna tidak ditemukan.";
    header("Location: index.php");
    exit;
}

// Hapus dari tabel users (cascade akan hapus data taruna)
$user_id = $taruna['user_id'];
$stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ? AND role = 'taruna'");
mysqli_stmt_bind_param($stmt, "i", $user_id);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Taruna <b>{$taruna['nama_lengkap']}</b> berhasil dihapus dari sistem.";
} else {
    $_SESSION['error'] = "Gagal menghapus data taruna.";
}
mysqli_stmt_close($stmt);

header("Location: index.php");
exit;
?>  