<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header("Location: dashboard.php"); 
    exit; 
}

$pertemuan_id = (int)($_POST['pertemuan_id'] ?? 0);
$kelas_id     = (int)($_POST['kelas_id'] ?? 0); // Menangkap kelas_id
$status       = $_POST['status'] ?? '';
$user_id      = $_SESSION['user_id'];

// Validasi
if ($pertemuan_id <= 0 || $kelas_id <= 0 || !in_array($status, ['Hadir', 'Izin', 'Sakit'])) {
    $_SESSION['error'] = "Data absensi tidak valid.";
    header("Location: kelas.php?kelas_id=$kelas_id"); 
    exit;
}

// Ambil ID Taruna
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'] ?? 0;

if ($taruna_id === 0) {
    $_SESSION['error'] = "Data taruna tidak ditemukan.";
    header("Location: kelas.php?kelas_id=$kelas_id"); 
    exit;
}

// Cek jadwal absensi masih buka
$q = mysqli_query($koneksi, "SELECT absensi_buka, absensi_tutup, ada_absensi FROM pertemuan WHERE id = $pertemuan_id");
$p = mysqli_fetch_assoc($q);
$sekarang = date('Y-m-d H:i:s');
$is_buka = false;

// Cara 1: Cek window waktu absensi (toggle "Buka Cepat 2 Jam" atau auto_buka)
if ($p && $p['absensi_buka'] && $p['absensi_tutup']) {
    if ($sekarang >= $p['absensi_buka'] && $sekarang <= $p['absensi_tutup']) { 
        $is_buka = true; 
    }
}

// Cara 2: Cek flag ada_absensi = 1
if (!$is_buka && isset($p['ada_absensi']) && $p['ada_absensi'] == 1) {
    $is_buka = true;
}

// Cara 3 (FIX): Cek apakah dosen sudah check-in untuk pertemuan ini (sesi sedang berlangsung)
// Dosen bisa buka presensi tanpa auto_buka_taruna → tetap izinkan taruna absen
if (!$is_buka) {
    $q_dosen_aktif = mysqli_query($koneksi, 
        "SELECT id FROM absensi_dosen WHERE pertemuan_id = $pertemuan_id AND kelas_id = $kelas_id LIMIT 1"
    );
    if ($q_dosen_aktif && mysqli_num_rows($q_dosen_aktif) > 0) {
        $is_buka = true;
    }
}

if (!$is_buka) {
    $_SESSION['error'] = "Absensi sudah ditutup atau belum dimulai oleh dosen.";
    header("Location: kelas.php?kelas_id=$kelas_id"); 
    exit;
}

// Simpan/Update
$stmt = mysqli_prepare($koneksi, 
    "INSERT INTO absensi (pertemuan_id, taruna_id, status) 
     VALUES (?, ?, ?) 
     ON DUPLICATE KEY UPDATE status = ?, waktu_absen = NOW()"
);
mysqli_stmt_bind_param($stmt, "iiss", $pertemuan_id, $taruna_id, $status, $status);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // Ambil info nama taruna dan pertemuan untuk teks notifikasi yang informatif
    $nama_taruna = $_SESSION['nama_lengkap'] ?? 'Taruna';
    $q_info = mysqli_query($koneksi, "SELECT p.nama_pertemuan, mp.nama_mapel 
                                      FROM pertemuan p 
                                      JOIN mata_pelajaran mp ON mp.id = p.mapel_id 
                                      WHERE p.id = $pertemuan_id LIMIT 1");
    $info = mysqli_fetch_assoc($q_info);
    $nama_pertemuan = $info['nama_pertemuan'] ?? 'Pertemuan';
    $nama_mapel     = $info['nama_mapel'] ?? 'Mata Pelajaran';

    // 1. Notifikasi ke Dosen pengampu
    notifKeDosenKelas($koneksi, $kelas_id, "Presensi Taruna", "$nama_taruna mengisi daftar hadir ($status) pada $nama_mapel - $nama_pertemuan.", "/dosen/DaftarHadir/index.php?kelas_id=$kelas_id");

    // 2. Notifikasi konfirmasi ke Taruna yang bersangkutan
    kirimNotifikasi($koneksi, $user_id, "Presensi Berhasil Dicatat", "Presensi Anda pada $nama_mapel ($nama_pertemuan) telah tersimpan dengan status $status.", "/taruna/DaftarHadir/index.php");

    $_SESSION['success'] = "Presensi berhasil dicatat sebagai: <strong>$status</strong>.";
} else {
    $_SESSION['error'] = "Gagal menyimpan absensi: " . mysqli_error($koneksi);
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>