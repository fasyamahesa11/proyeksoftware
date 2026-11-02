<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: dashboard.php"); exit; }

$kuis_id  = (int)$_POST['kuis_id'];
$mapel_id = (int)$_POST['mapel_id'];
$jawaban  = $_POST['jawaban'] ?? [];
$user_id  = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_id = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['id'];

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

// 3. Simpan ke DB
$stmt = mysqli_prepare($koneksi, "INSERT INTO kuis_jawaban (kuis_id, taruna_id, skor) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, "iii", $kuis_id, $taruna_id, $skor);
mysqli_stmt_execute($stmt);

$_SESSION['success'] = "Kuis selesai! Skor Anda: <strong>$skor</strong> dari 100.";
header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>