<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id           = (int)($_POST['id'] ?? 0);
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email        = trim($_POST['email'] ?? '');
$username     = trim($_POST['username'] ?? '');
$status       = trim($_POST['status'] ?? 'aktif');
$npm          = trim($_POST['npm'] ?? '');
$angkatan     = trim($_POST['angkatan'] ?? '');
$jurusan      = trim($_POST['jurusan'] ?? '');

if ($id <= 0 || empty($nama_lengkap) || empty($email) || empty($username) || empty($npm) || empty($angkatan) || empty($jurusan)) {
    $_SESSION['error'] = "Semua field bertanda bintang (*) wajib diisi.";
    header("Location: edit.php?id=$id");
    exit;
}

// Ambil user_id dari taruna ini
$stmt = mysqli_prepare($koneksi, "SELECT user_id FROM taruna WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION['error'] = "Data taruna tidak ditemukan.";
    header("Location: index.php");
    exit;
}
$user_id = $row['user_id'];

// Cek duplikat username/email (kecuali milik user ini sendiri)
$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ssi", $username, $email, $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Username atau Email sudah digunakan oleh user lain.";
    header("Location: edit.php?id=$id");
    exit;
}
mysqli_stmt_close($stmt);

// Cek duplikat NPM (kecuali milik taruna ini sendiri)
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE nit = ? AND id != ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "si", $npm, $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "NPM sudah terdaftar pada taruna lain.";
    header("Location: edit.php?id=$id");
    exit;
}
mysqli_stmt_close($stmt);

// MULAI PROSES UPDATE (TRANSACTION)
mysqli_begin_transaction($koneksi);

try {
    // 1. Update tabel users
    $stmt_user = mysqli_prepare($koneksi, 
        "UPDATE users SET nama_lengkap = ?, email = ?, username = ?, status = ?, no_induk = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt_user, "sssssi", $nama_lengkap, $email, $username, $status, $npm, $user_id);
    mysqli_stmt_execute($stmt_user);
    mysqli_stmt_close($stmt_user);

    // 2. Update tabel taruna (kolom nit diisi dari npm)
    $stmt_taruna = mysqli_prepare($koneksi,
        "UPDATE taruna SET nit = ?, angkatan = ?, jurusan = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt_taruna, "sssi", $npm, $angkatan, $jurusan, $id);
    mysqli_stmt_execute($stmt_taruna);
    mysqli_stmt_close($stmt_taruna);

    mysqli_commit($koneksi);

    $_SESSION['success'] = "Data taruna <b>$nama_lengkap</b> berhasil diperbarui!";
    header("Location: index.php");
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal memperbarui data: " . $e->getMessage();
    header("Location: edit.php?id=$id");
    exit;
}
?>