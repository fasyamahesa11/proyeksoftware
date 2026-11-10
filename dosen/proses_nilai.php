<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header("Location: dashboard.php"); 
    exit; 
}

$kumpul_id = (int)($_POST['kumpul_id'] ?? 0);
$tugas_id  = (int)($_POST['tugas_id'] ?? 0);
$nilai     = max(0, min(100, (int)($_POST['nilai'] ?? 0))); // Pastikan 0-100
$catatan   = trim($_POST['catatan_dosen'] ?? '');

if ($kumpul_id <= 0 || $tugas_id <= 0) {
    header("Location: dashboard.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "UPDATE pengumpulan_tugas SET nilai = ?, catatan_dosen = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, "isi", $nilai, $catatan, $kumpul_id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // Ambil info taruna dan tugas untuk notifikasi
    $q_info = mysqli_query($koneksi, 
        "SELECT pt.taruna_id, t.judul AS judul_tugas, t.kelas_id 
         FROM pengumpulan_tugas pt 
         JOIN tugas t ON t.id = pt.tugas_id 
         WHERE pt.id = $kumpul_id LIMIT 1"
    );
    $info = mysqli_fetch_assoc($q_info);

    if ($info) {
        $judul_tugas = $info['judul_tugas'];
        $kelas_id    = $info['kelas_id'];
        $pesan = "Tugas '$judul_tugas' telah dinilai oleh Dosen dengan skor $nilai/100." . (!empty($catatan) ? " Catatan: $catatan" : "");
        notifKeTaruna($koneksi, $info['taruna_id'], "Nilai Tugas: $judul_tugas", $pesan, "/taruna/kelas.php?kelas_id=$kelas_id");
    }

    $_SESSION['success'] = "Nilai berhasil disimpan dan notifikasi telah dikirim ke Taruna!";
} else {
    $_SESSION['error'] = "Gagal menyimpan nilai.";
}

header("Location: nilai_tugas.php?tugas_id=$tugas_id");
exit;
