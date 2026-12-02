<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id = (int)($_POST['mapel_id'] ?? 0);
$kelas_id = (int)($_POST['kelas_id'] ?? 0);
$nama_pertemuan = trim($_POST['nama_pertemuan'] ?? '');
$tanggal = trim($_POST['tanggal'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$url_aktivitas = trim($_POST['url_aktivitas'] ?? '');

if ($url_aktivitas !== '' && !filter_var($url_aktivitas, FILTER_VALIDATE_URL)) {
    $_SESSION['error'] = "Format URL Aktivitas tidak valid.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

if ($mapel_id <= 0 || empty($nama_pertemuan) || empty($tanggal)) {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$stmt = mysqli_prepare($koneksi, "INSERT INTO pertemuan (mapel_id, kelas_id, nama_pertemuan, tanggal, deskripsi, url_aktivitas) VALUES (?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iissss", $mapel_id, $kelas_id, $nama_pertemuan, $tanggal, $deskripsi, $url_aktivitas);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Pertemuan baru berhasil ditambahkan.";
} else {
    $_SESSION['error'] = "Gagal menambahkan pertemuan.";
}
mysqli_stmt_close($stmt);

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>