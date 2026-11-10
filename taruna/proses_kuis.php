<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header("Location: dashboard.php"); 
    exit; 
}

$kuis_id  = (int)($_POST['kuis_id'] ?? 0);
$kelas_id = (int)($_POST['kelas_id'] ?? 0);
$mapel_id = (int)($_POST['mapel_id'] ?? 0);
$jawaban  = $_POST['jawaban'] ?? [];
$user_id  = $_SESSION['user_id'];

if ($kuis_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

// Ambil info kuis jika kelas_id belum ada
$q_kuis = mysqli_query($koneksi, "SELECT judul, kelas_id, mapel_id FROM kuis WHERE id = $kuis_id LIMIT 1");
$kuis = mysqli_fetch_assoc($q_kuis);
$judul_kuis = $kuis['judul'] ?? 'Kuis';
if ($kelas_id <= 0 && $kuis) {
    $kelas_id = (int)$kuis['kelas_id'];
}

$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];
mysqli_stmt_close($stmt);

// 1. Ambil semua kunci jawaban dari DB
$kunci_jawaban = [];
$q_soal = mysqli_query($koneksi, "SELECT id, jawaban_benar FROM kuis_soal WHERE kuis_id = $kuis_id");
while ($s = mysqli_fetch_assoc($q_soal)) {
    $kunci_jawaban[$s['id']] = $s['jawaban_benar'];
}

// 2. Hitung skor
$total_soal = count($kunci_jawaban);
$benar = 0;

foreach ($jawaban as $soal_id => $jawab_taruna) {
    if (isset($kunci_jawaban[$soal_id]) && $jawab_taruna === $kunci_jawaban[$soal_id]) {
        $benar++;
    }
}

$skor = ($total_soal > 0) ? round(($benar / $total_soal) * 100) : 0;

// 3. Simpan ke DB (insert or update)
$stmt = mysqli_prepare($koneksi, "INSERT INTO kuis_jawaban (kuis_id, taruna_id, skor) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE skor = ?");
mysqli_stmt_bind_param($stmt, "iiii", $kuis_id, $taruna_id, $skor, $skor);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$nama_taruna = $_SESSION['nama_lengkap'] ?? 'Taruna';

// 4. Notifikasi ke Dosen Pengampu Kelas
notifKeDosenKelas($koneksi, $kelas_id, "Kuis Selesai: $judul_kuis", "$nama_taruna telah menyelesaikan kuis '$judul_kuis' dengan skor $skor/100.", "/dosen/detail_kuis.php?kuis_id=$kuis_id&kelas_id=$kelas_id");

// 5. Notifikasi hasil ke Taruna
kirimNotifikasi($koneksi, $user_id, "Hasil Kuis: $judul_kuis", "Anda telah menyelesaikan kuis '$judul_kuis' dengan skor $skor dari 100 ($benar dari $total_soal soal benar).", "/taruna/kelas.php?kelas_id=$kelas_id");

$_SESSION['success'] = "Kuis selesai! Skor Anda: <strong>$skor</strong> dari 100 ($benar dari $total_soal soal benar).";
header("Location: kelas.php?kelas_id=$kelas_id");
exit;
