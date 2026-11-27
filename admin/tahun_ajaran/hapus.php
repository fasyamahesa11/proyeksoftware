<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

$ta_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($ta_id <= 0) { header("Location: index.php"); exit; }

// Cek apakah tahun ajaran ini statusnya aktif (tidak boleh dihapus)
$q = mysqli_query($koneksi, "SELECT status, tahun FROM tahun_ajaran WHERE id = $ta_id");
$ta = mysqli_fetch_assoc($q);

if (!$ta) {
    $_SESSION['error'] = "Tahun ajaran tidak ditemukan.";
    header("Location: index.php"); exit;
}

if ($ta['status'] === 'aktif') {
    $_SESSION['error'] = "Tahun ajaran yang sedang aktif TIDAK bisa dihapus. Buat tahun ajaran baru terlebih dahulu untuk mengarsipkan tahun ini.";
    header("Location: index.php"); exit;
}

mysqli_begin_transaction($koneksi);
try {
    // Hapus berurutan dari tabel anak ke induk
    mysqli_query($koneksi, "DELETE pt FROM pengumpulan_tugas pt JOIN tugas t ON t.id = pt.tugas_id JOIN kelas k ON k.id = t.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE a FROM absensi a JOIN pertemuan p ON p.id = a.pertemuan_id JOIN kelas k ON k.id = p.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE kj FROM kuis_jawaban kj JOIN kuis ku ON ku.id = kj.kuis_id JOIN kelas k ON k.id = ku.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE ks FROM kuis_soal ks JOIN kuis ku ON ku.id = ks.kuis_id JOIN kelas k ON k.id = ku.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE ku FROM kuis ku JOIN kelas k ON k.id = ku.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE fb FROM forum_balasan fb JOIN forum f ON f.id = fb.forum_id JOIN kelas k ON k.id = f.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE f FROM forum f JOIN kelas k ON k.id = f.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE m FROM materi m JOIN kelas k ON k.id = m.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE t FROM tugas t JOIN kelas k ON k.id = t.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE p FROM pertemuan p JOIN kelas k ON k.id = p.kelas_id WHERE k.tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE FROM kelas WHERE tahun_ajaran_id = $ta_id");
    mysqli_query($koneksi, "DELETE FROM tahun_ajaran WHERE id = $ta_id");

    mysqli_commit($koneksi);
    $_SESSION['success'] = "Tahun ajaran <strong>{$ta['tahun']}</strong> berhasil dihapus permanen.";
} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal menghapus: " . $e->getMessage();
}

header("Location: index.php");
exit;
?>