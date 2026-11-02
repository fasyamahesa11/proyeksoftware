<?php
require_once __DIR__ . '/koneksi.php';
if (isset($_SESSION['user_id'])) redirectByRole($_SESSION['role']);

$error = $_SESSION['error'] ?? ''; unset($_SESSION['error']);
$info  = $_SESSION['info']  ?? ''; unset($_SESSION['info']);
$link_preview = $_SESSION['link_preview'] ?? ''; unset($_SESSION['link_preview']);

// Load branding di dalam tag PHP
$branding = require __DIR__ . '/config/branding.php';
$base_url = baseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - <?= e($branding['nama_sekolah']) ?></title>
    
    <link rel="icon" type="image/x-icon" href="<?= $base_url ?>/assets/img/<?= e($branding['favicon']) ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, <?= e($branding['warna']['primary_dark']) ?> 0%, <?= e($branding['warna']['primary_light']) ?> 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: <?= $branding['font']['utama'] ?>;
            padding: 20px 0;
        }
        .card-custom {
            max-width: 460px;
            width: 100%;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: none;
            overflow: hidden;
        }
        .brand-logo {
            width: 80px;
            height: 80px;
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }
        .form-control {
            padding: 11px 14px;
            border-radius: 10px;
            border: 1.5px solid <?= e($branding['warna']['border']) ?>;
            font-size: 0.925rem;
        }
        .form-control:focus {
            border-color: <?= e($branding['warna']['primary']) ?>;
            box-shadow: 0 0 0 3px <?= e($branding['warna']['primary']) ?>1a;
        }
        .input-group-text {
            background: <?= e($branding['warna']['bg_body']) ?>;
            border: 1.5px solid <?= e($branding['warna']['border']) ?>;
            border-right: none;
            border-radius: 10px 0 0 10px;
            color: <?= e($branding['warna']['text_muted']) ?>;
        }
        .input-group .form-control {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }
        .btn-custom {
            background: linear-gradient(135deg, <?= e($branding['warna']['primary']) ?>, <?= e($branding['warna']['primary_light']) ?>);
            border: none;
            color: #fff;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            font-family: <?= $branding['font']['heading'] ?>;
            transition: all 0.25s;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px <?= e($branding['warna']['primary']) ?>66;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="card card-custom">
    <div class="card-body p-4 p-md-5">
        
        <!-- Header & Logo -->
        <div class="text-center mb-4">
            <img src="<?= $base_url ?>/assets/img/<?= e($branding['logo']) ?>" 
                 alt="Logo <?= e($branding['nama_sekolah']) ?>" 
                 class="brand-logo mb-3">
            <h4 class="fw-bold mt-2 mb-1">Lupa Password?</h4>
            <small class="text-muted">Masukkan data Anda untuk verifikasi</small>
        </div>

        <!-- Alert Error -->
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small border-0" style="border-radius:10px;">
                <i class="bi bi-exclamation-circle"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- Alert Info Sukses -->
        <?php if ($info): ?>
            <div class="alert alert-success py-2 small border-0" style="border-radius:10px;">
                <i class="bi bi-check-circle"></i> <?= e($info) ?>
            </div>
        <?php endif; ?>

        <!-- Alert Mode DEV (Link) -->
        <?php if ($link_preview): ?>
            <div class="alert alert-warning small border-0" style="border-radius:10px;">
                <strong><i class="bi bi-envelope-paper"></i> Mode Development:</strong><br>
                Link reset Anda:<br>
                <a href="<?= e($link_preview) ?>" class="text-break fw-bold"><?= e($link_preview) ?></a>
                <hr class="my-2">
                <small>Link juga tersimpan di <code>logs/email_log.txt</code></small>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form action="proses_lupa_password.php" method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold small">Username atau Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="identity" class="form-control" placeholder="Nama pengguna atau Email" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small">NPM (Nomor Pokok Mahasiswa)</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                    <input type="text" name="npm" class="form-control" placeholder="cth: NPM-2024-001" required>
                </div>
                <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">
                    <i class="bi bi-info-circle"></i> Hanya untuk Taruna. Dosen hubungi Admin.
                </small>
            </div>
            
            <button type="submit" class="btn btn-custom w-100 mt-2">
                <i class="bi bi-envelope-paper"></i> Kirim Link Reset
            </button>
        </form>

        <hr class="my-4" style="opacity: 0.1;">
        
        <p class="text-center small mb-0">
            Ingat password Anda? 
            <a href="login.php" class="fw-semibold text-decoration-none" style="color: <?= e($branding['warna']['primary']) ?>;">
                Login di sini
            </a>
        </p>
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>