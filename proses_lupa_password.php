<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helpers/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

$identity = trim($_POST['identity'] ?? '');
$npm      = trim($_POST['npm'] ?? '');

if ($identity === '' || $npm === '') {
    $_SESSION['error'] = "Semua field wajib diisi.";
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

// Cari user berdasarkan username/email DAN NPM
$stmt = mysqli_prepare($koneksi,  
    "SELECT u.id, u.nama_lengkap, u.email, u.status
     FROM users u  
     JOIN taruna t ON t.user_id = u.id
     WHERE (u.username = ? OR u.email = ?)
       AND t.nit = ?
       AND u.role = 'taruna'
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "sss", $identity, $identity, $npm);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    $_SESSION['error'] = "Data tidak ditemukan atau tidak cocok. Periksa kembali Username/Email dan NPM Anda.";
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

if ($user['status'] !== 'aktif') {
    $_SESSION['error'] = "Akun Anda belum aktif. Hubungi Admin.";
    header("Location: " . baseUrl() . "/lupa_password.php");
    exit;
}

// Generate token
$token     = bin2hex(random_bytes(32));
$expires   = date('Y-m-d H:i:s', strtotime('+30 minutes'));
$user_id   = (int)$user['id'];

// Hapus token lama
$stmt = mysqli_prepare($koneksi, "DELETE FROM password_resets WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Simpan token baru
$stmt = mysqli_prepare($koneksi,
    "INSERT INTO password_resets (user_id, token, expires_at, used) VALUES (?, ?, ?, 0)"
);
mysqli_stmt_bind_param($stmt, "iss", $user_id, $token, $expires);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ==============================================================
// PERBAIKAN: Deteksi URL secara dinamis (localhost / hosting)
// ==============================================================
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host     = $_SERVER['HTTP_HOST'];
$link     = $protocol . "://" . $host . baseUrl() . "/reset_password.php?token=" . $token;

// Kirim Email Asli
$subject = "Reset Password Akun Mulia Angkasa Akademi";
$body    = templateEmailReset($user['nama_lengkap'], $link);
$terkirim = kirimEmail($user['email'], $subject, $body);

if ($terkirim) {
    $_SESSION['info'] = "Link reset password telah dikirim ke email <b>" . e($user['email']) . "</b>. Cek inbox/spam Anda. Link berlaku 30 menit.";
} else {
    $_SESSION['info'] = "Link reset password berhasil dibuat, namun gagal dikirim ke email. Hubungi Admin.";
}

// Fallback untuk mode dev (tetap tampilkan link jika SMTP false)
if (!defined('USE_SMTP') || USE_SMTP === false) {
    $_SESSION['link_preview'] = $link;
}

header("Location: " . baseUrl() . "/lupa_password.php");
exit;
?>