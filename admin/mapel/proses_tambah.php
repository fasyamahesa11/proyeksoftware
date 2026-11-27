<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$kode_mapel = trim($_POST['kode_mapel'] ?? '');
$nama_mapel = trim($_POST['nama_mapel'] ?? '');
$deskripsi  = trim($_POST['deskripsi'] ?? '');
$jurusan    = trim($_POST['jurusan'] ?? 'Semua');

$_SESSION['old'] = compact('kode_mapel','nama_mapel','deskripsi','jurusan');

// Validasi: jika kode kosong, tolak
if (empty($kode_mapel)) {
    $_SESSION['error'] = "Kode Mapel tidak valid. Pilih jurusan terlebih dahulu.";
    header("Location: tambah.php"); exit;
}

// Cek duplikat kode mapel
$stmt = mysqli_prepare($koneksi, "SELECT id FROM mata_pelajaran WHERE kode_mapel = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kode_mapel);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Kode Mapel '$kode_mapel' sudah digunakan.";
    header("Location: tambah.php"); exit;
}
mysqli_stmt_close($stmt);

// MULAI PROSES SIMPAN
mysqli_begin_transaction($koneksi);

try {
    // 1. Insert ke tabel mata_pelajaran
    $stmt = mysqli_prepare($koneksi, "INSERT INTO mata_pelajaran (kode_mapel, nama_mapel, deskripsi, jurusan) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssss", $kode_mapel, $nama_mapel, $deskripsi, $jurusan);
    mysqli_stmt_execute($stmt);
    $mapel_id_baru = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    // 2. Ambil tahun ajaran aktif
    $q_ta = mysqli_query($koneksi, "SELECT id, tahun FROM tahun_ajaran WHERE status = 'aktif' LIMIT 1");
    $ta = mysqli_fetch_assoc($q_ta);

    if ($ta) {
        // 3. Buat kelas otomatis di tahun ajaran aktif
        $tahun_angka = substr($ta['tahun'], 0, 4);
        $kode_kelas_baru = $kode_mapel . '-' . $tahun_angka . '-' . str_pad($mapel_id_baru, 3, '0', STR_PAD_LEFT);

        $stmt_kelas = mysqli_prepare($koneksi, "INSERT INTO kelas (tahun_ajaran_id, mapel_id, kode_kelas, batch) VALUES (?, ?, ?, 'Semua')");
        mysqli_stmt_bind_param($stmt_kelas, "iis", $ta['id'], $mapel_id_baru, $kode_kelas_baru);
        mysqli_stmt_execute($stmt_kelas);
        mysqli_stmt_close($stmt_kelas);
    }

    // Commit transaksi jika semua query berhasil
    mysqli_commit($koneksi);

    unset($_SESSION['old']);
    $_SESSION['success'] = "Mata pelajaran <b>$nama_mapel</b> berhasil ditambahkan dan kelas otomatis dibuat untuk tahun ajaran aktif.";
    header("Location: index.php");
    exit;

} catch (Exception $e) {
    // Rollback jika ada error
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Gagal menyimpan data: " . $e->getMessage();
    header("Location: tambah.php");
    exit;
}
?>