<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id = (int)$_POST['id'];
$kode = trim($_POST['kode_mapel']);
$nama = trim($_POST['nama_mapel']);
$desk = trim($_POST['deskripsi']);
$jurusan = trim($_POST['jurusan']);

$stmt = mysqli_prepare($koneksi, "UPDATE mata_pelajaran SET kode_mapel=?, nama_mapel=?, deskripsi=?, jurusan=? WHERE id=?");
mysqli_stmt_bind_param($stmt, "ssssi", $kode, $nama, $desk, $jurusan, $id);
mysqli_stmt_execute($stmt);

$_SESSION['success'] = "Mata pelajaran berhasil diperbarui!";
header("Location: index.php");
exit;

?>