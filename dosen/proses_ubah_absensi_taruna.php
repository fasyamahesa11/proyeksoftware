<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$pertemuan_id    = (int)($_POST['pertemuan_id'] ?? 0);
$taruna_id       = (int)($_POST['taruna_id'] ?? 0);
$kelas_id        = (int)($_POST['kelas_id'] ?? 0);
$filter_kelas_id = (int)($_POST['filter_kelas_id'] ?? 0);
$status          = $_POST['status'] ?? '';
$redirect        = $_POST['redirect'] ?? 'kelas';

$dh_query = "tab=taruna&sesi_id=$pertemuan_id&open_kelas=$kelas_id" . ($filter_kelas_id > 0 ? "&kelas_id=$filter_kelas_id" : "") . "#sesi-$kelas_id-$pertemuan_id";

if ($pertemuan_id <= 0 || $taruna_id <= 0 || !in_array($status, ['Hadir', 'Izin', 'Sakit', 'Alpha'])) {
    $_SESSION['error'] = "Data perubahan presensi tidak valid.";
    if ($redirect === 'daftar_hadir') {
        header("Location: " . baseUrl() . "/dosen/DaftarHadir/index.php?$dh_query");
    } else {
        header("Location: " . baseUrl() . "/dosen/kelas.php?kelas_id=$kelas_id");
    }
    exit;
}

$stmt = mysqli_prepare($koneksi, 
    "INSERT INTO absensi (pertemuan_id, taruna_id, status, waktu_absen) 
     VALUES (?, ?, ?, NOW()) 
     ON DUPLICATE KEY UPDATE status = ?, waktu_absen = NOW()"
);
mysqli_stmt_bind_param($stmt, "iiss", $pertemuan_id, $taruna_id, $status, $status);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // Ambil info nama taruna dan mapel
    $q_info = mysqli_query($koneksi, 
        "SELECT p.nama_pertemuan, mp.nama_mapel, u.nama_lengkap AS nama_taruna 
         FROM pertemuan p 
         JOIN mata_pelajaran mp ON mp.id = p.mapel_id 
         JOIN taruna t ON t.id = $taruna_id 
         JOIN users u ON u.id = t.user_id 
         WHERE p.id = $pertemuan_id LIMIT 1"
    );
    $info = mysqli_fetch_assoc($q_info);
    $nama_taruna    = $info['nama_taruna'] ?? 'Taruna';
    $nama_pertemuan = $info['nama_pertemuan'] ?? 'Pertemuan';
    $nama_mapel     = $info['nama_mapel'] ?? 'Mata Pelajaran';

    // Kirim notifikasi ke Taruna yang bersangkutan
    notifKeTaruna($koneksi, $taruna_id, "Pembaruan Status Presensi", "Dosen telah memperbarui status presensi Anda pada $nama_mapel ($nama_pertemuan) menjadi $status.", "/taruna/DaftarHadir/index.php");

    $_SESSION['success'] = "Status presensi untuk <strong>$nama_taruna</strong> berhasil diubah menjadi: <strong>$status</strong>.";
} else {
    $_SESSION['error'] = "Gagal memperbarui presensi taruna: " . mysqli_error($koneksi);
}

if ($redirect === 'daftar_hadir') {
    header("Location: " . baseUrl() . "/dosen/DaftarHadir/index.php?$dh_query");
} else {
    header("Location: " . baseUrl() . "/dosen/kelas.php?kelas_id=$kelas_id");
}
exit;

