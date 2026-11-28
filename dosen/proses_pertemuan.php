<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id = (int)($_POST['mapel_id'] ?? 0);
$kelas_id = (int)($_POST['kelas_id'] ?? 0);
$nama_pertemuan = trim($_POST['nama_pertemuan'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');

if ($mapel_id <= 0 || empty($nama_pertemuan) || empty($tanggal)) {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$stmt = mysqli_prepare($koneksi, "INSERT INTO pertemuan (mapel_id, kelas_id, nama_pertemuan, tanggal, deskripsi) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iisss", $mapel_id, $kelas_id, $nama_pertemuan, $tanggal, $deskripsi);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Pertemuan baru berhasil ditambahkan.";
} else {
    $_SESSION['error'] = "Gagal menambahkan pertemuan.";
}
mysqli_stmt_close($stmt);

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>