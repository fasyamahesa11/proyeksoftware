<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$aksi = $_GET['aksi'] ?? '';

if ($id <= 0 || empty($aksi)) {
    header("Location: index.php");
    exit;
}

// Jangan sampai admin menghapus/memblokir dirinya sendiri
if ($id === (int)$_SESSION['user_id']) {
    $_SESSION['error'] = "Anda tidak bisa mengubah status akun Anda sendiri.";
    header("Location: index.php");
    exit;
}

// Proses aksi
if ($aksi === 'setujui') {
    $stmt = mysqli_prepare($koneksi, "UPDATE users SET status = 'aktif' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    // Ambil user_id
    $q_user = mysqli_query($koneksi, "SELECT nama_lengkap FROM users WHERE id = $id");
    $user = mysqli_fetch_assoc($q_user);

    kirimNotifikasi($koneksi, $id, "Akun Disetujui!", "Selamat {$user['nama_lengkap']}, akun Anda sudah aktif. Silakan login.", "/login.php");
    $_SESSION['success'] = "Pendaftaran berhasil disetujui. User sekarang bisa login.";
    
} elseif ($aksi === 'blokir') {
    $stmt = mysqli_prepare($koneksi, "UPDATE users SET status = 'nonaktif' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Akun berhasil dinonaktifkan.";
    
} elseif ($aksi === 'aktifkan') {
    $stmt = mysqli_prepare($koneksi, "UPDATE users SET status = 'aktif' WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Akun berhasil diaktifkan kembali.";
    
} elseif ($aksi === 'tolak') {
    // Hapus permanen dari database (data taruna juga ikut terhapus karena CASCADE)
    $stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ? AND role = 'taruna'");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Pendaftaran ditolak dan dihapus dari sistem.";
}

mysqli_stmt_close($stmt);
header("Location: index.php");
exit;
?>