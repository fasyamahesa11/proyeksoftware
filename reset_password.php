<?php
require_once __DIR__ . '/koneksi.php';

$token = trim($_GET['token'] ?? '');
$error = $_SESSION['error'] ?? ''; unset($_SESSION['error']);

// Validasi token
$valid_token = false;
$user_id     = null;

if ($token !== '') {
    $stmt = mysqli_prepare($koneksi,
        "SELECT pr.user_id, u.nama_lengkap
         FROM password_resets pr
         JOIN users u ON u.id = pr.user_id
         WHERE pr.token = ?
           AND pr.used = 0
           AND pr.expires_at > NOW()
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($row) {
        $valid_token = true;
        $user_id     = $row['user_id'];
        $nama_user   = $row['nama_lengkap'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Mulia Angkasa Akademi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg,#0d47a1,#1976d2); min-height:100vh; display:flex; align-items:center; padding:20px 0; }
        .card-custom { max-width: 480px; width: 100%; margin:auto; border-radius: 16px; }
    </style>
</head>
<body>
<div class="card card-custom border-0 shadow-lg">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <i class="bi bi-shield-lock-fill" style="font-size:2.5rem;color:#0d47a1;"></i>
            <h4 class="fw-bold mt-2 mb-0">Buat Password Baru</h4>
            <small class="text-muted">Mulia Angkasa Akademi</small>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (!$valid_token): ?>
            <div class="alert alert-danger small">
                <strong>Link tidak valid / sudah kadaluarsa.</strong><br>
                Silakan minta link reset baru.
            </div>
            <a href="lupa_password.php" class="btn btn-primary w-100">Minta Link Baru</a>

        <?php else: ?>
            <p class="small text-muted">Halo <strong><?= e($nama_user) ?></strong>, masukkan password baru Anda.</p>
            <form action="proses_reset_password.php" method="POST">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password Baru</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Konfirmasi Password</label>
                    <input type="password" name="password2" class="form-control" minlength="6" required>
                </div>
                <button class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="bi bi-check2-circle"></i> Simpan Password Baru
                </button>
            </form>
        <?php endif; ?>

        <hr class="my-4">
        <p class="text-center small mb-0">
            <a href="login.php" class="fw-semibold text-decoration-none">← Kembali ke Login</a>
        </p>
    </div>
</div>
</body>
</html>