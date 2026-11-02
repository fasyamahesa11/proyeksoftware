<?php
require_once __DIR__ . '/../koneksi.php';
cekRole('dosen');

$id       = (int)$_GET['id'];
$tipe     = $_GET['tipe']; // 'materi' atau 'tugas'
$mapel_id = (int)$_GET['mapel_id'];

if ($id > 0 && ($tipe === 'materi' || $tipe === 'tugas')) {
    $tabel = ($tipe === 'materi') ? 'materi' : 'tugas';
    
    // Opsional: Hapus file fisik dari folder uploads
    if ($tipe === 'materi') {
        $q = mysqli_query($koneksi, "SELECT file_path FROM materi WHERE id = $id");
        if ($row = mysqli_fetch_assoc($q)) {
            $file = __DIR__ . '/../uploads/materi/' . $row['file_path'];
            if (file_exists($file)) unlink($file);
        }
    }

    // Hapus dari database (CASCADE akan menghapus data terkait)
    mysqli_query($koneksi, "DELETE FROM $tabel WHERE id = $id");
    $_SESSION['success'] = ucfirst($tipe) . " berhasil dihapus.";
}

header("Location: kelas.php?mapel_id=$mapel_id");
exit;
?>