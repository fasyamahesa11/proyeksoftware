<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$id       = (int)($_GET['id'] ?? 0);
$kelas_id = (int)($_GET['kelas_id'] ?? 0);

if ($id <= 0 || $kelas_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

// Cek status saat ini
$q = mysqli_query($koneksi, "SELECT p.*, mp.nama_mapel 
                             FROM pertemuan p 
                             JOIN mata_pelajaran mp ON mp.id = p.mapel_id 
                             WHERE p.id = $id LIMIT 1");
$row = mysqli_fetch_assoc($q);

if (!$row) {
    $_SESSION['error'] = "Pertemuan tidak ditemukan.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$sekarang = date('Y-m-d H:i:s');
$is_currently_open = false;
if ($row['status_absensi'] === 'buka' || 
    ($row['absensi_buka'] && $row['absensi_tutup'] && $sekarang >= $row['absensi_buka'] && $sekarang <= $row['absensi_tutup'])) {
    $is_currently_open = true;
}

if ($is_currently_open) {
    // Tutup absensi
    $stmt = mysqli_prepare($koneksi, "UPDATE pertemuan SET status_absensi = 'tutup', absensi_tutup = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $_SESSION['success'] = "Sesi presensi untuk <strong>" . e($row['nama_pertemuan']) . "</strong> berhasil ditutup.";
} else {
    // Buka absensi (default 2 jam dari sekarang jika belum diset atau sudah lewat)
    $buka = date('Y-m-d H:i:s');
    $tutup = date('Y-m-d H:i:s', strtotime('+2 hours'));

    $stmt = mysqli_prepare($koneksi, "UPDATE pertemuan SET status_absensi = 'buka', ada_absensi = 1, absensi_buka = ?, absensi_tutup = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "ssi", $buka, $tutup, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Kirim notifikasi ke Taruna di kelas
    $pesan = "Presensi untuk " . $row['nama_mapel'] . " (" . $row['nama_pertemuan'] . ") telah dibuka sekarang sampai " . date('H:i', strtotime($tutup)) . ".";
    notifKeTarunaDiKelas($koneksi, $kelas_id, "Presensi Dibuka", $pesan, "/taruna/kelas.php?kelas_id=$kelas_id");

    $_SESSION['success'] = "Sesi presensi untuk <strong>" . e($row['nama_pertemuan']) . "</strong> berhasil dibuka selama 2 jam, dan notifikasi telah dikirim ke Taruna.";
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
