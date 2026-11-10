<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_muliaangkasaakademi";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");
date_default_timezone_set('Asia/Jakarta');

// ============================================
// Helper Functions
// ============================================

function cekLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . baseUrl() . "/login.php");
        exit;
    }
}

function cekRole($role_wajib) {
    cekLogin();
    if ($_SESSION['role'] !== $role_wajib) {
        redirectByRole($_SESSION['role']);
    }
}

function redirectByRole($role) {
    $base = baseUrl();
    switch ($role) {
        case 'admin':
            header("Location: $base/admin/dashboard.php");
            break;
        case 'dosen':
            header("Location: $base/dosen/dashboard.php");
            break;
        case 'taruna':
            header("Location: $base/taruna/dashboard.php");
            break;
        default:
            header("Location: $base/login.php");
    }
    exit;
}

function baseUrl() {
    return "/proyeksoftware_muliaangkasaakademi";
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
/**
 * Fungsi untuk mendapatkan gradasi warna unik berdasarkan ID Mapel
 */
function getMapelColor($id) {
    // Daftar palet warna yang profesional (Gradasi Kiri ke Kanan)
    $colors = [
        1 => 'linear-gradient(135deg, #0ea5e9 0%, #3b82f6 100%)', // Biru (Informatika)
        2 => 'linear-gradient(135deg, #8b5cf6 0%, #d946ef 100%)', // Ungu (Aerodinamika)
        3 => 'linear-gradient(135deg, #f59e0b 0%, #eab308 100%)', // Kuning (Bahasa Asing)
        4 => 'linear-gradient(135deg, #10b981 0%, #34d399 100%)', // Hijau
        5 => 'linear-gradient(135deg, #ef4444 0%, #f87171 100%)', // Merah
        6 => 'linear-gradient(135deg, #14b8a6 0%, #2dd4bf 100%)', // Teal
        7 => 'linear-gradient(135deg, #6366f1 0%, #818cf8 100%)', // Indigo
        8 => 'linear-gradient(135deg, #f97316 0%, #fb923c 100%)', // Oranye
    ];
    
    // Jika ID > 8, kita pakai modulus agar warnanya berulang
    $index = ($id % 8 == 0) ? 8 : ($id % 8);
    return $colors[$index];
}
/** Fungsi untuk mengirim notifikasi ke user */
function kirimNotifikasi($koneksi, $user_id_penerima, $judul, $pesan, $link = null) {
    $stmt = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, link) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "isss", $user_id_penerima, $judul, $pesan, $link);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Fungsi untuk mengambil semua ID taruna (untuk broadcast notifikasi tugas/kuis)
 */
function getAllTarunaIds($koneksi) {
    $ids = [];
    $q = mysqli_query($koneksi, "SELECT id FROM users WHERE role = 'taruna' AND status = 'aktif'");
    while($r = mysqli_fetch_assoc($q)) { $ids[] = $r['id']; }
    return $ids;
}

/**
 * Fungsi untuk mengambil ID dosen dari mapel tertentu
 */
function getDosenIdByMapel($koneksi, $mapel_id) {
    $q = mysqli_query($koneksi, "SELECT d.user_id FROM pengampu p JOIN dosen d ON d.id = p.dosen_id WHERE p.mapel_id = $mapel_id LIMIT 1");
    $r = mysqli_fetch_assoc($q);
    return $r ? $r['user_id'] : null;
}
/**
 * Fungsi Generate NPM Otomatis
 * Format: Tahun (4 digit) + Kode Jurusan (2 digit) + No Urut (3 digit)
 */
function generateNPM($koneksi, $angkatan, $jurusan) {
    // Tentukan kode jurusan
    $kode_jurusan = ($jurusan === 'AVSEC') ? '01' : '02';
    
    // Cari nomor urut terakhir untuk jurusan dan tahun ini
    $prefix = $angkatan . $kode_jurusan;
    $q = mysqli_query($koneksi, "SELECT nit FROM taruna WHERE nit LIKE '$prefix%' ORDER BY nit DESC LIMIT 1");
    $last = mysqli_fetch_assoc($q);
    
    if ($last) {
        // Ambil 3 digit terakhir, tambah 1
        $last_no = (int)substr($last['nit'], -3);
        $new_no = str_pad($last_no + 1, 3, '0', STR_PAD_LEFT);
    } else {
        // Jika belum ada, mulai dari 001
        $new_no = '001';
    }
    
    return $prefix . $new_no;
}
/**
 * Fungsi Generate NIP Otomatis untuk Dosen
 * Format: NIP-Tahun-Urutan (cth: NIP-2026-001)
 */
function generateNIP($koneksi, $angkatan) {
    // Format baru: 2026001 (Tahun + 3 digit)
    $prefix = $angkatan; 
    
    // Cari NIP terakhir yang diawali dengan prefix tahun (cth: 2026)
    $q = mysqli_query($koneksi, "SELECT nip FROM dosen WHERE nip LIKE '$prefix%' ORDER BY nip DESC LIMIT 1");
    $last = mysqli_fetch_assoc($q);
    
    if ($last) {
        // Ambil 3 digit terakhir, tambah 1
        $last_no = (int)substr($last['nip'], -3);
        $new_no = str_pad($last_no + 1, 3, '0', STR_PAD_LEFT);
    } else {
        // Jika belum ada, mulai dari 001
        $new_no = '001';
    }
    
    return $prefix . $new_no; // Hasil: 2026001
}
/**
 * Mengirim notifikasi ke SEMUA Taruna di kelas tertentu
 */
function notifKeTarunaDiKelas($koneksi, $kelas_id, $judul, $pesan, $link = null) {
    $kelas_id = (int)$kelas_id;
    if ($kelas_id <= 0) return;

    $q_kelas = mysqli_query($koneksi, "SELECT mp.jurusan FROM kelas k JOIN mata_pelajaran mp ON mp.id = k.mapel_id WHERE k.id = $kelas_id");
    $kelas = mysqli_fetch_assoc($q_kelas);
    $jurusan_mapel = $kelas['jurusan'] ?? 'Semua';
    
    $filter = ($jurusan_mapel == 'Semua') ? "" : "AND t.jurusan = '" . mysqli_real_escape_string($koneksi, $jurusan_mapel) . "'";
    
    $q_taruna = mysqli_query($koneksi, 
        "SELECT u.id FROM users u 
         JOIN taruna t ON t.user_id = u.id 
         WHERE u.role = 'taruna' AND u.status = 'aktif' $filter");
         
    if ($q_taruna) {
        while($t = mysqli_fetch_assoc($q_taruna)) {
            kirimNotifikasi($koneksi, $t['id'], $judul, $pesan, $link);
        }
    }
}

/**
 * Mengirim notifikasi ke Dosen pengampu sebuah kelas
 */
function notifKeDosenKelas($koneksi, $kelas_id, $judul, $pesan, $link = null) {
    $kelas_id = (int)$kelas_id;
    if ($kelas_id <= 0) return;

    $q = mysqli_query($koneksi, "SELECT d.user_id FROM kelas k JOIN dosen d ON d.id = k.dosen_id WHERE k.id = $kelas_id");
    $dosen = mysqli_fetch_assoc($q);
    if ($dosen && !empty($dosen['user_id'])) {
        kirimNotifikasi($koneksi, $dosen['user_id'], $judul, $pesan, $link);
    }
}

/**
 * Mengirim notifikasi ke SEMUA Admin aktif
 */
function notifKeSemuaAdmin($koneksi, $judul, $pesan, $link = null) {
    $q = mysqli_query($koneksi, "SELECT id FROM users WHERE role = 'admin' AND status = 'aktif'");
    if ($q) {
        while ($admin = mysqli_fetch_assoc($q)) {
            kirimNotifikasi($koneksi, $admin['id'], $judul, $pesan, $link);
        }
    }
}

/**
 * Mengirim notifikasi ke satu Taruna spesifik berdasarkan ID Taruna (taruna.id)
 */
function notifKeTaruna($koneksi, $taruna_id, $judul, $pesan, $link = null) {
    $taruna_id = (int)$taruna_id;
    if ($taruna_id <= 0) return;

    $q = mysqli_query($koneksi, "SELECT user_id FROM taruna WHERE id = $taruna_id LIMIT 1");
    if ($row = mysqli_fetch_assoc($q)) {
        kirimNotifikasi($koneksi, $row['user_id'], $judul, $pesan, $link);
    }
}

/**
 * Mengirim notifikasi ke satu Dosen spesifik berdasarkan ID Dosen (dosen.id)
 */
function notifKeDosen($koneksi, $dosen_id, $judul, $pesan, $link = null) {
    $dosen_id = (int)$dosen_id;
    if ($dosen_id <= 0) return;

    $q = mysqli_query($koneksi, "SELECT user_id FROM dosen WHERE id = $dosen_id LIMIT 1");
    if ($row = mysqli_fetch_assoc($q)) {
        kirimNotifikasi($koneksi, $row['user_id'], $judul, $pesan, $link);
    }
}
?>
