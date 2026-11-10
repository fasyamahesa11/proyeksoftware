<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$kode_mapel = trim($_POST['kode_mapel'] ?? '');
$nama_mapel = trim($_POST['nama_mapel'] ?? '');
$deskripsi  = trim($_POST['deskripsi'] ?? '');
$jurusan    = trim($_POST['jurusan'] ?? 'Semua');

$_SESSION['old'] = compact('kode_mapel','nama_mapel','deskripsi');

if (empty($kode_mapel) || empty($nama_mapel)) {
    $_SESSION['error'] = "Kode dan Nama Mapel wajib diisi.";
    header("Location: tambah.php"); exit;
}

// Cek duplikat kode mapel
$stmt = mysqli_prepare($koneksi, "SELECT id FROM mata_pelajaran WHERE kode_mapel = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kode_mapel);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Kode Mapel '$kode_mapel' sudah digunakan.";
    header("Location: tambah.php"); exit;
}
mysqli_stmt_close($stmt);

// Insert
$stmt = mysqli_prepare($koneksi, "INSERT INTO mata_pelajaran (kode_mapel, nama_mapel, deskripsi, jurusan) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "ssss", $kode_mapel, $nama_mapel, $deskripsi, $jurusan);

if (mysqli_stmt_execute($stmt)) {
    unset($_SESSION['old']);
    $_SESSION['success'] = "Mata pelajaran <b>$nama_mapel</b> berhasil ditambahkan.";
    header("Location: index.php");
} else {
    $_SESSION['error'] = "Gagal menyimpan data.";
    header("Location: tambah.php");
}
mysqli_stmt_close($stmt);
exit;

?>