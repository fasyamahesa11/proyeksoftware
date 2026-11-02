<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    $_SESSION['error'] = "ID Dosen tidak valid.";
    header("Location: index.php");
    exit;
}

// Ambil user_id dan nama untuk konfirmasi
$stmt = mysqli_prepare($koneksi, 
    "SELECT d.user_id, u.nama_lengkap 
     FROM dosen d JOIN users u ON u.id = d.user_id 
     WHERE d.id = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$dosen) {
    $_SESSION['error'] = "Data dosen tidak ditemukan.";
    header("Location: index.php");
    exit;
}

// Hapus dari tabel users (cascade akan hapus data dosen & pengampu)
$user_id = $dosen['user_id'];
$stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ? AND role = 'dosen'");
mysqli_stmt_bind_param($stmt, "i", $user_id);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Dosen <b>{$dosen['nama_lengkap']}</b> berhasil dihapus dari sistem.";
} else {
    $_SESSION['error'] = "Gagal menghapus data dosen.";
}
mysqli_stmt_close($stmt);

header("Location: index.php");
exit;
?>