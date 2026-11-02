<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: index.php"); exit; }

$dosen_id  = (int)($_POST['dosen_id'] ?? 0);
$mapel_ids = $_POST['mapel_ids'] ?? []; // Berupa array ID mapel

if ($dosen_id <= 0) { header("Location: index.php"); exit; }

mysqli_begin_transaction($koneksi);
try {
    // 1. Hapus dulu semua pengampu lama untuk dosen ini
    $stmt = mysqli_prepare($koneksi, "DELETE FROM pengampu WHERE dosen_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $dosen_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 2. Insert ulang pengampu baru (sesuai centang)
    if (!empty($mapel_ids)) {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO pengampu (dosen_id, mapel_id) VALUES (?, ?)");
        foreach ($mapel_ids as $mapel_id) {
            $m_id = (int)$mapel_id;
            mysqli_stmt_bind_param($stmt, "ii", $dosen_id, $m_id);
            mysqli_stmt_execute($stmt);
        }
        mysqli_stmt_close($stmt);
    }

    mysqli_commit($koneksi);
    $_SESSION['success'] = "Pengampu berhasil diperbarui!";
    header("Location: index.php");
    exit;
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal: " . $e->getMessage();
    header("Location: atur.php?dosen_id=$dosen_id");
    exit;
}
?>