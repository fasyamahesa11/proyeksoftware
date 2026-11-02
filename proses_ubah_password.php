<?php
require_once __DIR__ . '/koneksi.php';
cekLogin(); // Pastikan user sudah login (role apapun)

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/index.php");
    exit;
}

$user_id        = $_SESSION['user_id'];
$pass_lama      = $_POST['pass_lama'] ?? '';
$pass_baru      = $_POST['pass_baru'] ?? '';
$pass_konfirmasi= $_POST['pass_konfirmasi'] ?? '';

// Redirect URL berdasarkan role (untuk kembalikan user ke halaman yang tepat)
$redirect_url = baseUrl() . '/' . $_SESSION['role'] . '/dashboard.php';

// 1. Validasi Input
if (empty($pass_lama) || empty($pass_baru) || empty($pass_konfirmasi)) {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: $redirect_url"); exit;
}

if (strlen($pass_baru) < 6) {
    $_SESSION['error'] = "Password baru minimal 6 karakter.";
    header("Location: $redirect_url"); exit;
}

if ($pass_baru !== $pass_konfirmasi) {
    $_SESSION['error'] = "Password baru dan konfirmasi tidak cocok.";
    header("Location: $redirect_url"); exit;
}

// 2. Ambil password lama dari database
$stmt = mysqli_prepare($koneksi, "SELECT password FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// 3. Cek apakah password lama benar
if (!password_verify($pass_lama, $user['password'])) {
    $_SESSION['error'] = "Password lama salah.";
    header("Location: $redirect_url"); exit;
}

// 4. Update ke password baru
$hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $hash_baru, $user_id);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Password berhasil diubah! Gunakan password baru untuk login selanjutnya.";
} else {
    $_SESSION['error'] = "Gagal mengubah password. Silakan coba lagi.";
}

header("Location: $redirect_url");
exit;
?>