<?php
require_once __DIR__ . '/../../koneksi.php';
cekRole('dosen');

$page_title = 'Kuis Saya'; $menu_active = 'kuis';
$branding = require __DIR__ . '/../../config/branding.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="app-wrapper">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="app-main">
        <?php include __DIR__ . '/../../includes/navbar.php'; ?>
        <main class="app-content">
            <div class="card-modern text-center py-5 animate-in">
                <i class="bi bi-tools text-muted" style="font-size: 4rem;"></i>
                <h3 class="fw-bold mt-3">Modul Kuis Segera Hadir</h3>
                <p class="text-muted">Fitur pembuatan kuis interaktif akan tersedia pada tahap pengembangan selanjutnya.</p>
                <a href="<?= baseUrl() ?>/dosen/dashboard.php" class="btn-modern primary mt-3 mx-auto">Kembali ke Dashboard</a>
            </div>
        </main>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>