<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$user_id = $_SESSION['user_id'];

// Tandai semua notifikasi sudah dibaca saat halaman dibuka
mysqli_query($koneksi, "UPDATE notifikasi SET is_read = 1 WHERE user_id = $user_id");

// Ambil semua notifikasi
$q_notif = mysqli_query($koneksi, "SELECT * FROM notifikasi WHERE user_id = $user_id ORDER BY created_at DESC");
$notifs = [];
while($n = mysqli_fetch_assoc($q_notif)) { $notifs[] = $n; }

$page_title = 'Semua Notifikasi'; $menu_active = 'dashboard';
$branding = require __DIR__ . '/config/branding.php';
include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in">
                <h1>Notifikasi</h1>
                <p>Riwayat aktivitas terbaru Anda.</p>
            </div>

            <div class="card-modern animate-in animate-delay-1 p-0 overflow-hidden">
                <?php if (count($notifs) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifs as $n): ?>
                            <a href="<?= $n['link'] ? baseUrl() . $n['link'] : '#' ?>" class="list-group-item list-group-item-action p-4 d-flex gap-3 border-bottom">
                                <div class="mt-1">
                                    <div style="width:40px;height:40px;border-radius:50%;background:rgba(37,99,235,0.1);color:var(--primary);display:flex;align-items:center;justify-content:center;">
                                        <i class="bi bi-bell-fill"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="fw-bold mb-0 text-dark"><?= e($n['judul']) ?></h6>
                                        <small class="text-muted" style="font-size:0.75rem;"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></small>
                                    </div>
                                    <p class="mb-0 text-muted small"><?= e($n['pesan']) ?></p>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="p-5 text-center text-muted">
                        <i class="bi bi-bell-slash fs-1 d-block mb-3 opacity-50"></i>
                        <h5 class="fw-bold">Belum ada notifikasi</h5>
                        <p class="small">Semua aktivitas terbaru Anda akan muncul di sini.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>