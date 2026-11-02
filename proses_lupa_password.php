<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helpers/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

$identity = trim($_POST['identity'] ?? '');
$nit      = trim($_POST['nit'] ?? '');

if ($identity === '' || $nit === '') {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

// Cari user dengan role taruna, cocokkan username/email + NIT
$stmt = mysqli_prepare($koneksi,
    "SELECT u.id, u.nama_lengkap, u.email, u.status
     FROM users u
     JOIN taruna t ON t.user_id = u.id
     WHERE (u.username = ? OR u.email = ?)
       AND t.nit = ?
       AND u.role = 'taruna'
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "sss", $identity, $identity, $nit);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Demi keamanan: pesan error generik (jangan bocorkan mana yang salah)
if (!$user) {
    $_SESSION['error'] = "Data tidak ditemukan atau tidak cocok. Periksa kembali Username/Email dan NIT Anda.";
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

if ($user['status'] !== 'aktif') {
    $_SESSION['error'] = "Akun Anda belum aktif. Hubungi Admin.";
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

// Generate token
$token     = bin2hex(random_bytes(32)); // 64 karakter
$expires   = date('Y-m-d H:i:s', strtotime('+30 minutes'));
$user_id   = (int)$user['id'];

// Hapus token lama milik user ini (biar tidak numpuk)
$stmt = mysqli_prepare($koneksi, "DELETE FROM password_resets WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Simpan token baru
$stmt = mysqli_prepare($koneksi,
    "INSERT INTO password_resets (user_id, token, expires_at, used)
     VALUES (?, ?, ?, 0)"
);
mysqli_stmt_bind_param($stmt, "iss", $user_id, $token, $expires);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Buat link reset
$link = "http://localhost" . baseUrl() . "/reset_password.php?token=" . $token;

// Kirim "email"
$subject = "Reset Password Akun Mulia Angkasa Akademi";
$body    = templateEmailReset($user['nama_lengkap'], $link);
kirimEmail($user['email'], $subject, $body);

// Info ke user
$_SESSION['info'] = "Link reset password telah dikirim ke email Anda. Cek inbox/spam. Link berlaku 30 menit.";

// Khusus MODE DEV (USE_SMTP = false), tampilkan link agar bisa diuji
if (!USE_SMTP) {
    $_SESSION['link_preview'] = $link;
}

header("Location: " . baseUrl() . "/lupa_password.php");
exit;
?>