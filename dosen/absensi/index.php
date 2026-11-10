<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$kelas_param = isset($_GET['kelas_id']) ? '?kelas_id=' . (int)$_GET['kelas_id'] : '';
header("Location: " . baseUrl() . "/dosen/DaftarHadir/index.php" . $kelas_param);
exit;
