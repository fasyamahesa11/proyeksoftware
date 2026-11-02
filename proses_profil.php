<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . baseUrl() . "/profile.php");
    exit;
}

$user_id     = $_SESSION['user_id'];
$role        = $_SESSION['role'];
$nama        = trim($_POST['nama_lengkap']);
$email       = trim($_POST['email']);
$no_telepon  = trim($_POST['no_telepon']);
$biodata     = trim($_POST['biodata']);
$pass_baru   = $_POST['password_baru'];
$pass_konfirm= $_POST['konfirmasi_password'];

// Ambil data user lama
$stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$foto_profil = $user['foto_profil']; // Default pakai foto lama

// 1. Proses Upload Foto (Jika ada)
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];
    
    if (in_array($ext, $allowed)) {
        $new_filename = uniqid('profil_') . '.' . $ext;
        $upload_dir = __DIR__ . '/uploads/profil/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $upload_dir . $new_filename)) {
            // Hapus foto lama jika ada
            if (!empty($user['foto_profil']) && file_exists($upload_dir . $user['foto_profil'])) {
                unlink($upload_dir . $user['foto_profil']);
            }
            $foto_profil = $new_filename;
        }
    } else {
        $_SESSION['error'] = "Format foto harus JPG atau PNG.";
        header("Location: " . baseUrl() . "/profile.php");
        exit;
    }
}

// 2. Cek Duplikat Email
$stmt = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) {
    $_SESSION['error'] = "Email sudah digunakan oleh akun lain.";
    header("Location: " . baseUrl() . "/profile.php");
    exit;
}

// 3. Proses Update Data
$sql_update = "UPDATE users SET nama_lengkap = ?, email = ?, no_telepon = ?, biodata = ?, foto_profil = ?";
$params = "sssss";
$bind_values = [$nama, $email, $no_telepon, $biodata, $foto_profil];

// Jika user mengisi password baru
if (!empty($pass_baru)) {
    if ($pass_baru !== $pass_konfirm) {
        $_SESSION['error'] = "Password baru dan konfirmasi tidak cocok.";
        header("Location: " . baseUrl() . "/profile.php");
        exit;
    }
    if (strlen($pass_baru) < 6) {
        $_SESSION['error'] = "Password minimal 6 karakter.";
        header("Location: " . baseUrl() . "/profile.php");
        exit;
    }
    $hash = password_hash($pass_baru, PASSWORD_DEFAULT);
    $sql_update .= ", password = ?";
    $params .= "s";
    $bind_values[] = $hash;
}

$sql_update .= " WHERE id = ?";
$params .= "i";
$bind_values[] = $user_id;

$stmt = mysqli_prepare($koneksi, $sql_update);
mysqli_stmt_bind_param($stmt, $params, ...$bind_values);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['success'] = "Profil berhasil diperbarui!";
    
    // Update nama di session agar navbar langsung berubah tanpa login ulang
    $_SESSION['nama_lengkap'] = $nama;
} else {
    $_SESSION['error'] = "Gagal memperbarui profil.";
}

header("Location: " . baseUrl() . "/profile.php");
exit;
?>