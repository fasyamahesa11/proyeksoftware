<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$id = (int)$_GET['id'];
$mapel_id = (int)$_GET['mapel_id'];

// Cek status saat ini
$q = mysqli_query($koneksi, "SELECT status_absensi FROM pertemuan WHERE id = $id");
$row = mysqli_fetch_assoc($q);

$new_status = ($row['status_absensi'] === 'tutup') ? 'buka' : 'tutup';

mysqli_query($koneksi, "UPDATE pertemuan SET status_absensi = '$new_status' WHERE id = $id");

$_SESSION['success'] = "Sesi absensi berhasil di" . ($new_status === 'buka' ? "buka." : "tutup.");
header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>