<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$ta_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($ta_id <= 0) { header("Location: index.php"); exit; }

// Cek tahun ajaran ada
$q = mysqli_query($koneksi, "SELECT tahun, semester, status FROM tahun_ajaran WHERE id = $ta_id");
$ta = mysqli_fetch_assoc($q);

if (!$ta) {
    $_SESSION['error'] = "Tahun ajaran tidak ditemukan.";
    header("Location: index.php"); exit;
}

if ($ta['status'] === 'aktif') {
    $_SESSION['error'] = "Tahun ajaran ini sudah aktif.";
    header("Location: index.php"); exit;
}

// Nonaktifkan semua tahun ajaran
mysqli_query($koneksi, "UPDATE tahun_ajaran SET status = 'nonaktif'");

// Aktifkan tahun ajaran yang dipilih
mysqli_query($koneksi, "UPDATE tahun_ajaran SET status = 'aktif' WHERE id = $ta_id");

$_SESSION['success'] = "Tahun ajaran <strong>{$ta['tahun']} ({$ta['semester']})</strong> berhasil diaktifkan kembali.";
header("Location: index.php");
exit;
?>