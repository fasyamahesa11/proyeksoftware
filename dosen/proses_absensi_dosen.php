<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil dosen_id
$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$dosen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$dosen_id = $dosen['id'] ?? 0;
mysqli_stmt_close($stmt);

if ($dosen_id <= 0) {
    $_SESSION['error'] = "Data dosen tidak ditemukan.";
    header("Location: dashboard.php");
    exit;
}

$aksi               = $_POST['aksi'] ?? 'checkin';
$pertemuan_id       = (int)($_POST['pertemuan_id'] ?? 0);
$kelas_id           = (int)($_POST['kelas_id'] ?? 0);
$status             = $_POST['status'] ?? 'Hadir';
$metode             = $_POST['metode'] ?? 'Tatap Muka';
$materi_disampaikan = trim($_POST['materi_disampaikan'] ?? '');
$catatan            = trim($_POST['catatan'] ?? '');
$auto_buka_taruna   = isset($_POST['auto_buka_taruna']) ? 1 : 0;
$durasi_taruna      = (int)($_POST['durasi_taruna'] ?? 60); // menit

// Validasi
if ($pertemuan_id <= 0 || $kelas_id <= 0) {
    $_SESSION['error'] = "Data pertemuan tidak valid.";
    header("Location: kelas.php?kelas_id=$kelas_id");
    exit;
}

// Ambil data pertemuan & mapel
$q_info = mysqli_query($koneksi, 
    "SELECT p.*, mp.nama_mapel, k.kode_kelas 
     FROM pertemuan p 
     JOIN mata_pelajaran mp ON mp.id = p.mapel_id 
     JOIN kelas k ON k.id = $kelas_id 
     WHERE p.id = $pertemuan_id LIMIT 1"
);
$info = mysqli_fetch_assoc($q_info);

if (!$info) {
    $_SESSION['error'] = "Data pertemuan tidak ditemukan.";
    header("Location: dashboard.php");
    exit;
}

$tanggal_sekarang = date('Y-m-d');
$waktu_sekarang   = date('Y-m-d H:i:s');
$nama_dosen       = $_SESSION['nama_lengkap'] ?? 'Dosen';
$nama_mapel       = $info['nama_mapel'] ?? 'Mata Pelajaran';
$nama_pertemuan   = $info['nama_pertemuan'] ?? 'Pertemuan';

if ($aksi === 'checkout') {
    // Selesai mengajar
    $stmt = mysqli_prepare($koneksi, "UPDATE absensi_dosen SET waktu_selesai = NOW() WHERE pertemuan_id = ? AND dosen_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $pertemuan_id, $dosen_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $_SESSION['success'] = "Sesi mengajar telah selesai dicatat pada " . date('H:i') . ". Terima kasih!";
    
    // Notifikasi ke Admin
    notifKeSemuaAdmin($koneksi, "Selesai Mengajar: $nama_dosen", "Dosen $nama_dosen telah menyelesaikan perkuliahan $nama_mapel ($nama_pertemuan) pada " . date('H:i') . ".", "/admin/absensi/index.php");

} else {
    // Check-in / Simpan presensi mengajar
    $stmt = mysqli_prepare($koneksi, 
        "INSERT INTO absensi_dosen 
         (pertemuan_id, kelas_id, dosen_id, tanggal, waktu_masuk, status, metode, materi_disampaikan, catatan) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
         ON DUPLICATE KEY UPDATE 
         kelas_id = VALUES(kelas_id),
         tanggal = VALUES(tanggal),
         status = VALUES(status), 
         metode = VALUES(metode), 
         materi_disampaikan = VALUES(materi_disampaikan), 
         catatan = VALUES(catatan)"
    );
    mysqli_stmt_bind_param($stmt, "iiissssss", 
        $pertemuan_id, $kelas_id, $dosen_id, $tanggal_sekarang, $waktu_sekarang, 
        $status, $metode, $materi_disampaikan, $catatan
    );

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);

        // Jika Dosen mencentang auto buka presensi taruna
        if ($auto_buka_taruna && $status === 'Hadir') {
            $tutup = date('Y-m-d H:i:s', strtotime("+$durasi_taruna minutes"));
            $stmt_buka = mysqli_prepare($koneksi, 
                "UPDATE pertemuan 
                 SET ada_absensi = 1, status_absensi = 'buka', absensi_buka = NOW(), absensi_tutup = ? 
                 WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt_buka, "si", $tutup, $pertemuan_id);
            mysqli_stmt_execute($stmt_buka);
            mysqli_stmt_close($stmt_buka);

            // Broadcast notifikasi ke seluruh Taruna di kelas
            $pesan_taruna = "Presensi kelas $nama_mapel ($nama_pertemuan) telah dibuka oleh Dosen selama $durasi_taruna menit (s/d " . date('H:i', strtotime($tutup)) . "). Silakan isi presensi!";
            notifKeTarunaDiKelas($koneksi, $kelas_id, "Presensi Dibuka", $pesan_taruna, "/taruna/kelas.php?kelas_id=$kelas_id");
        }

        // 1. Notifikasi ke SEMUA Admin
        $pesan_admin = "Dosen $nama_dosen telah mengisi presensi mengajar ($status, $metode) untuk mata pelajaran $nama_mapel ($nama_pertemuan).";
        notifKeSemuaAdmin($koneksi, "Presensi Pengajar: $nama_dosen", $pesan_admin, "/admin/absensi/index.php");

        // 2. Notifikasi konfirmasi ke Dosen
        kirimNotifikasi($koneksi, $user_id, "Presensi Mengajar Tersimpan", "Presensi mengajar Anda untuk $nama_mapel ($nama_pertemuan) telah berhasil disimpan ($status).", "/dosen/DaftarHadir/index.php");

        $_SESSION['success'] = "Presensi mengajar berhasil disimpan!" . ($auto_buka_taruna ? " Presensi Taruna juga otomatis dibuka selama $durasi_taruna menit." : "");
    } else {
        $_SESSION['error'] = "Gagal menyimpan presensi mengajar: " . mysqli_error($koneksi);
    }
}

$redirect        = $_POST['redirect'] ?? 'kelas';
$filter_kelas_id = (int)($_POST['filter_kelas_id'] ?? 0);
if ($redirect === 'daftar_hadir') {
    $qs = "tab=dosen" . ($filter_kelas_id > 0 ? "&kelas_id=$filter_kelas_id" : "");
    header("Location: " . baseUrl() . "/dosen/DaftarHadir/index.php?$qs");
} else {
    header("Location: " . baseUrl() . "/dosen/kelas.php?kelas_id=$kelas_id");
}
exit;

