<?php
require_once __DIR__ . '/koneksi.php';
cekLogin();

$user_id = $_SESSION['user_id'];

// Aksi Hapus Semua Notifikasi
if (isset($_GET['aksi']) && $_GET['aksi'] === 'hapus_semua') {
    mysqli_query($koneksi, "DELETE FROM notifikasi WHERE user_id = $user_id");
    $_SESSION['success'] = "Semua riwayat notifikasi telah dibersihkan.";
    header("Location: notifikasi.php");
    exit;
}

// Tandai semua notifikasi sudah dibaca saat halaman dibuka
mysqli_query($koneksi, "UPDATE notifikasi SET is_read = 1 WHERE user_id = $user_id");

// Ambil semua notifikasi
$q_notif = mysqli_query($koneksi, "SELECT * FROM notifikasi WHERE user_id = $user_id ORDER BY created_at DESC");
$notifs = [];
while($n = mysqli_fetch_assoc($q_notif)) { $notifs[] = $n; }

$page_title  = 'Semua Notifikasi'; 
$menu_active = 'dashboard';
$branding    = require __DIR__ . '/config/branding.php';
include __DIR__ . '/includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/includes/navbar.php'; ?>
        <main class="app-content">
            
            <div class="page-header animate-in mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h1 class="mb-1"><i class="bi bi-bell-fill text-primary me-2"></i>Notifikasi Aktivitas</h1>
                        <p class="text-muted mb-0">Pemberitahuan resmi perkuliahan, penugasan, presensi, dan sistem LMS.</p>
                    </div>
                    <?php if (count($notifs) > 0): ?>
                        <a href="notifikasi.php?aksi=hapus_semua" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus semua riwayat notifikasi?')">
                            <i class="bi bi-trash me-1"></i> Bersihkan Semua
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show animate-in">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $_SESSION['success'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <div class="card-modern animate-in animate-delay-1 p-0 overflow-hidden shadow-sm">
                <?php if (count($notifs) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notifs as $n): 
                            $judul = $n['judul'];
                            $icon = 'bi-bell-fill';
                            $bg_color = 'rgba(37,99,235,0.1)';
                            $text_color = 'var(--primary)';

                            if (stripos($judul, 'presensi') !== false || stripos($judul, 'hadir') !== false) {
                                $icon = 'bi-calendar-check-fill';
                                $bg_color = 'rgba(16,185,129,0.1)';
                                $text_color = '#10b981';
                            } elseif (stripos($judul, 'tugas') !== false) {
                                $icon = 'bi-clipboard-check-fill';
                                $bg_color = 'rgba(245,158,11,0.1)';
                                $text_color = '#f59e0b';
                            } elseif (stripos($judul, 'kuis') !== false) {
                                $icon = 'bi-patch-question-fill';
                                $bg_color = 'rgba(239,68,68,0.1)';
                                $text_color = '#ef4444';
                            } elseif (stripos($judul, 'materi') !== false) {
                                $icon = 'bi-file-earmark-text-fill';
                                $bg_color = 'rgba(14,165,233,0.1)';
                                $text_color = '#0284c7';
                            } elseif (stripos($judul, 'forum') !== false || stripos($judul, 'diskusi') !== false) {
                                $icon = 'bi-chat-dots-fill';
                                $bg_color = 'rgba(139,92,246,0.1)';
                                $text_color = '#8b5cf6';
                            } elseif (stripos($judul, 'akun') !== false || stripos($judul, 'pendaftar') !== false) {
                                $icon = 'bi-person-check-fill';
                                $bg_color = 'rgba(16,185,129,0.1)';
                                $text_color = '#10b981';
                            }

                            $link_url = '#';
                            if (!empty($n['link'])) {
                                $link_url = (strpos($n['link'], baseUrl()) === 0) ? $n['link'] : (baseUrl() . '/' . ltrim($n['link'], '/'));
                            }
                        ?>
                            <a href="<?= $link_url ?>" class="list-group-item list-group-item-action p-4 d-flex gap-3 border-bottom <?= $n['is_read'] == 0 ? 'bg-light' : '' ?>">
                                <div class="mt-1">
                                    <div style="width:44px;height:44px;border-radius:12px;background:<?= $bg_color ?>;color:<?= $text_color ?>;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                                        <i class="bi <?= $icon ?>"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                                        <h6 class="fw-bold mb-0 text-dark"><?= e($n['judul']) ?></h6>
                                        <small class="text-muted" style="font-size:0.75rem;"><i class="bi bi-clock me-1"></i><?= date('d M Y, H:i', strtotime($n['created_at'])) ?> WIB</small>
                                    </div>
                                    <p class="mb-0 text-muted small" style="line-height: 1.5;"><?= e($n['pesan']) ?></p>
                                </div>
                                <?php if ($link_url !== '#'): ?>
                                    <div class="align-self-center text-muted">
                                        <i class="bi bi-chevron-right"></i>
                                    </div>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="p-5 text-center text-muted">
                        <i class="bi bi-bell-slash fs-1 d-block mb-3 opacity-50"></i>
                        <h5 class="fw-bold text-dark">Belum ada notifikasi</h5>
                        <p class="small mb-0">Semua aktivitas perkuliahan, penugasan, presensi, dan pembaruan akan otomatis muncul di sini.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
