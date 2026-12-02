<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id     = (int)$_POST['mapel_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$pertemuan_id = (int)$_POST['pertemuan_id'];
$judul_utama  = trim($_POST['judul']);
$deskripsi    = trim($_POST['deskripsi']);
$url_lampiran = trim($_POST['url_lampiran'] ?? '');

if ($url_lampiran !== '' && !filter_var($url_lampiran, FILTER_VALIDATE_URL)) {
    $_SESSION['error'] = "Format URL Referensi tidak valid.";
    header("Location: kelas.php?kelas_id=$kelas_id"); exit;
}

if (!isset($_FILES['file_materi']) || empty($_FILES['file_materi']['name'][0])) {
    $_SESSION['error'] = "Pilih minimal satu file untuk diupload.";
    header("Location: kelas.php?kelas_id=$kelas_id"); exit;
}

$file_names = $_FILES['file_materi']['name'];
$file_tmps  = $_FILES['file_materi']['tmp_name'];
$upload_dir = __DIR__ . '/../uploads/materi/';

if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xlsx', 'xls', 'csv', 'zip', 'rar', 'jpg', 'jpeg', 'png'];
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
        $judul_file = (count($file_names) > 1) ? $judul_utama . " - File " . ($i+1) : $judul_utama;

        // Pencatatan Relasi Pengampu
        $q_dosen = mysqli_query($koneksi, "SELECT id FROM dosen WHERE user_id = " . (int)$_SESSION['user_id']);
        $dosen_id = mysqli_fetch_assoc($q_dosen)['id'] ?? 0;

        $cek_pengampu = mysqli_query($koneksi, "SELECT id FROM pengampu WHERE dosen_id = $dosen_id AND mapel_id = $mapel_id");
        if (mysqli_num_rows($cek_pengampu) == 0 && $dosen_id > 0) {
            mysqli_query($koneksi, "INSERT INTO pengampu (dosen_id, mapel_id) VALUES ($dosen_id, $mapel_id)");
        }
                
        $stmt = mysqli_prepare($koneksi, "INSERT INTO materi (mapel_id, kelas_id, pertemuan_id, judul, deskripsi, file_path, url_lampiran) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iiissss", $mapel_id, $kelas_id, $pertemuan_id, $judul_file, $deskripsi, $new_filename, $url_lampiran);
        if (mysqli_stmt_execute($stmt)) {
            $berhasil++;
        } else {
            $gagal++;
        }
        mysqli_stmt_close($stmt);
    } else {
        $gagal++;
    }
}

if ($berhasil > 0) {
    // FILTER DISTRIBUSI TARUNA BERDASARKAN JURUSAN MAPEL
    $q_m = mysqli_query($koneksi, "SELECT nama_mapel, jurusan FROM mata_pelajaran WHERE id = $mapel_id LIMIT 1");
    $m = mysqli_fetch_assoc($q_m);
    $nama_mapel = $m['nama_mapel'] ?? 'Mata Pelajaran';
    $jurusan_mapel = $m['jurusan'] ?? 'Semua';

    $pesan_notif = "Dosen mengunggah materi: $judul_utama pada $nama_mapel.";
    $link_notif = "/taruna/kelas.php?kelas_id=$kelas_id";
    $judul_notif = "Materi Baru";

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

    $_SESSION['success'] = "$berhasil file materi berhasil diupload dan didistribusikan ke Taruna jurusan $jurusan_mapel." . ($gagal > 0 ? " ($gagal file gagal)" : "");
} else {
    $_SESSION['error'] = "Semua file gagal diupload. Periksa format file.";
}

header("Location: kelas.php?kelas_id=$kelas_id");
exit;
?>