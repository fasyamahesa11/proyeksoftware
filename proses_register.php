<?php
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/register.php");
    exit;
}

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$angkatan     = trim($_POST['angkatan'] ?? '');
$jurusan      = trim($_POST['jurusan'] ?? '');
$username     = trim($_POST['username'] ?? '');
$email        = trim($_POST['email'] ?? '');
$password     = $_POST['password'] ?? '';
$password2    = $_POST['password2'] ?? '';

$_SESSION['old'] = compact('nama_lengkap','angkatan','jurusan','username','email');

// Validasi Dasar
if (in_array('', [$nama_lengkap,$angkatan,$jurusan,$username,$email,$password,$password2], true)) {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Format email tidak valid.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}
if ($password !== $password2) {
    $_SESSION['error'] = "Password dan konfirmasi tidak cocok.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}

// Cek Duplikat
$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $username, $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    $_SESSION['error'] = "Username atau email sudah terdaftar.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}

// GENERATE NPM OTOMATIS
$npm = generateNPM($koneksi, $angkatan, $jurusan);

$hashed = password_hash($password, PASSWORD_DEFAULT);

mysqli_begin_transaction($koneksi);
try {
    // Insert ke users
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO users (nama_lengkap, username, email, password, role, no_induk, status)
         VALUES (?, ?, ?, ?, 'taruna', ?, 'pending')"
    );
    mysqli_stmt_bind_param($stmt, "sssss", $nama_lengkap, $username, $email, $hashed, $npm);
    mysqli_stmt_execute($stmt);
    $user_id = mysqli_insert_id($koneksi);

    // Insert ke taruna
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO taruna (user_id, nit, angkatan, jurusan) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "isss", $user_id, $npm, $angkatan, $jurusan);
    mysqli_stmt_execute($stmt);

    mysqli_commit($koneksi);

    unset($_SESSION['old']);
    $_SESSION['success'] = "Registrasi berhasil! NPM Anda: <b>$npm</b>. Akun sedang menunggu persetujuan Admin.";
    header("Location: " . baseUrl() . "/login.php");
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Registrasi gagal: " . $e->getMessage();
    header("Location: " . baseUrl() . "/register.php");
    exit;
}
?>