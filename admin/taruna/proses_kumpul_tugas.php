<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$tugas_id  = (int)$_POST['tugas_id'];
$mapel_id  = (int)$_POST['mapel_id'];
$user_id   = $_SESSION['user_id'];

// Ambil taruna_id
$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id = $taruna['id'];

// Cek Deadline
$q_t = mysqli_query($koneksi, "SELECT deadline FROM tugas WHERE id = $tugas_id");
$tugas = mysqli_fetch_assoc($q_t);
$sekarang = date('Y-m-d H:i:s');
$terlambat = ($sekarang > $tugas['deadline']) ? 1 : 0;

$ext = strtolower(pathinfo($_FILES['file_jawaban']['name'], PATHINFO_EXTENSION));
$new_filename = uniqid('jawaban_') . '.' . $ext;
$upload_dir = __DIR__ . '/../uploads/tugas/';

if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

if (move_uploaded_file($_FILES['file_jawaban']['tmp_name'], $upload_dir . $new_filename)) {
    // Cek jika sudah pernah kumpul, maka update (Replace)
    $cek = mysqli_query($koneksi, "SELECT id FROM pengumpulan_tugas WHERE tugas_id = $tugas_id AND taruna_id = $taruna_id");
    
    if (mysqli_num_rows($cek) > 0) {
        $id_kumpul = mysqli_fetch_assoc($cek)['id'];
        $stmt = mysqli_prepare($koneksi, "UPDATE pengumpulan_tugas SET file_jawaban = ?, waktu_kumpul = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_filename, $id_kumpul);
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO pengumpulan_tugas (tugas_id, taruna_id, file_jawaban) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $tugas_id, $taruna_id, $new_filename);
    }
    
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = $terlambat ? "Tugas dikumpulkan (TERLAMBAT)." : "Tugas berhasil dikumpulkan!";
} else {
    $_SESSION['error'] = "Gagal mengunggah file.";
}

header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>