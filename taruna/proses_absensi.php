<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header("Location: dashboard.php"); 
    exit; 
}

$pertemuan_id = (int)($_POST['pertemuan_id'] ?? 0);
$mapel_id     = (int)($_POST['mapel_id'] ?? 0);
$status       = $_POST['status'] ?? '';
$user_id      = $_SESSION['user_id'];

// Validasi input
if ($pertemuan_id <= 0 || $mapel_id <= 0 || !in_array($status, ['Hadir', 'Izin', 'Sakit'])) {
    $_SESSION['error'] = "Data absensi tidak valid.";
    header("Location: kelas.php?mapel_id=$mapel_id"); 
    exit;
}

// 1. Ambil ID Taruna
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'] ?? 0;

if ($taruna_id === 0) {
    $_SESSION['error'] = "Data taruna tidak ditemukan.";
    header("Location: kelas.php?mapel_id=$mapel_id"); 
    exit;
}

// 2. CEK WAKTU ABSENSI (Validasi Server-Side)
$q = mysqli_query($koneksi, "SELECT absensi_buka, absensi_tutup FROM pertemuan WHERE id = $pertemuan_id");
$p = mysqli_fetch_assoc($q);

$sekarang = date('Y-m-d H:i:s');
$is_buka = false;

if ($p && $p['absensi_buka'] && $p['absensi_tutup']) {
    if ($sekarang >= $p['absensi_buka'] && $sekarang <= $p['absensi_tutup']) {
        $is_buka = true;
    }
}

if (!$is_buka) {
    $_SESSION['error'] = "Absensi sudah ditutup atau belum dimulai oleh dosen.";
    header("Location: kelas.php?mapel_id=$mapel_id"); 
    exit;
}

// 3. Simpan / Update Absensi
// Gunakan ON DUPLICATE KEY UPDATE agar jika taruna sudah absen, datanya diupdate (bukan error)
$stmt = mysqli_prepare($koneksi, 
    "INSERT INTO absensi (pertemuan_id, taruna_id, status) 
     VALUES (?, ?, ?) 
     ON DUPLICATE KEY UPDATE status = ?, waktu_absen = NOW()"
);
mysqli_stmt_bind_param($stmt, "iiss", $pertemuan_id, $taruna_id, $status, $status);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Absensi berhasil dicatat sebagai: <strong>$status</strong>.";
} else {
    $_SESSION['error'] = "Gagal menyimpan absensi.";
}

header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>