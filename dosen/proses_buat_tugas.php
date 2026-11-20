<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id     = (int)$_POST['mapel_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$pertemuan_id = (int)$_POST['pertemuan_id'];
$judul        = trim($_POST['judul']);
$instruksi    = trim($_POST['instruksi']);
$deadline     = $_POST['deadline'];

$file_lampiran = NULL;
if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
    $new_filename = uniqid('tugas_') . '.' . $ext;
    $upload_dir = __DIR__ . '/../uploads/tugas/';
    
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    if (move_uploaded_file($_FILES['file_lampiran']['tmp_name'], $upload_dir . $new_filename)) {
        $file_lampiran = $new_filename;
    }
}

// Pencatatan Relasi Pengampu
$q_dosen = mysqli_query($koneksi, "SELECT id FROM dosen WHERE user_id = " . (int)$_SESSION['user_id']);
$dosen_id = mysqli_fetch_assoc($q_dosen)['id'] ?? 0;

$cek_pengampu = mysqli_query($koneksi, "SELECT id FROM pengampu WHERE dosen_id = $dosen_id AND mapel_id = $mapel_id");
if (mysqli_num_rows($cek_pengampu) == 0 && $dosen_id > 0) {
    mysqli_query($koneksi, "INSERT INTO pengampu (dosen_id, mapel_id) VALUES ($dosen_id, $mapel_id)");
}

$stmt = mysqli_prepare($koneksi, "INSERT INTO tugas (mapel_id, kelas_id, pertemuan_id, judul, instruksi, deadline, file_lampiran) VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iiissss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $instruksi, $deadline, $file_lampiran);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // FILTER DISTRIBUSI TARUNA BERDASARKAN JURUSAN MAPEL
    $q_m = mysqli_query($koneksi, "SELECT nama_mapel, jurusan FROM mata_pelajaran WHERE id = $mapel_id LIMIT 1");
    $m = mysqli_fetch_assoc($q_m);
    $nama_mapel = $m['nama_mapel'] ?? 'Mata Pelajaran';
    $jurusan_mapel = $m['jurusan'] ?? 'Semua';

    $pesan_notif = "Tugas baru: $judul pada mata pelajaran $nama_mapel. Batas waktu: " . date('d M Y, H:i', strtotime($deadline));
    $link_notif = "/taruna/kelas.php?kelas_id=$kelas_id";
    $judul_notif = "Tugas Baru";

    $sql_taruna = ($jurusan_mapel === 'Semua') 
        ? "SELECT user_id FROM taruna" 
        : "SELECT user_id FROM taruna WHERE jurusan = '$jurusan_mapel'";
    
    $q_taruna = mysqli_query($koneksi, $sql_taruna);
    $stmt_notif = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, link, is_read) VALUES (?, ?, ?, ?, 0)");
    
    while($t = mysqli_fetch_assoc($q_taruna)) {
        mysqli_stmt_bind_param($stmt_notif, "isss", $t['user_id'], $judul_notif, $pesan_notif, $link_notif);
        mysqli_stmt_execute($stmt_notif);
    }
    mysqli_stmt_close($stmt_notif);
    
    $_SESSION['success'] = "Tugas baru berhasil dibuat dan didistribusikan ke Taruna jurusan $jurusan_mapel!";
} else {
    $_SESSION['error'] = "Gagal membuat tugas: " . mysqli_error($koneksi);
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>