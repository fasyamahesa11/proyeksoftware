<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$id = (int)$_GET['id'];
mysqli_query($koneksi, "DELETE FROM mata_pelajaran WHERE id = $id");

$_SESSION['success'] = "Mata pelajaran berhasil dihapus!";
header("Location: index.php");
exit;
?>