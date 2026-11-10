<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$pertemuan_id = (int)$_POST['pertemuan_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$absensi_buka = $_POST['absensi_buka'] ?? '';
$absensi_tutup= $_POST['absensi_tutup'] ?? '';

if (empty($absensi_buka) || empty($absensi_tutup) || strtotime($absensi_tutup) <= strtotime($absensi_buka)) {
    $_SESSION['error'] = "Waktu penutupan presensi harus setelah waktu pembukaan.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

$stmt = mysqli_prepare($koneksi, "UPDATE pertemuan SET absensi_buka = ?, absensi_tutup = ?, ada_absensi = 1, status_absensi = 'buka' WHERE id = ?");
mysqli_stmt_bind_param($stmt, "ssi", $absensi_buka, $absensi_tutup, $pertemuan_id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // Ambil info nama pertemuan & mapel
    $q_info = mysqli_query($koneksi, "SELECT p.nama_pertemuan, mp.nama_mapel 
                                      FROM pertemuan p 
                                      JOIN mata_pelajaran mp ON mp.id = p.mapel_id 
                                      WHERE p.id = $pertemuan_id LIMIT 1");
    $info = mysqli_fetch_assoc($q_info);
    $nama_pertemuan = $info['nama_pertemuan'] ?? 'Pertemuan';
    $nama_mapel     = $info['nama_mapel'] ?? 'Mata Pelajaran';

    // Broadcast notifikasi ke seluruh Taruna di kelas ini
    $pesan = "Sesi daftar hadir untuk $nama_mapel ($nama_pertemuan) telah dibuka s/d " . date('d M Y, H:i', strtotime($absensi_tutup)) . ". Silakan lakukan presensi!";
    notifKeTarunaDiKelas($koneksi, $kelas_id, "Presensi Dibuka", $pesan, "/taruna/kelas.php?kelas_id=$kelas_id");

    $_SESSION['success'] = "Jadwal presensi berhasil dibuka dan notifikasi telah dikirim ke Taruna!";
} else {
    $_SESSION['error'] = "Gagal mengatur jadwal presensi.";
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>