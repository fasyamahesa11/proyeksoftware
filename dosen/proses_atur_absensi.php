<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$pertemuan_id = (int)$_POST['pertemuan_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$absensi_buka = $_POST['absensi_buka'];
$absensi_tutup= $_POST['absensi_tutup'];

if (strtotime($absensi_tutup) <= strtotime($absensi_buka)) {
    $_SESSION['error'] = "Waktu tutup harus setelah waktu buka.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$stmt = mysqli_prepare($koneksi, "UPDATE pertemuan SET absensi_buka = ?, absensi_tutup = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ssi", $absensi_buka, $absensi_tutup, $pertemuan_id);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Jadwal absensi berhasil diperbarui.";
} else {
    $_SESSION['error'] = "Gagal mengatur jadwal absensi.";
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>