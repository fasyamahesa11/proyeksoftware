<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$id = (int)$_GET['id'];
$kelas_id = (int)$_GET['kelas_id'];

mysqli_query($koneksi, "DELETE FROM pertemuan WHERE id = $id");

$_SESSION['success'] = "Pertemuan berhasil dihapus.";
header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>