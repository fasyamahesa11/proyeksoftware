<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id     = (int)$_POST['mapel_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$pertemuan_id = (int)$_POST['pertemuan_id'];
$judul_utama  = trim($_POST['judul']);
$deskripsi    = trim($_POST['deskripsi']);

if (!isset($_FILES['file_materi']) || empty($_FILES['file_materi']['name'][0])) {
    $_SESSION['error'] = "Pilih minimal satu file untuk diupload.";
    header("Location: kelas.php?kelas_id=$kelas_id"); exit;
}

$file_names = $_FILES['file_materi']['name'];
$file_tmps  = $_FILES['file_materi']['tmp_name'];
$upload_dir = __DIR__ . '/../uploads/materi/';

if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip'];
$berhasil = 0;
$gagal = 0;

for ($i = 0; $i < count($file_names); $i++) {
    $file_name = $file_names[$i];
    $file_tmp  = $file_tmps[$i];
    $ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        $gagal++;
        continue;
    }

    $new_filename = uniqid('materi_') . '.' . $ext;
    if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
        // Simpan ke database dengan judul file (jika lebih dari 1 file, tambahkan nomor)
        $judul_file = (count($file_names) > 1) ? $judul_utama . " - File " . ($i+1) : $judul_utama;
        
        $stmt = mysqli_prepare($koneksi, "INSERT INTO materi (mapel_id, kelas_id, pertemuan_id, judul, deskripsi, file_path) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiisss", $mapel_id, $kelas_id, $pertemuan_id, $judul_file, $deskripsi, $new_filename);
        if (mysqli_stmt_execute($stmt)) {
            $berhasil++;
        if ($berhasil > 0) {
            notifKeTarunaDiKelas($koneksi, $kelas_id, "Materi Baru", "Dosen mengunggah materi baru di kelas Anda.", "/taruna/kelas.php?kelas_id=$kelas_id");
            $_SESSION['success'] = "$berhasil file berhasil diupload.";
        }
        } else {
            $gagal++;
        }
    } else {
        $gagal++;
    }
}

if ($berhasil > 0) {
    $_SESSION['success'] = "$berhasil file berhasil diupload." . ($gagal > 0 ? " ($gagal file gagal)" : "");
} else {
    $_SESSION['error'] = "Semua file gagal diupload. Periksa format file.";
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>