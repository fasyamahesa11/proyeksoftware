<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id = (int)$_POST['mapel_id'];
$kelas_id = (int)$_POST['kelas_id']; // Tangkap kelas_id
$pertemuan_id = (int)$_POST['pertemuan_id'];
$judul        = trim($_POST['judul']);
$deskripsi    = trim($_POST['deskripsi']);

if (!isset($_FILES['file_materi']) || $_FILES['file_materi']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = "Gagal mengunggah file. Pastikan Anda memilih file.";
    header("Location: kelas.php?mapel_id=$mapel_id"); exit;
}

$file_name = $_FILES['file_materi']['name'];
$file_tmp  = $_FILES['file_materi']['tmp_name'];

// Ambil ekstensi dengan aman
$ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
$allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip'];

if (!in_array($ext, $allowed)) {
    $_SESSION['error'] = "Format file ($ext) tidak didukung. Hanya PDF, DOC, DOCX, PPT, PPTX, ZIP.";
    header("Location: kelas.php?mapel_id=$mapel_id"); exit;
}

$new_filename = uniqid('materi_') . '.' . $ext;
$upload_dir   = __DIR__ . '/../uploads/materi/';

if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
    $stmt = mysqli_prepare($koneksi, "INSERT INTO materi (mapel_id, kelas_id, pertemuan_id, judul, deskripsi, file_path) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iiisss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $deskripsi, $new_filename);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Materi berhasil diupload!";
    } else {
        $_SESSION['error'] = "Gagal menyimpan ke database.";
    }
} else {
    $_SESSION['error'] = "Gagal memindahkan file ke folder server.";
}

header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>