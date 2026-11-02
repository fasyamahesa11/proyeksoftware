<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$kumpul_id = (int)$_POST['kumpul_id'];
$tugas_id  = (int)$_POST['tugas_id'];
$nilai     = max(0, min(100, (int)$_POST['nilai'])); // Pastikan 0-100
$catatan   = trim($_POST['catatan_dosen'] ?? '');

$stmt = mysqli_prepare($koneksi, "UPDATE pengumpulan_tugas SET nilai = ?, catatan_dosen = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "isi", $nilai, $catatan, $kumpul_id);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Nilai berhasil disimpan!";
}
header("Location: nilai_tugas.php?tugas_id=$tugas_id");
exit;
?>