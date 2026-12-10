<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    // Jika bukan POST, kembalikan ke halaman tugas, jangan ke dashboard
    header("Location: tugas/index.php"); 
    exit; 
}

$tugas_id = (int)$_POST['tugas_id'];
$user_id  = $_SESSION['user_id'];

// ==========================================
// TRIK PINTAR: Cari kelas_id dari berbagai sumber
// ==========================================
$kelas_id = 0;

// 1. Cek dari POST form
if (isset($_POST['kelas_id']) && $_POST['kelas_id'] > 0) {
    $kelas_id = (int)$_POST['kelas_id'];
} 
// 2. Cek dari URL (jika form action mengirim via GET)
elseif (isset($_GET['kelas_id']) && $_GET['kelas_id'] > 0) {
    $kelas_id = (int)$_GET['kelas_id'];
} 
// 3. Cek dari database berdasarkan tugas_id (Paling Aman)
else {
    $q_tugas = mysqli_query($koneksi, "SELECT kelas_id FROM tugas WHERE id = $tugas_id");
    $data_tugas = mysqli_fetch_assoc($q_tugas);
    $kelas_id = $data_tugas['kelas_id'] ?? 0;
}

// Jika tetap tidak ketemu, lempar ke Dashboard
if ($kelas_id <= 0) {
    $_SESSION['error'] = "Terjadi kesalahan sistem (Kelas tidak diketahui).";
    header("Location: dashboard.php"); 
    exit;
}

// ==========================================
// PROSES UPLOAD
// ==========================================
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

if (!isset($_FILES['file_jawaban']) || $_FILES['file_jawaban']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['error'] = "Pilih file tugas terlebih dahulu.";
    header("Location: kelas.php?kelas_id=$kelas_id"); 
    exit;
}

$file_name = $_FILES['file_jawaban']['name'];
$file_tmp  = $_FILES['file_jawaban']['tmp_name'];
$ext       = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
$allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xlsx', 'xls', 'csv', 'zip', 'rar', 'jpg', 'jpeg', 'png'];

if (!in_array($ext, $allowed)) {
    $_SESSION['error'] = "Format file tidak didukung. Gunakan PDF, DOC/DOCX, PPT/PPTX, XLS/XLSX, CSV, JPG/PNG, ZIP, atau RAR.";
    header("Location: kelas.php?kelas_id=$kelas_id"); 
    exit;
}

$new_filename = uniqid('jawaban_') . '.' . $ext;
$upload_dir = __DIR__ . '/../uploads/tugas/';

if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

if (move_uploaded_file($file_tmp, $upload_dir . $new_filename)) {
    // Ambil deadline tugas untuk menandai keterlambatan (tetap izinkan upload meski lewat deadline)
    $q_tugas_dl = mysqli_query($koneksi, "SELECT judul, deadline FROM tugas WHERE id = $tugas_id LIMIT 1");
    $info_tugas = $q_tugas_dl ? mysqli_fetch_assoc($q_tugas_dl) : null;
    $judul_tugas = $info_tugas['judul'] ?? 'Tugas';
    $deadline_tugas = $info_tugas['deadline'] ?? null;
    $is_terlambat = (!empty($deadline_tugas) && date('Y-m-d H:i:s') > $deadline_tugas) ? 1 : 0;

    $cek = mysqli_query($koneksi, "SELECT id FROM pengumpulan_tugas WHERE tugas_id = $tugas_id AND taruna_id = $taruna_id");
    
    if (mysqli_num_rows($cek) > 0) {
        $id_kumpul = mysqli_fetch_assoc($cek)['id'];
        $stmt = mysqli_prepare($koneksi, "UPDATE pengumpulan_tugas SET file_jawaban = ?, waktu_kumpul = NOW(), nilai = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_filename, $id_kumpul);
    } else {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO pengumpulan_tugas (tugas_id, taruna_id, file_jawaban, waktu_kumpul) VALUES (?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, "iis", $tugas_id, $taruna_id, $new_filename);
    }
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = $is_terlambat
            ? "Tugas berhasil dikumpulkan! (Status: <strong>Terlambat</strong> melewati tenggat waktu)"
            : "Tugas berhasil dikumpulkan tepat waktu!";
        
        // Notifikasi ke Dosen
        $ket_notif = $is_terlambat ? " (Terlambat)" : " (Tepat Waktu)";
        notifKeDosenKelas($koneksi, $kelas_id, "Pengumpulan Tugas", "Taruna mengumpulkan tugas: $judul_tugas$ket_notif", "/dosen/nilai_tugas.php?tugas_id=$tugas_id");
        
    } else {
        $_SESSION['error'] = "Gagal menyimpan data ke database.";
    }
} else {
    $_SESSION['error'] = "Gagal memindahkan file yang diupload.";
}

// SELALU KEMBALI KE HALAMAN KELAS
header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>