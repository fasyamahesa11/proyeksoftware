<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$jurusan = isset($_GET['jurusan']) ? trim($_GET['jurusan']) : '';

if (empty($jurusan)) {
    echo '';
    exit;
}

// Tentukan prefix
$prefix = '';
if ($jurusan === 'AVSEC') $prefix = 'AVS';
elseif ($jurusan === 'Airlines Crew') $prefix = 'CREW';
else $prefix = 'UMUM';

// Cari kode terakhir dengan prefix yang sesuai
$search = $prefix . '-%';
$stmt = mysqli_prepare($koneksi, "SELECT kode_mapel FROM mata_pelajaran WHERE kode_mapel LIKE ? ORDER BY kode_mapel DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $search);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if ($row) {
    // Ekstrak nomor urut terakhir (setelah tanda '-')
    $last_kode = $row['kode_mapel'];
    $parts = explode('-', $last_kode);
    $last_no = (int)end($parts);
    $new_no = $last_no + 1;
} else {
    // Jika belum ada, mulai dari 1
    $new_no = 1;
}

// Format 3 digit (001, 002, dst)
$kode_baru = $prefix . '-' . str_pad($new_no, 3, '0', STR_PAD_LEFT);

echo $kode_baru;
exit;
?>