<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email        = trim($_POST['email'] ?? '');
$username     = trim($_POST['username'] ?? '');
$password     = $_POST['password'] ?? 'taruna123';
$npm          = trim($_POST['npm'] ?? '');
$angkatan     = trim($_POST['angkatan'] ?? '');
$jurusan      = trim($_POST['jurusan'] ?? '');

$_SESSION['old'] = compact('nama_lengkap','email','username','npm','angkatan','jurusan');

if (empty($nama_lengkap) || empty($email) || empty($username) || empty($npm) || empty($angkatan) || empty($jurusan)) {
    $_SESSION['error'] = "Semua field bertanda bintang (*) wajib diisi.";
    header("Location: tambah.php"); exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Format email tidak valid.";
    header("Location: tambah.php"); exit;
}

// Cek duplikat user
$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $username, $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Username atau Email sudah digunakan.";
    header("Location: tambah.php"); exit;
}
mysqli_stmt_close($stmt);

// Cek duplikat NPM
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE nit = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $npm);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "NPM sudah terdaftar.";
    header("Location: tambah.php"); exit;
}
mysqli_stmt_close($stmt);

$hash_password = password_hash($password, PASSWORD_DEFAULT);

mysqli_begin_transaction($koneksi);
try {
    // Insert ke users (langsung 'aktif' karena dibuat oleh Admin)
    $stmt_user = mysqli_prepare($koneksi, 
        "INSERT INTO users (nama_lengkap, username, email, password, role, no_induk, status) 
         VALUES (?, ?, ?, ?, 'taruna', ?, 'aktif')"
    );
    mysqli_stmt_bind_param($stmt_user, "sssss", $nama_lengkap, $username, $email, $hash_password, $npm);
    mysqli_stmt_execute($stmt_user);
    $user_id = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt_user);

    // Insert ke taruna (kolom nit diisi dari npm)
    $stmt_taruna = mysqli_prepare($koneksi,
        "INSERT INTO taruna (user_id, nit, angkatan, jurusan) 
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt_taruna, "isss", $user_id, $npm, $angkatan, $jurusan);
    mysqli_stmt_execute($stmt_taruna);
    mysqli_stmt_close($stmt_taruna);

    mysqli_commit($koneksi);

    unset($_SESSION['old']);
    $_SESSION['success'] = "Data taruna <b>$nama_lengkap</b> berhasil ditambahkan!";
    header("Location: index.php");
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal menyimpan data: " . $e->getMessage();
    header("Location: tambah.php");
    exit;
}
?>