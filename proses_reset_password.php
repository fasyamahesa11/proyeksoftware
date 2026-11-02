<?php
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

$token     = trim($_POST['token'] ?? '');
$password  = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';

if ($token === '' || $password === '' || $password2 === '') {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: " . baseUrl() . "/reset_password.php?token=" . urlencode($token));
    exit;
}

if (strlen($password) < 6) {
    $_SESSION['error'] = "Password minimal 6 karakter.";
    header("Location: " . baseUrl() . "/reset_password.php?token=" . urlencode($token));
    exit;
}

if ($password !== $password2) {
    $_SESSION['error'] = "Password dan konfirmasi tidak cocok.";
    header("Location: " . baseUrl() . "/reset_password.php?token=" . urlencode($token));
    exit;
}

// Verifikasi token
$stmt = mysqli_prepare($koneksi,
    "SELECT id, user_id 
     FROM password_resets
     WHERE token = ? AND used = 0 AND expires_at > NOW()
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "s", $token);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION['error'] = "Token tidak valid atau kadaluarsa.";
    header("Location: " . baseUrl() . "/reset_password.php?token=" . urlencode($token));
    exit;
}

$reset_id = (int)$row['id'];
$user_id  = (int)$row['user_id'];

// Update password + tandai token used
$hash = password_hash($password, PASSWORD_DEFAULT);

mysqli_begin_transaction($koneksi);
try {
    $stmt = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "si", $hash, $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($koneksi, "UPDATE password_resets SET used = 1 WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $reset_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($koneksi);

    $_SESSION['success'] = "Password berhasil diubah! Silakan login dengan password baru Anda.";
    header("Location: " . baseUrl() . "/login.php");
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal reset password. Coba lagi.";
    header("Location: " . baseUrl() . "/reset_password.php?token=" . urlencode($token));
    exit;
}
?>