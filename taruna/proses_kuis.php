<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('taruna');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$kuis_id    = (int)($_POST['kuis_id'] ?? 0);
$kelas_id   = (int)($_POST['kelas_id'] ?? 0);
$mapel_id   = (int)($_POST['mapel_id'] ?? 0);
$sisa_waktu = isset($_POST['sisa_waktu']) ? max(0, (int)$_POST['sisa_waktu']) : null;
$jawaban    = $_POST['jawaban'] ?? [];
$user_id    = (int)$_SESSION['user_id'];

if ($kuis_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

// Ambil info kuis (termasuk waktu_tutup untuk cek auto-submit / keterlambatan)
$q_kuis = mysqli_query($koneksi, "SELECT judul, kelas_id, mapel_id, waktu_tutup FROM kuis WHERE id = $kuis_id LIMIT 1");
$kuis = mysqli_fetch_assoc($q_kuis);
$judul_kuis  = $kuis['judul'] ?? 'Kuis';
$waktu_tutup = $kuis['waktu_tutup'] ?? null;

if ($kelas_id <= 0 && $kuis) {
    $kelas_id = (int)$kuis['kelas_id'];
}

$is_waktu_habis = false;
if (!empty($waktu_tutup)) {
    $sekarang = date('Y-m-d H:i:s');
    if ($sekarang > $waktu_tutup) {
        $is_waktu_habis = true;
        $sisa_waktu = 0;
    } else {
        $sisa_waktu = max(0, strtotime($waktu_tutup) - time());
    }
}

$stmt = mysqli_prepare($koneksi, "SELECT id FROM taruna WHERE user_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$taruna_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$taruna_id  = (int)($taruna_row['id'] ?? 0);
mysqli_stmt_close($stmt);

// 1. Ambil semua kunci jawaban dari DB
$kunci_jawaban = [];
$q_soal = mysqli_query($koneksi, "SELECT id, jawaban_benar FROM kuis_soal WHERE kuis_id = $kuis_id");
while ($s = mysqli_fetch_assoc($q_soal)) {
    $kunci_jawaban[$s['id']] = $s['jawaban_benar'];
}

// 2. Hitung skor (tetap diproses walaupun auto-submit saat waktu habis)
$total_soal = count($kunci_jawaban);
$benar = 0;

if (is_array($jawaban)) {
    foreach ($jawaban as $soal_id => $jawab_taruna) {
        if (isset($kunci_jawaban[$soal_id]) && $jawab_taruna === $kunci_jawaban[$soal_id]) {
            $benar++;
        }
    }
}

$skor = ($total_soal > 0) ? round(($benar / $total_soal) * 100) : 0;

// 3. Simpan ke DB (insert or update, termasuk kelas_id dan sisa_waktu)
$stmt = mysqli_prepare($koneksi,
    "INSERT INTO kuis_jawaban (kuis_id, taruna_id, kelas_id, skor, sisa_waktu)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE kelas_id = VALUES(kelas_id), skor = VALUES(skor), sisa_waktu = VALUES(sisa_waktu)"
);
mysqli_stmt_bind_param($stmt, "iiiii", $kuis_id, $taruna_id, $kelas_id, $skor, $sisa_waktu);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$nama_taruna = $_SESSION['nama_lengkap'] ?? 'Taruna';

// 4. Notifikasi ke Dosen Pengampu Kelas
notifKeDosenKelas($koneksi, $kelas_id, "Kuis Selesai: $judul_kuis", "$nama_taruna telah menyelesaikan kuis '$judul_kuis' dengan skor $skor/100.", "/dosen/detail_kuis.php?kuis_id=$kuis_id&kelas_id=$kelas_id");

// 5. Notifikasi hasil ke Taruna
kirimNotifikasi($koneksi, $user_id, "Hasil Kuis: $judul_kuis", "Anda telah menyelesaikan kuis '$judul_kuis' dengan skor $skor dari 100 ($benar dari $total_soal soal benar).", "/taruna/kelas.php?kelas_id=$kelas_id");

$catatan_waktu = $is_waktu_habis ? " (dikirim otomatis saat waktu berakhir)" : "";
$_SESSION['success'] = "Kuis selesai$catatan_waktu! Skor Anda: <strong>$skor</strong> dari 100 ($benar dari $total_soal soal benar).";
header("Location: kelas.php?kelas_id=$kelas_id");
exit;
