<?php
require_once __DIR__ . '/koneksi.php';

// Hanya boleh diakses via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

$identity = trim($_POST['identity'] ?? '');
$password = $_POST['password'] ?? '';

// Validasi dasar
if ($identity === '' || $password === '') {
    $_SESSION['error'] = "Username/Email dan Password wajib diisi.";
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

// Cari user berdasarkan username ATAU email
$stmt = mysqli_prepare($koneksi, 
    "SELECT id, nama_lengkap, username, email, password, role, status 
     FROM users 
     WHERE username = ? OR email = ? 
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ss", $identity, $identity);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Verifikasi
if (!$user) {
    $_SESSION['error'] = "Akun tidak ditemukan.";
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

if ($user['status'] === 'pending') {
    $_SESSION['error'] = "Akun Anda belum disetujui oleh Admin. Mohon tunggu konfirmasi.";
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

if ($user['status'] === 'nonaktif') {
    $_SESSION['error'] = "Akun Anda telah dinonaktifkan. Hubungi Admin.";
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

if (!password_verify($password, $user['password'])) {
    $_SESSION['error'] = "Password salah.";
    header("Location: " . baseUrl() . "/login.php");
    exit;
}

// ✅ Login sukses → set session
session_regenerate_id(true); // cegah session fixation
$_SESSION['user_id']      = $user['id'];
$_SESSION['nama_lengkap'] = $user['nama_lengkap'];
$_SESSION['username']     = $user['username'];
$_SESSION['email']        = $user['email'];
$_SESSION['role']         = $user['role'];
$_SESSION['login_at']     = time();

// 🔀 Routing sesuai role
redirectByRole($user['role']);