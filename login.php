<?php
require_once __DIR__ . '/koneksi.php';

// Jika sudah login, langsung lempar ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    redirectByRole($_SESSION['role']);
}

$error   = $_SESSION['error']   ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// Load branding
$branding = require __DIR__ . '/config/branding.php';
$base_url = baseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Masuk ke Learning Management System <?= e($branding['nama_sekolah']) ?>">
    <title>Masuk &mdash; <?= e($branding['nama_sekolah']) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-primary: #1e40af;
            --brand-accent : #3b82f6;
            --brand-sky    : #0ea5e9;
            --ink-900      : #0f172a;
            --ink-700      : #334155;
            --ink-500      : #64748b;
            --line         : #e2e8f0;
            --surface      : #f8fafc;
            --radius-card  : 20px;
            --radius-field : 12px;
            --shadow-soft  : 0 10px 30px -12px rgba(15, 23, 42, .15);
            --shadow-deep  : 0 30px 70px -20px rgba(15, 23, 42, .45);
            --ease         : cubic-bezier(.22, .61, .36, 1);
        }

        * { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }

        html, body { height: 100%; }
        body {
            margin: 0;
            background: var(--ink-900);
            color: var(--ink-900);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* ==== LAYOUT ==== */
        .auth-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
        }

        /* ==== PANEL KIRI — BRANDING ==== */
        .brand-panel {
            position: relative;
            overflow: hidden;
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: #fff;
            background:
                radial-gradient(at 15% 10%, rgba(59,130,246,.55) 0px, transparent 55%),
                radial-gradient(at 90% 90%, rgba(14,165,233,.45) 0px, transparent 55%),
                radial-gradient(at 85% 15%, rgba(99,102,241,.45) 0px, transparent 55%),
                linear-gradient(135deg, #0b1229 0%, #101a3a 100%);
            animation: panelIn .8s var(--ease) both;
        }

        .brand-panel::before,
        .brand-panel::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            filter: blur(2px);
            pointer-events: none;
        }
        .brand-panel::before {
            width: 340px; height: 340px;
            top: -140px; right: -100px;
            background: rgba(255,255,255,.06);
        }
        .brand-panel::after {
            width: 260px; height: 260px;
            bottom: -110px; left: -80px;
            background: rgba(255,255,255,.05);
        }

        @keyframes panelIn {
            from { opacity: 0; transform: translateX(-24px); }
            to   { opacity: 1; transform: translateX(0); }
        }

                .brand-top {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 20px; /* Jarak antara logo dan teks dilebarkan */
        }

        /* Logo dibesarkan */
        .brand-top img {
            width: 150px; /* Dari 52px menjadi 150px */
            height: 150px; 
            object-fit: contain;
            border-radius: 18px; /* Sudut logo dibuat lebih membulat */
        }

        /* Teks Nama Sekolah dibesarkan */
        .brand-top .brand-name {
            font-weight: 800;
            font-size: 1.6rem; /* Dari 1.15rem menjadi 1.6rem */
            letter-spacing: -.6px;
            line-height: 1.1;
            display: flex;
            align-items: center;
            gap: 8px; /* Jarak antara teks dan ikon badge */
        }

        .brand-top .brand-tag {
            font-size: 0.9rem; /* Dari 0.78rem menjadi 0.9rem */
            opacity: .8;
            font-weight: 500;
            letter-spacing: 0.5px;
            margin-top: 4px;
        }
        .brand-top .brand-name {
            font-weight: 800;
            font-size: 1.6rem; /* Dari 1.15rem menjadi 1.6rem */
            letter-spacing: -.4px;
            line-height: 1.1;
        }
        .brand-top .brand-tag {
            font-size: .78rem;
            opacity: .75;
            font-weight: 500;
        }

        .brand-hero {
            position: relative;
            z-index: 2;
            max-width: 520px;
        }
        .brand-hero h1 {
            font-size: clamp(1.8rem, 3vw, 2.4rem);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -.8px;
            margin-bottom: 16px;
        }
        .brand-hero h1 span {
            background: linear-gradient(135deg, #7dd3fc, #93c5fd);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .brand-hero p {
            font-size: .95rem;
            line-height: 1.65;
            opacity: .85;
            margin-bottom: 28px;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 14px;
        }
        .feature-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: .9rem;
            opacity: .9;
        }
        .feature-list li .fi {
            width: 32px; height: 32px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.15);
            color: #93c5fd;
            font-size: .95rem;
            flex-shrink: 0;
        }

        .brand-footer {
            position: relative;
            z-index: 2;
            font-size: .78rem;
            opacity: .55;
            letter-spacing: .3px;
        }

        /* ==== PANEL KANAN — FORM ==== */
        .form-panel {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
            animation: panelIn .8s var(--ease) .1s both;
        }

        .auth-card {
            width: 100%;
            max-width: 420px;
        }

        .auth-card .eyebrow {
            display: inline-block;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
            color: var(--brand-primary);
            margin-bottom: 10px;
        }
        .auth-card h2 {
            font-size: 1.65rem;
            font-weight: 800;
            letter-spacing: -.6px;
            color: #1e40af;
            margin-bottom: 6px;
        }
        .auth-card .subtitle {
            font-size: .9rem;
            color: var(--ink-500);
            margin-bottom: 28px;
        }

        /* Mobile logo (muncul hanya di layar kecil) */
        .mobile-brand { display: none; }

        /* ==== ALERT ==== */
        .alert-modern {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: var(--radius-field);
            font-size: .85rem;
            font-weight: 500;
            border: 1px solid transparent;
            margin-bottom: 20px;
            animation: alertIn .35s var(--ease) both;
        }
        @keyframes alertIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .alert-modern.danger {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
            animation: shake .45s var(--ease);
        }
        .alert-modern.success {
            background: #f0fdf4;
            border-color: #bbf7d0;
            color: #15803d;
        }
        .alert-modern i { font-size: 1rem; margin-top: 1px; }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%      { transform: translateX(-5px); }
            40%      { transform: translateX(5px); }
            60%      { transform: translateX(-3px); }
            80%      { transform: translateX(3px); }
        }

        /* ==== FIELD ==== */
        .form-label {
            font-size: .82rem;
            font-weight: 700;
            color: var(--ink-700);
            margin-bottom: 7px;
            letter-spacing: .1px;
        }

        .input-icon-wrap { position: relative; }

        .input-icon-wrap .icon-left {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: .95rem;
            pointer-events: none;
            transition: color .2s;
        }

        .form-control {
            border: 1.5px solid var(--line);
            border-radius: var(--radius-field);
            padding: 12px 14px;
            font-size: .92rem;
            background: #fff;
            color: var(--ink-900);
            transition: border-color .2s, box-shadow .2s, background .2s;
        }
        .form-control::placeholder { color: #94a3b8; }
        .form-control:hover { border-color: #cbd5e1; }
        .form-control:focus {
            border-color: var(--brand-accent);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(59,130,246,.12);
            outline: none;
        }
        .input-icon-wrap:focus-within .icon-left { color: var(--brand-accent); }

        .input-icon-wrap .form-control { padding-left: 42px; }
        .input-icon-wrap.pwd .form-control { padding-right: 46px; }

        .icon-right-btn {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 8px 10px;
            border-radius: 9px;
            transition: color .2s, background .2s;
            line-height: 1;
        }
        .icon-right-btn:hover {
            color: var(--brand-accent);
            background: #eff6ff;
        }
        .icon-right-btn:focus-visible {
            outline: 2px solid var(--brand-accent);
            outline-offset: 2px;
        }

        .forgot-link {
            font-size: .82rem;
            color: var(--ink-500);
            font-weight: 600;
            text-decoration: none;
            transition: color .2s;
        }
        .forgot-link:hover { color: var(--brand-primary); }

        /* ==== BUTTON ==== */
        .btn-login {
            position: relative;
            width: 100%;
            padding: 13px 16px;
            border: none;
            border-radius: var(--radius-field);
            font-weight: 700;
            font-size: .95rem;
            letter-spacing: .2px;
            color: #fff;
            background: linear-gradient(135deg, var(--brand-primary), var(--brand-accent));
            box-shadow: 0 10px 24px -8px rgba(59,130,246,.55);
            transition: transform .2s var(--ease), box-shadow .2s var(--ease), filter .2s;
            overflow: hidden;
        }
        .btn-login:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px -8px rgba(59,130,246,.65);
            filter: brightness(1.05);
        }
        .btn-login:active:not(:disabled) {
            transform: translateY(0);
            box-shadow: 0 6px 16px -6px rgba(59,130,246,.5);
        }
        .btn-login:disabled {
            cursor: not-allowed;
            opacity: .85;
        }
        .btn-login .btn-label,
        .btn-login .btn-loading {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-login .btn-loading { display: none; }
        .btn-login.loading .btn-label { display: none; }
        .btn-login.loading .btn-loading { display: inline-flex; }

        /* ==== DIVIDER & REGISTER ==== */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #94a3b8;
            font-size: .78rem;
            font-weight: 600;
            letter-spacing: .3px;
            margin: 26px 0 18px;
            text-transform: uppercase;
        }
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        .register-link {
            display: block;
            text-align: center;
            font-size: .88rem;
            color: var(--ink-500);
        }
        .register-link a {
            color: var(--brand-primary);
            font-weight: 700;
            text-decoration: none;
            transition: color .2s;
        }
        .register-link a:hover { color: var(--brand-accent); }

        /* ==== RESPONSIVE ==== */
        @media (max-width: 991.98px) {
            .auth-shell { grid-template-columns: 1fr; }
            .brand-panel { display: none; }
            .form-panel { padding: 32px 20px; align-items: flex-start; padding-top: 48px; }
            .mobile-brand {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 28px;
            }
            .mobile-brand img {
                width: 44px; height: 44px;
                object-fit: contain;
                border-radius: 12px;
                background: #fff;
                border: 1px solid var(--line);
                padding: 4px;
            }
            .mobile-brand .mb-name {
                font-weight: 800;
                font-size: .98rem;
                letter-spacing: -.3px;
                line-height: 1.1;
                color: var(--ink-900);
            }
            .mobile-brand .mb-tag {
                font-size: .74rem;
                color: var(--ink-500);
            }
        }

        @media (max-width: 400px) {
            .auth-card h2 { font-size: 1.45rem; }
        }

        /* Reduced motion */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body>

<div class="auth-shell">

    <!-- ============ PANEL KIRI: BRANDING ============ -->
    <aside class="brand-panel" aria-hidden="true">
        <div class="brand-top">
            <img src="<?= $base_url ?>/assets/img/<?= e($branding['logo']) ?>"
                 alt=""
                 onerror="this.onerror=null; this.src='<?= $base_url ?>/assets/img/logo-default.png';">
            <div>
                <div class="brand-name">
                    <?= e($branding['nama_sekolah']) ?>
                </div>
                <div class="brand-tag"><?= e($branding['tagline']) ?></div>
            </div>
        </div>

        <div class="brand-hero">
            <h1>Belajar lebih <span>terarah</span>,<br>capai lebih banyak.</h1>
            <p>
                Platform pembelajaran terpadu untuk siswa, guru, dan admin —
                kelola materi, tugas, dan progres belajar dalam satu tempat.
            </p>

            <ul class="feature-list">
                <li>
                    <span class="fi"><i class="bi bi-journal-bookmark-fill"></i></span>
                    Materi & modul pembelajaran terstruktur
                </li>
                <li>
                    <span class="fi"><i class="bi bi-graph-up-arrow"></i></span>
                    Pantau progres & hasil belajar real-time
                </li>
                <li>
                    <span class="fi"><i class="bi bi-shield-lock-fill"></i></span>
                    Akses aman sesuai peran pengguna
                </li>
            </ul>
        </div>

        <div class="brand-footer">
            &copy; <?= date('Y') ?> <?= e($branding['nama_sekolah']) ?>. All rights reserved.
        </div>
    </aside>

    <!-- ============ PANEL KANAN: FORM LOGIN ============ -->
    <main class="form-panel">
        <div class="auth-card">

            <!-- Mobile brand -->
            <div class="mobile-brand">
                <img src="<?= $base_url ?>/assets/img/<?= e($branding['logo']) ?>"
                     alt="Logo <?= e($branding['nama_sekolah']) ?>"
                     onerror="this.onerror=null; this.src='<?= $base_url ?>/assets/img/logo-default.png';">
                <div>
                    <div class="mb-name"><?= e($branding['nama_sekolah']) ?></div>
                    <div class="mb-tag"><?= e($branding['tagline']) ?></div>
                </div>
            </div>

            <h2>SELAMAT DATANG</h2>
            <p class="subtitle">Gunakan username atau email yang terdaftar untuk melanjutkan.</p>

            <?php if ($error): ?>
                <div class="alert-modern danger" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-modern success" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <span><?= e($success) ?></span>
                </div>
            <?php endif; ?>

            <form action="proses_login.php" method="POST" autocomplete="on" id="loginForm" novalidate>

                <!-- Identity -->
                <div class="mb-3">
                    <label for="identity" class="form-label">Username / Email</label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-person-fill icon-left"></i>
                        <input type="text"
                               id="identity"
                               name="identity"
                               class="form-control"
                               placeholder="contoh: nama@sekolah.sch.id"
                               required
                               autocomplete="username"
                               aria-required="true">
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-2">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-icon-wrap pwd">
                        <i class="bi bi-lock-fill icon-left"></i>
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control"
                               placeholder="Masukkan password"
                               required
                               autocomplete="current-password"
                               aria-required="true">
                        <button type="button"
                                class="icon-right-btn"
                                id="togglePwdBtn"
                                aria-label="Tampilkan password"
                                aria-pressed="false">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="text-end mb-4">
                    <a href="lupa_password.php" class="forgot-link">Lupa password?</a>
                </div>

                <button type="submit" class="btn-login" id="submitBtn">
                    <span class="btn-label">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk
                    </span>
                    <span class="btn-loading">
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        Memproses...
                    </span>
                </button>
            </form>

            <div class="divider">Belum punya akun?</div>

            <p class="register-link mb-0">
                <a href="register.php">
                    <i class="bi bi-person-plus-fill me-1"></i> Daftar di sini
                </a>
            </p>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    'use strict';

    /* ---------- Toggle Password ---------- */
    const pwdInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePwdBtn');
    const eyeIcon   = document.getElementById('eyeIcon');

    toggleBtn.addEventListener('click', function () {
        const isHidden = pwdInput.type === 'password';
        pwdInput.type = isHidden ? 'text' : 'password';
        eyeIcon.classList.toggle('bi-eye', !isHidden);
        eyeIcon.classList.toggle('bi-eye-slash', isHidden);
        toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        pwdInput.focus();
    });

    /* ---------- Submit loading state ---------- */
    const form       = document.getElementById('loginForm');
    const submitBtn  = document.getElementById('submitBtn');

    form.addEventListener('submit', function (e) {
        // Basic client-side guard
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
            form.classList.add('was-validated');
            return;
        }
        // Lock button agar tidak double-submit
        submitBtn.classList.add('loading');
        submitBtn.disabled = true;
    });

    /* ---------- Auto-dismiss alert success ---------- */
    const successAlert = document.querySelector('.alert-modern.success');
    if (successAlert) {
        setTimeout(function () {
            successAlert.style.transition = 'opacity .4s, transform .4s';
            successAlert.style.opacity = '0';
            successAlert.style.transform = 'translateY(-6px)';
            setTimeout(() => successAlert.remove(), 420);
        }, 5000);
    }
})();
</script>
</body>
</html>