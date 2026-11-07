<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$mapel_id     = (int)$_POST['mapel_id'];
$kelas_id     = (int)$_POST['kelas_id'];
$pertemuan_id = (int)$_POST['pertemuan_id'];
$judul        = trim($_POST['judul']);
$deskripsi    = trim($_POST['deskripsi']);

$stmt = mysqli_prepare($koneksi, "INSERT INTO kuis (mapel_id, kelas_id, pertemuan_id, judul, deskripsi) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iiiss", $mapel_id, $kelas_id, $pertemuan_id, $judul, $deskripsi);
mysqli_stmt_execute($stmt);
$kuis_id = mysqli_insert_id($koneksi);

// Simpan soal
if (isset($_POST['pertanyaan'])) {
    for ($i = 0; $i < count($_POST['pertanyaan']); $i++) {
        $p = $_POST['pertanyaan'][$i];
        $a = $_POST['pilihan_a'][$i];
        $b = $_POST['pilihan_b'][$i];
        $c = $_POST['pilihan_c'][$i];
        $d = $_POST['pilihan_d'][$i];
        $kunci = $_POST['jawaban_benar'][$i];

        if (!empty($p)) {
            $stmt_s = mysqli_prepare($koneksi, "INSERT INTO kuis_soal (kuis_id, pertanyaan, pilihan_a, pilihan_b, pilihan_c, pilihan_d, jawaban_benar) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_s, "issssss", $kuis_id, $p, $a, $b, $c, $d, $kunci);
            mysqli_stmt_execute($stmt_s);
        }
    }
}
$_SESSION['success'] = "Kuis berhasil dibuat!";
header("Location: kelas.php?kelas_id=$kelas_id");
exit;
notifKeTarunaDiKelas($koneksi, $kelas_id, "Kuis Baru", "Dosen membuka kuis: $judul.", "/taruna/kelas.php?kelas_id=$kelas_id");
?>
