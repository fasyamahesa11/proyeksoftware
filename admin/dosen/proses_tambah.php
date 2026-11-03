<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('admin');

// Pastikan request adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// 1. Ambil dan Bersihkan Input
$nama_lengkap    = trim($_POST['nama_lengkap'] ?? '');
$email           = trim($_POST['email'] ?? '');
$username        = trim($_POST['username'] ?? '');
$password        = $_POST['password'] ?: 'dosen123'; // Default jika kosong
// Generate NIP Otomatis berdasarkan tahun saat ini
$tahun_sekarang  = date('Y'); // cth: 2026
$nip             = generateNIP($koneksi, $tahun_sekarang);
$jabatan         = trim($_POST['jabatan'] ?? '');
$bidang_keahlian = trim($_POST['bidang_keahlian'] ?? '');

// Simpan old input untuk mengisi ulang form jika terjadi error
$_SESSION['old'] = compact('nama_lengkap', 'email', 'username', 'nip', 'jabatan', 'bidang_keahlian');

// 2. Validasi Dasar
if (empty($nama_lengkap) || empty($email) || empty($username)) {
    $_SESSION['error'] = "Field bertanda bintang (*) wajib diisi.";
    header("Location: tambah.php");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Format email tidak valid.";
    header("Location: tambah.php");
    exit;
}

// 3. Cek Duplikasi (Lebih Ringkas)
// Cek Username atau Email
$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $username, $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "Username atau Email sudah digunakan.";
    header("Location: tambah.php");
    exit;
}
mysqli_stmt_close($stmt);

// Cek NIP
$stmt = mysqli_prepare($koneksi, "SELECT id FROM dosen WHERE nip = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $nip);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    $_SESSION['error'] = "NIP sudah terdaftar.";
    header("Location: tambah.php");
    exit;
}
mysqli_stmt_close($stmt);

// 4. Proses Simpan (Database Transaction)
$hash_password = password_hash($password, PASSWORD_DEFAULT);

mysqli_begin_transaction($koneksi);

try {
    // Insert ke tabel users
    $stmt_user = mysqli_prepare($koneksi, 
        "INSERT INTO users (nama_lengkap, username, email, password, role, no_induk, status) 
         VALUES (?, ?, ?, ?, 'dosen', ?, 'aktif')"
    );
    mysqli_stmt_bind_param($stmt_user, "sssss", $nama_lengkap, $username, $email, $hash_password, $nip);
    mysqli_stmt_execute($stmt_user);
    $user_id = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt_user);

    // Insert ke tabel dosen
    $stmt_dosen = mysqli_prepare($koneksi,
        "INSERT INTO dosen (user_id, nip, jabatan, bidang_keahlian) 
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt_dosen, "isss", $user_id, $nip, $jabatan, $bidang_keahlian);
    mysqli_stmt_execute($stmt_dosen);
    mysqli_stmt_close($stmt_dosen);

    // Commit (Simpan permanen)
    mysqli_commit($koneksi);

    // Bersihkan session & set pesan sukses
    unset($_SESSION['old']);
    $_SESSION['success'] = "Data dosen <b>" . htmlspecialchars($nama_lengkap) . "</b> berhasil ditambahkan!";
    header("Location: index.php");
    exit;

} catch (Exception $e) {
    // Rollback (Batalkan semua jika ada error)
    mysqli_rollback($koneksi);
    
    // Jangan tampilkan error mentah-mentah ke user (keamanan), log saja
    error_log("Gagal insert dosen: " . $e->getMessage());
    
    $_SESSION['error'] = "Terjadi kesalahan sistem. Gagal menyimpan data.";
    header("Location: tambah.php");
    exit;
}