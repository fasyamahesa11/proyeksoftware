<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header("Location: dashboard.php"); 
    exit; 
}

$mapel_id     = (int)$_POST['mapel_id'];
$kelas_id = (int)$_POST['kelas_id'];
$pertemuan_id = (int)$_POST['pertemuan_id'];
$judul        = trim($_POST['judul']);
$instruksi    = trim($_POST['instruksi'] ?? '');
$deadline     = $_POST['deadline'];

$file_lampiran = NULL;

// Cek apakah dosen mengunggah file lampiran (opsional)
if (isset($_FILES['file_lampiran']) && $_FILES['file_lampiran']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['file_lampiran']['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'doc', 'docx', 'zip', 'rar', 'ppt', 'pptx'];
    
    if (in_array($ext, $allowed)) {
        $new_filename = uniqid('lampiran_') . '.' . $ext;
        $upload_dir = __DIR__ . '/../uploads/tugas/';
        
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        if (move_uploaded_file($_FILES['file_lampiran']['tmp_name'], $upload_dir . $new_filename)) {
            $file_lampiran = $new_filename;
        }
    } else {
        $_SESSION['error'] = "Format lampiran tidak didukung.";
        header("Location: kelas.php?mapel_id=$mapel_id");
        exit;
    }
}

// Simpan ke database
$stmt = mysqli_prepare($koneksi, "INSERT INTO tugas (mapel_id, kelas_id, pertemuan_id, judul, instruksi, deadline, file_lampiran) VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iiissss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $instruksi, $deadline, $file_lampiran);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Tugas baru berhasil dibuat!";
} else {
    $_SESSION['error'] = "Gagal menyimpan tugas ke database.";
}
// Kirim Notifikasi ke Semua Taruna
$taruna_ids = getAllTarunaIds($koneksi);
foreach ($taruna_ids as $tid) {
    kirimNotifikasi($koneksi, $tid, "Tugas Baru: " . $judul, "Dosen telah memberikan tugas baru. Cek tenggat waktunya!", "/taruna/kelas.php?mapel_id=" . $mapel_id);
}

header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>