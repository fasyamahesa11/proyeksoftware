<?php
/**
 * NAVBAR - Topbar atas dengan search, notifikasi, dan user dropdown
 */

if (!isset($branding)) {
    $branding = require __DIR__ . '/../config/branding.php';
}

// 1. Definisikan variabel session TERLEBIH DAHULU
$user_id_nav = $_SESSION['user_id'] ?? 0;
$nama_user   = $_SESSION['nama_lengkap'] ?? 'User';
$role_user   = $_SESSION['role'] ?? 'guest';
$initial     = strtoupper(substr($nama_user, 0, 1));
$base_url    = baseUrl();

// 2. Baru ambil foto profil (sekarang $user_id_nav sudah ada)
$foto_profil_user = null;
if ($user_id_nav > 0) {
    $q_foto = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id = $user_id_nav");
    $foto_profil_user = mysqli_fetch_assoc($q_foto)['foto_profil'] ?? null;
}

// 3. Logika Notifikasi
$notifs = [];
$total_unread = 0;

if ($user_id_nav > 0) {
    $q_notif = mysqli_query($koneksi, "SELECT * FROM notifikasi WHERE user_id = $user_id_nav ORDER BY created_at DESC LIMIT 5");
    while($n = mysqli_fetch_assoc($q_notif)) {
        $notifs[] = $n;
        if($n['is_read'] == 0) $total_unread++;
    }
}
?>

<!-- CSS Khusus untuk Modern Navbar -->
<style>
    /* --- NAVBAR CONTAINER --- */
    .app-navbar {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 12px 24px;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--border, #e2e8f0);
        position: sticky;
        top: 0;
        z-index: 1030;
    }

    /* --- TOMBOL MOBILE --- */
    .navbar-toggle {
        display: none;
        background: transparent;
        border: none;
        font-size: 1.5rem;
        color: var(--text-muted, #64748b);
        padding: 8px;
        border-radius: 8px;
        transition: background 0.2s;
    }
    .navbar-toggle:hover { background: #f1f5f9; }
    @media (max-width: 991.98px) {
        .navbar-toggle { display: block; }
        .app-navbar { padding: 12px 16px; }
    }

    /* --- JUDUL HALAMAN --- */
    .navbar-title {
        font-size: 1.15rem;
        font-weight: 700;
        color: var(--text-dark, #0f172a);
        margin: 0;
        letter-spacing: -0.3px;
    }

    /* --- SEARCH BAR MODERN --- */
    .navbar-search {
        position: relative;
        flex: 1;
        max-width: 400px;
        margin-left: 24px;
    }
    .navbar-search i {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 1rem;
        transition: color 0.2s;
    }
    .navbar-search input {
        width: 100%;
        padding: 10px 16px 10px 44px;
        border-radius: 12px;
        border: 1px solid var(--border, #e2e8f0);
        background: #f8fafc;
        font-size: 0.9rem;
        color: var(--text-dark, #0f172a);
        transition: all 0.2s;
    }
    .navbar-search input:focus {
        outline: none;
        border-color: var(--primary, #2563eb);
        background: #fff;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
    }
    .navbar-search input:focus + i,
    .navbar-search:focus-within i {
        color: var(--primary, #2563eb);
    }

    /* --- RIGHT AREA --- */
    .navbar-right {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-left: auto;
    }

    /* --- NOTIFIKASI BELL --- */
    .navbar-icon-btn {
        position: relative;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        border: 1px solid transparent;
        background: transparent;
        color: #64748b;
        font-size: 1.2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }
    .navbar-icon-btn:hover {
        background: #f1f5f9;
        color: var(--primary, #2563eb);
        border-color: var(--border, #e2e8f0);
    }
    .navbar-icon-btn:hover i {
        animation: ring 0.5s ease;
    }
    @keyframes ring {
        0%, 100% { transform: rotate(0); }
        25% { transform: rotate(15deg); }
        75% { transform: rotate(-15deg); }
    }
    .badge-dot {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 8px;
        height: 8px;
        background: #ef4444;
        border-radius: 50%;
        border: 2px solid #fff;
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
        70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
        100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }

    /* --- USER PROFILE PILL --- */
    .navbar-user {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 6px 12px 6px 6px;
        background: transparent;
        border: 1px solid transparent;
        border-radius: 50px;
        transition: all 0.2s;
        cursor: pointer;
    }
    .navbar-user:hover {
        background: #f8fafc;
        border-color: var(--border, #e2e8f0);
    }
    .navbar-user-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary, #2563eb), var(--primary-light, #60a5fa));
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.95rem;
        flex-shrink: 0;
        box-shadow: 0 2px 6px -1px rgba(37, 99, 235, 0.4);
        object-fit: cover; /* Tambahan untuk foto */
    }
    .navbar-user-info {
        text-align: left;
        line-height: 1.2;
    }
    .navbar-user-info strong {
        display: block;
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--text-dark, #0f172a);
    }
    .navbar-user-info small {
        font-size: 0.72rem;
        color: var(--text-muted, #64748b);
        text-transform: capitalize;
    }

    /* --- DROPDOWN MODERN --- */
    .dropdown-menu {
        animation: dropdownAnim 0.2s ease-out;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1) !important;
    }
    @keyframes dropdownAnim {
        from { opacity: 0; transform: translateY(-8px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .dropdown-item {
        font-size: 0.88rem;
        font-weight: 500;
        color: var(--text-dark, #334155);
        transition: background 0.2s, color 0.2s;
    }
    .dropdown-item i {
        color: #94a3b8;
        transition: color 0.2s;
    }
    .dropdown-item:hover {
        background: #f1f5f9;
        color: var(--primary, #2563eb);
    }
    .dropdown-item:hover i {
        color: var(--primary, #2563eb);
    }
    .dropdown-item.text-danger:hover {
        background: #fef2f2;
        color: #dc2626 !important;
    }
    .dropdown-item.text-danger:hover i {
        color: #dc2626 !important;
    }
</style>

<nav class="app-navbar">
    <!-- Toggle sidebar (mobile) -->
    <button class="navbar-toggle" onclick="toggleSidebar()" aria-label="Toggle Sidebar">
        <i class="bi bi-list"></i>
    </button>

    <!-- Judul halaman -->
    <h1 class="navbar-title d-none d-md-block"><?= e($page_title ?? 'Dashboard') ?></h1>

    <!-- Search -->
    <?php if (!empty($branding['fitur']['pencarian_global'])): ?>
    <form action="<?= $base_url ?>/pencarian.php" method="GET" class="navbar-search d-none d-md-block">
        <i class="bi bi-search"></i>
        <input type="text" name="q" placeholder="Cari materi, dosen, atau tugas..." required>
    </form>
    <?php endif; ?>

    <div class="navbar-right">
        <!-- NOTIFIKASI DROPDOWN -->
        <?php if (!empty($branding['fitur']['notifikasi_bell'])): ?>
        <div class="dropdown">
            <button class="navbar-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
                <i class="bi bi-bell"></i>
                <?php if ($total_unread > 0): ?>
                    <span class="badge-dot"></span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end" style="width: 320px; padding: 0; border-radius: 16px; overflow: hidden; border: 1px solid var(--border);">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="background: #f8fafc;">
                    <h6 class="mb-0 fw-bold">Notifikasi</h6>
                    <?php if ($total_unread > 0): ?>
                        <span class="badge bg-danger"><?= $total_unread ?> Baru</span>
                    <?php endif; ?>
                </div>
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php if (count($notifs) > 0): ?>
                        <?php foreach ($notifs as $n): 
                            $notif_href = '#';
                            if (!empty($n['link'])) {
                                $notif_href = (strpos($n['link'], $base_url) === 0) ? $n['link'] : ($base_url . '/' . ltrim($n['link'], '/'));
                            }
                        ?>
                            <a href="<?= $notif_href ?>" class="dropdown-item p-3 border-bottom d-flex gap-3 <?= $n['is_read'] == 0 ? 'bg-light' : '' ?>" style="white-space: normal;">
                                <div class="mt-1">
                                    <i class="bi bi-info-circle-fill text-primary"></i>
                                </div>
                                <div>
                                    <div class="fw-bold small text-dark"><?= e($n['judul']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem; line-height: 1.4;"><?= e($n['pesan']) ?></div>
                                    <small class="text-muted" style="font-size: 0.65rem;"><?= date('d M H:i', strtotime($n['created_at'])) ?></small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted small">
                            <i class="bi bi-bell-slash fs-3 d-block mb-2 opacity-50"></i>
                            Belum ada notifikasi.
                        </div>
                    <?php endif; ?>
                </div>
                <a href="<?= $base_url ?>/notifikasi.php" class="dropdown-item text-center small fw-bold py-2 text-primary" style="background: #f8fafc;">
                    Lihat Semua Notifikasi
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- User dropdown -->
        <div class="dropdown">
            <button class="navbar-user" data-bs-toggle="dropdown" aria-expanded="false">
                
                <!-- PERBAIKAN: Tampilkan Foto Profil jika ada, jika tidak, tampilkan inisial -->
                <?php if (!empty($foto_profil_user) && file_exists(__DIR__ . '/../uploads/profil/' . $foto_profil_user)): ?>
                    <img src="<?= $base_url ?>/uploads/profil/<?= e($foto_profil_user) ?>" alt="Foto" class="navbar-user-avatar">
                <?php else: ?>
                    <div class="navbar-user-avatar"><?= e($initial) ?></div>
                <?php endif; ?>

                <div class="navbar-user-info d-none d-md-block">
                    <strong><?= e($nama_user) ?></strong>
                    <small><?= e($role_user) ?></small>
                </div>
                <i class="bi bi-chevron-down d-none d-md-block" style="font-size:0.7rem;color:var(--text-muted);margin-left:4px;"></i>
            </button>
            
            <ul class="dropdown-menu dropdown-menu-end" style="border-radius:16px;border:1px solid var(--border, #e2e8f0);margin-top:12px;padding:8px;min-width:220px;">
                <li>
                    <h6 class="dropdown-header small text-uppercase text-muted" style="letter-spacing:0.8px;font-weight:700;font-size:0.7rem;padding:8px 16px 4px;">
                        Akun Saya
                    </h6>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="<?= $base_url ?>/profile.php">
                        <i class="bi bi-person"></i> Profil Saya
                    </a>
                </li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="#" data-bs-toggle="modal" data-bs-target="#modalUbahPassword">
                        <i class="bi bi-key"></i> Ubah Password
                    </a>
                </li>
                <li><hr class="dropdown-divider my-2"></li>
                <li>
                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 text-danger" style="border-radius:8px;" href="<?= $base_url ?>/logout.php">
                        <i class="bi bi-box-arrow-right" style="font-size:1.1rem;"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- ============================================== -->
<!-- MODAL UBAH PASSWORD -->
<!-- ============================================== -->
<div class="modal fade" id="modalUbahPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"> 
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-shield-lock text-primary"></i> Ubah Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= $base_url ?>/proses_ubah_password.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Lama <span class="text-danger">*</span></label>
                        <input type="password" name="pass_lama" class="form-control" placeholder="Masukkan password saat ini" required>
                    </div>
                    <hr class="my-3 text-muted opacity-25">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="pass_baru" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="pass_konfirmasi" class="form-control" minlength="6" placeholder="Ketik ulang password baru" required>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light fw-bold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-bold">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
</div>