<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helpers/mailer.php'; // Wajib dipanggil untuk kirim email

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/register.php");
    exit;
}

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$angkatan     = trim($_POST['angkatan'] ?? '');
$jurusan      = trim($_POST['jurusan'] ?? '');
$username     = trim($_POST['username'] ?? '');
$email        = trim($_POST['email'] ?? '');
$password     = $_POST['password'] ?? '';
$password2    = $_POST['password2'] ?? '';

$_SESSION['old'] = compact('nama_lengkap','angkatan','jurusan','username','email');

// Validasi Dasar
if (in_array('', [$nama_lengkap,$angkatan,$jurusan,$username,$email,$password,$password2], true)) {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Format email tidak valid.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}
if ($password !== $password2) {
    $_SESSION['error'] = "Password dan konfirmasi tidak cocok.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}

// Cek Duplikat
$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $username, $email);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    $_SESSION['error'] = "Username atau email sudah terdaftar.";
    header("Location: " . baseUrl() . "/register.php"); exit;
}
mysqli_stmt_close($stmt);

// GENERATE NPM OTOMATIS
$npm = generateNPM($koneksi, $angkatan, $jurusan);
$hashed = password_hash($password, PASSWORD_DEFAULT);

mysqli_begin_transaction($koneksi);
try {
    // 1. Insert ke users
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO users (nama_lengkap, username, email, password, role, no_induk, status)
         VALUES (?, ?, ?, ?, 'taruna', ?, 'pending')"
    );
    mysqli_stmt_bind_param($stmt, "sssss", $nama_lengkap, $username, $email, $hashed, $npm);
    mysqli_stmt_execute($stmt);
    $user_id = mysqli_insert_id($koneksi);

    // 2. Insert ke taruna
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO taruna (user_id, nit, angkatan, jurusan) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "isss", $user_id, $npm, $angkatan, $jurusan);
    mysqli_stmt_execute($stmt);

    mysqli_commit($koneksi);

    // ==========================================
    // 3. KIRIM EMAIL KE USER
    // ==========================================
    $subject = "Pendaftaran Berhasil - NPM Anda: " . $npm;
    $body = "
        <h2>Selamat Datang di Mulia Angkasa Akademi!</h2>
        <p>Halo <strong>" . htmlspecialchars($nama_lengkap) . "</strong>,</p>
        <p>Terima kasih telah mendaftar. Akun Anda berhasil dibuat dengan detail berikut:</p>
        <ul>
            <li><strong>Username:</strong> " . htmlspecialchars($username) . "</li>
            <li><strong>NPM:</strong> " . htmlspecialchars($npm) . "</li>
            <li><strong>Jurusan:</strong> " . htmlspecialchars($jurusan) . "</li>
        </ul>
        <p><strong>Penting:</strong> Akun Anda saat ini berstatus <em>Pending</em>. Silakan tunggu persetujuan dari Admin sebelum Anda dapat login.</p>
        <br>
        <p>Salam,<br>Tim IT Mulia Angkasa Akademi</p>
    ";
    
    // Kirim email (meskipun gagal, user tetap terdaftar)
    @kirimEmail($email, $subject, $body);
    
    // ==========================================
    // KIRIM NOTIFIKASI KE SEMUA ADMIN
    // ==========================================
    $q_admin = mysqli_query($koneksi, "SELECT id FROM users WHERE role = 'admin'");
    while ($admin = mysqli_fetch_assoc($q_admin)) {
        $judul_notif = "Pendaftar Baru: " . $nama_lengkap;
        $pesan_notif = "Taruna baru mendaftar dengan NPM " . $npm . ". Menunggu persetujuan Anda.";
        $link_notif  = "/admin/users/index.php"; // Diarahkan ke Manajemen User
        kirimNotifikasi($koneksi, $admin['id'], $judul_notif, $pesan_notif, $link_notif);
    }

    unset($_SESSION['old']);
    $_SESSION['success'] = "Registrasi berhasil! NPM Anda: <b>$npm</b> telah dikirim ke email <b>$email</b>. Akun sedang menunggu persetujuan Admin.";
    header("Location: " . baseUrl() . "/login.php");
    exit;
    // Notifikasi ke Admin
    $q_admin = mysqli_query($koneksi, "SELECT id FROM users WHERE role = 'admin'");
    while ($admin = mysqli_fetch_assoc($q_admin)) {
        kirimNotifikasi($koneksi, $admin['id'], "Pendaftar Baru", "Taruna $nama_lengkap (NPM $npm) mendaftar.", "/admin/users/index.php");
    }

} catch (Exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Registrasi gagal: " . $e->getMessage();
    header("Location: " . baseUrl() . "/register.php");
    exit;
}
?>