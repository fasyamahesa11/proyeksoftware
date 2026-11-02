<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id              = (int)($_POST['id'] ?? 0);
$nama_lengkap    = trim($_POST['nama_lengkap'] ?? '');
$email           = trim($_POST['email'] ?? '');
$username        = trim($_POST['username'] ?? '');
$status          = trim($_POST['status'] ?? 'aktif');
$nip             = trim($_POST['nip'] ?? '');
$jabatan         = trim($_POST['jabatan'] ?? '');
$bidang_keahlian = trim($_POST['bidang_keahlian'] ?? '');

if ($id <= 0 || empty($nama_lengkap) || empty($email) || empty($username) || empty($nip)) {
    $_SESSION['error'] = "Field bertanda bintang (*) wajib diisi.";
    header("Location: edit.php?id=$id");
    exit;
}

// Ambil user_id dari dosen ini
$stmt = mysqli_prepare($koneksi, "SELECT user_id FROM dosen WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION['error'] = "Data dosen tidak ditemukan.";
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

// Cek duplikat NIP (kecuali milik dosen ini sendiri)
$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE nip = ? AND id != ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "si", $nip, $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "NIP sudah terdaftar pada dosen lain.";
    header("Location: edit.php?id=$id");
    exit;
}
mysqli_stmt_close($stmt);

// MULAI PROSES UPDATE (TRANSACTION)
mysqli_begin_transaction($koneksi);

try {
    // 1. Update tabel users
    $stmt_user = mysqli_prepare($koneksi, 
        "UPDATE users SET nama_lengkap = ?, email = ?, username = ?, status = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt_user, "ssssi", $nama_lengkap, $email, $username, $status, $user_id);
    mysqli_stmt_execute($stmt_user);
    mysqli_stmt_close($stmt_user);

    // 2. Update tabel dosen
    $stmt_dosen = mysqli_prepare($koneksi,
        "UPDATE dosen SET nip = ?, jabatan = ?, bidang_keahlian = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt_dosen, "sssi", $nip, $jabatan, $bidang_keahlian, $id);
    mysqli_stmt_execute($stmt_dosen);
    mysqli_stmt_close($stmt_dosen);

    mysqli_commit($koneksi);

    $_SESSION['success'] = "Data dosen <b>$nama_lengkap</b> berhasil diperbarui!";
    header("Location: index.php");
    exit;

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal memperbarui data: " . $e->getMessage();
    header("Location: edit.php?id=$id");
    exit;
}
?>