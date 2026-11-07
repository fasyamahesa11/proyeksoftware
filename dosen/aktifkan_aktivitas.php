<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header("Location: dashboard.php"); 
    exit; 
}

$pertemuan_id = (int)$_POST['pertemuan_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$aktivitas    = $_POST['aktivitas'] ?? []; // Array dari checkbox

$updates = [];

// Cek aktivitas yang dicentang
if (in_array('materi', $aktivitas)) $updates[] = "ada_materi = 1";
if (in_array('tugas', $aktivitas)) $updates[] = "ada_tugas = 1";
if (in_array('absensi', $aktivitas)) $updates[] = "ada_absensi = 1";
if (in_array('kuis', $aktivitas)) $updates[] = "ada_kuis = 1";
if (in_array('forum', $aktivitas)) $updates[] = "ada_forum = 1";

if (count($updates) > 0) {
    $sql = "UPDATE pertemuan SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $pertemuan_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Aktivitas berhasil diaktifkan!";
    } else {
        $_SESSION['error'] = "Gagal mengaktifkan aktivitas.";
    }
} else {
    $_SESSION['error'] = "Pilih minimal satu aktivitas.";
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>