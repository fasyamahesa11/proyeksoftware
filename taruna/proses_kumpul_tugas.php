<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$tugas_id  = (int)$_POST['tugas_id'];
$kelas_id = (int)$_POST['kelas_id'];
$user_id   = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

if (!isset($_FILES['file_jawaban']) || $_FILES['file_jawaban']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = "Pilih file tugas terlebih dahulu.";
    header("Location: kelas.php?kelas_id=$kelas_id"); exit;
}

$ext = strtolower(pathinfo($_FILES['file_jawaban']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['pdf', 'doc', 'docx', 'zip', 'rar'])) {
    $_SESSION['error'] = "Format file tidak didukung.";
    header("Location: kelas.php?kelas_id=$kelas_id"); exit;
}

$new_filename = uniqid('jawaban_') . '.' . $ext;
$upload_dir = __DIR__ . '/../uploads/tugas/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

if (move_uploaded_file($_FILES['file_jawaban']['tmp_name'], $upload_dir . $new_filename)) {
    $cek = mysqli_query($koneksi, "SELECT id FROM pengumpulan_tugas WHERE tugas_id = $tugas_id AND taruna_id = $taruna_id");
    
    if (mysqli_num_rows($cek) > 0) {
        // Jika sudah ada, timpa file lama dan reset nilai jadi NULL (harus dinilai ulang)
        $id_kumpul = mysqli_fetch_assoc($cek)['id'];
        $stmt = mysqli_prepare($koneksi, "UPDATE pengumpulan_tugas SET file_jawaban = ?, waktu_kumpul = NOW(), nilai = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_filename, $id_kumpul);
    } else {
        // Jika belum ada, insert baru
        $stmt = mysqli_prepare($koneksi, "INSERT INTO pengumpulan_tugas (tugas_id, taruna_id, file_jawaban) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $tugas_id, $taruna_id, $new_filename);
    }
    if (mysqli_stmt_execute($stmt)) {
        notifKeDosenKelas($koneksi, $kelas_id, "Pengumpulan Tugas", "Taruna telah mengumpulkan tugas.", "/dosen/nilai_tugas.php?tugas_id=$tugas_id");
        $_SESSION['success'] = "Tugas berhasil dikumpulkan!";
    }
    mysqli_stmt_execute($stmt);
    $_SESSION['success'] = "Tugas berhasil dikumpulkan!";
}
header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>