<?php
require_once __DIR__ . '/koneksi.php';
if (isset($_SESSION['user_id'])) redirectByRole($_SESSION['role']);

$error = $_SESSION['error'] ?? ''; unset($_SESSION['error']);
$old   = $_SESSION['old'] ?? [];   unset($_SESSION['old']);

$branding = require __DIR__ . '/config/branding.php';
$base_url = baseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Taruna - <?= e($branding['nama_sekolah']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #1e40af;
            --brand-accent: #3b82f6;
            --ink-900: #0f172a;
            --ink-700: #334155;
            --ink-500: #64748b;
            --line: #e2e8f0;
            --ease: cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; }

        body {
            /* Background gradien biru dengan pendaran cahaya */
            background-color: #0f172a;
            background-image:
                radial-gradient(at 0% 0%, rgba(59,130,246,.4) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(99,102,241,.4) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(14,165,233,.3) 0px, transparent 50%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
            color: var(--ink-900);
            -webkit-font-smoothing: antialiased;
        }

        /* Efek Kaca (Glassmorphism) pada Kartu */
        .reg-card {
            max-width: 520px;
            width: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 28px;
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.4);
            padding: 40px;
            animation: floatUp 0.6s var(--ease) both;
        }

        @keyframes floatUp {
            from { opacity: 0; transform: translateY(20px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ==== HEADER (SIMPEL & BERSIH) ==== */
        .reg-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .reg-header img {
            width: 110px;  /* Logo dibesarkan */
            height: 110px;
            object-fit: contain;
            margin-bottom: 16px;
            filter: drop-shadow(0 8px 16px rgba(0,0,0,0.1)); /* Bayangan halus pada logo */
        }

        .reg-header h2 {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: var(--ink-900);
            margin-bottom: 6px;
        }

        .reg-header p {
            font-size: 0.9rem;
            color: var(--ink-500);
            margin: 0;
        }

        /* ==== FORM ELEMENTS ==== */
        .form-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--ink-700);
            margin-bottom: 6px;
            margin-left: 4px;
        }

        .input-wrapper { position: relative; }

        .input-wrapper .icon-left {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1.05rem;
            pointer-events: none;
            transition: color 0.2s;
            z-index: 2;
        }

        /* Input dibikin lebih membulat (pill-like) */
        .form-control, .form-select {
            height: 48px;
            border: 1.5px solid var(--line);
            border-radius: 14px;
            padding: 10px 14px;
            font-size: 0.9rem;
            font-weight: 500;
            background: #f8fafc;
            transition: all 0.2s var(--ease);
        }

        .input-wrapper .form-control { padding-left: 44px; }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--brand-accent);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(59,130,246,.12);
            outline: none;
        }
        
        .input-wrapper:focus-within .icon-left { color: var(--brand-accent); }

        /* Toggle Password */
        .toggle-pwd {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 8px;
            border-radius: 8px;
            transition: all 0.2s;
            line-height: 1;
            z-index: 2;
        }
        .toggle-pwd:hover { color: var(--brand-accent); }

        /* ==== TOMBOL SUBMIT ==== */
        .btn-submit {
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-accent));
            border: none;
            border-radius: 14px;
            height: 50px;
            font-weight: 700;
            font-size: 0.95rem;
            color: #fff;
            transition: all 0.25s var(--ease);
            box-shadow: 0 8px 20px -6px rgba(59,130,246,.6);
            width: 100%;
            margin-top: 10px;
        }
        .btn-submit:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px -6px rgba(59,130,246,.7);
            filter: brightness(1.05);
        }
        .btn-submit:disabled { cursor: not-allowed; opacity: .85; }
        
        .btn-submit .btn-label { display: inline-flex; align-items: center; justify-content: center; gap: 8px; }
        .btn-submit .btn-loading { display: none; align-items: center; justify-content: center; gap: 8px; }
        .btn-submit.loading .btn-label { display: none; }
        .btn-submit.loading .btn-loading { display: inline-flex; }

        /* ==== ALERT ERROR ==== */
        .alert-modern {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
            animation: shake 0.4s var(--ease);
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            75% { transform: translateX(4px); }
        }

        /* ==== FOOTER LINK ==== */
        .footer-link {
            text-align: center;
            margin-top: 28px;
            font-size: 0.88rem;
            color: var(--ink-500);
        }
        .footer-link a {
            color: var(--brand-primary);
            font-weight: 700;
            text-decoration: none;
            transition: color 0.2s;
        }
        .footer-link a:hover { color: var(--brand-accent); }

        @media (max-width: 576px) {
            .reg-card { padding: 30px 20px; border-radius: 20px; }
            .reg-header img { width: 90px; height: 90px; }
            .reg-header h2 { font-size: 1.4rem; }
        }
    </style>
</head>
<body>

<div class="reg-card">
    
    <!-- Header -->
    <div class="reg-header">
        <!-- Logo langsung nongol tanpa background -->
        <img src="<?= $base_url ?>/assets/img/<?= e($branding['logo']) ?>" 
             alt="Logo <?= e($branding['nama_sekolah']) ?>"
             onerror="this.onerror=null; this.src='<?= $base_url ?>/assets/img/logo-default.png';">
             
        <h2>Registrasi Taruna/i Baru</h2>
        <p>Lengkapi data diri Anda untuk bergabung di <br><strong><?= e($branding['nama_sekolah']) ?></strong></p>
    </div>

    <!-- Body -->
    <div class="reg-body">
        <?php if ($error): ?>
            <div class="alert-modern" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="proses_register.php" method="POST" id="registerForm">
            
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <div class="input-wrapper">
                    <i class="bi bi-person icon-left"></i>
                    <input type="text" name="nama_lengkap" class="form-control"
                           placeholder="Sesuai ijazah"
                           value="<?= e($old['nama_lengkap'] ?? '') ?>" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Angkatan</label>
                    <div class="input-wrapper">
                        <i class="bi bi-calendar3 icon-left"></i>
                        <input type="text" name="angkatan" class="form-control"
                               placeholder="cth: 2026"
                               value="<?= e($old['angkatan'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jurusan</label>
                    <select name="jurusan" class="form-select" required>
                        <option value="" disabled <?= empty($old['jurusan']) ? 'selected' : '' ?>>Pilih Jurusan</option>
                        <option value="AVSEC" <?= (($old['jurusan'] ?? '')=='AVSEC'?'selected':'') ?>>AVSEC</option>
                        <option value="Airlines Crew" <?= (($old['jurusan'] ?? '')=='Airlines Crew'?'selected':'') ?>>Airlines Crew</option>
                    </select>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Username</label>
                    <div class="input-wrapper">
                        <i class="bi bi-at icon-left"></i>
                        <input type="text" name="username" class="form-control"
                               placeholder="Username unik"
                               value="<?= e($old['username'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <div class="input-wrapper">
                        <i class="bi bi-envelope icon-left"></i>
                        <input type="email" name="email" class="form-control"
                               placeholder="nama@email.com"
                               value="<?= e($old['email'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Password</label>
                    <div class="input-wrapper">
                        <i class="bi bi-lock icon-left"></i>
                        <input type="password" name="password" id="password" class="form-control"
                               placeholder="Min. 6 karakter" minlength="6" required>
                        <button type="button" class="toggle-pwd" onclick="togglePwd('password', 'eye1')">
                            <i class="bi bi-eye" id="eye1"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Konfirmasi</label>
                    <div class="input-wrapper">
                        <i class="bi bi-shield-lock icon-left"></i>
                        <input type="password" name="password2" id="password2" class="form-control"
                               placeholder="Ulangi password" minlength="6" required>
                        <button type="button" class="toggle-pwd" onclick="togglePwd('password2', 'eye2')">
                            <i class="bi bi-eye" id="eye2"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-submit" id="submitBtn">
                <span class="btn-label">Daftar Sekarang <i class="bi bi-arrow-right"></i></span>
                <span class="btn-loading">
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    Memproses...
                </span>
            </button>
        </form>

        <div class="footer-link">
            Sudah punya akun? <a href="login.php">Masuk di sini</a>
        </div>
    </div>
</div>

<script>
    function togglePwd(inputId, iconId) {
        const p = document.getElementById(inputId);
        const i = document.getElementById(iconId);
        if (p.type === 'password') {
            p.type = 'text';
            i.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            p.type = 'password';
            i.classList.replace('bi-eye-slash', 'bi-eye');
        }
    }

    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('submitBtn');
    form.addEventListener('submit', function() {
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
    });
</script>
</body>
</html>