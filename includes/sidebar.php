<?php
/**
 * SIDEBAR - Menu sidebar dinamis sesuai role user
 * Variabel yang perlu disiapkan:
 *   $branding     → array dari branding.php
 *   $menu_active  → string identifier menu aktif (untuk highlight)
 *   $sidebar_menu → array menu (opsional, default sesuai role)
 */

if (!isset($branding)) {
    $branding = require __DIR__ . '/../config/branding.php';
}

$role       = $_SESSION['role'] ?? 'guest';
$base_url   = baseUrl();
$menu_active = $menu_active ?? 'dashboard';

// Definisikan menu per role
$menus = [
    'admin' => [
        ['section' => 'Utama'],
        ['id' => 'dashboard',    'label' => 'Beranda',       'icon' => 'bi-speedometer2',       'url' => '/admin/dashboard.php'],
        ['section' => 'Data Master'],
        ['id' => 'dosen',        'label' => 'Kelola Dosen',    'icon' => 'bi-person-video3',      'url' => '/admin/dosen/index.php'],
        ['id' => 'taruna',       'label' => 'Kelola Taruna',   'icon' => 'bi-people',             'url' => '/admin/taruna/index.php'],
        ['id' => 'mapel',        'label' => 'Mata Pelajaran',  'icon' => 'bi-journal-bookmark',   'url' => '/admin/mapel/index.php'],
        ['section' => 'Sistem'],
        ['id' => 'absensi_admin', 'label' => 'Daftar Hadir',   'icon' => 'bi-calendar-check',     'url' => '/admin/absensi/index.php'],
        ['id' => 'users',        'label' => 'Manajemen User',  'icon' => 'bi-person-gear',        'url' => '/admin/users/index.php'],
        ['id' => 'tahun_ajaran',  'label' => 'Tahun Ajaran',   'icon' => 'bi-calendar-range',     'url' => '/admin/tahun_ajaran/index.php'],
        ['id' => 'rekap',        'label' => 'Rekap Nilai',     'icon' => 'bi-graph-up',           'url' => '/admin/rekap_nilai.php'],
        ['id' => 'kelas',        'label' => 'Kelola Kelas',    'icon' => 'bi-door-open',          'url' => '/admin/kelas/index.php'],
    ],
    'dosen' => [
        ['section' => 'Utama'],
        ['id' => 'dashboard', 'label' => 'Beranda',    'icon' => 'bi-speedometer2',      'url' => '/dosen/dashboard.php'],
        ['section' => 'Pembelajaran'],
        ['id' => 'materi',    'label' => 'Materi',       'icon' => 'bi-file-earmark-text', 'url' => '/dosen/materi/index.php'],
        ['id' => 'tugas',     'label' => 'Tugas',        'icon' => 'bi-clipboard-check',   'url' => '/dosen/tugas/index.php'],
        ['id' => 'kuis',      'label' => 'Asesmen',         'icon' => 'bi-question-circle',   'url' => '/dosen/kuis/index.php'],
        ['id' => 'DaftarHadir',   'label' => 'Daftar Hadir',      'icon' => 'bi-calendar-check',    'url' => '/dosen/DaftarHadir/index.php'],
        ['id' => 'rekap_dosen', 'label' => 'Rekap Nilai Kelas', 'icon' => 'bi-graph-up', 'url' => '/dosen/rekap_nilai.php'],
        ['id' => 'arsip', 'label' => 'Riwayat Tahun Lalu', 'icon' => 'bi-archive', 'url' => '/dosen/arsip.php'],
    ],
    'taruna' => [
        ['section' => 'Utama'],
        ['id' => 'dashboard', 'label' => 'Beranda',    'icon' => 'bi-speedometer2',      'url' => '/taruna/dashboard.php'],
        ['section' => 'Pembelajaran'],
        ['id' => 'materi',    'label' => 'Materi',       'icon' => 'bi-file-earmark-text', 'url' => '/taruna/materi/index.php'],
        ['id' => 'tugas',     'label' => 'Tugas',   'icon' => 'bi-clipboard-check',   'url' => '/taruna/tugas/index.php'],
        ['id' => 'kuis',      'label' => 'Asesmen',    'icon' => 'bi-question-circle',   'url' => '/taruna/kuis/index.php'],
        ['id' => 'DaftarHadir',   'label' => 'Daftar Hadir', 'icon' => 'bi-calendar-check',    'url' => '/taruna/DaftarHadir/index.php'],
        ['id' => 'rapor', 'label' => 'Rapor ', 'icon' => 'bi-file-earmark-bar-graph', 'url' => '/taruna/rapor.php'],
    ],
];

$menu_items = $menus[$role] ?? [];
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
        <!-- Pastikan tag img ini ada -->
        <img src="<?= $base_url ?>/assets/img/<?= e($branding['logo']) ?>" alt="Logo">
        
        <div class="sidebar-brand-text">
            <strong><?= e($branding['nama_singkat']) ?></strong>
            <small><?= e($branding['tagline']) ?></small>
        </div>
    </div>

    <!-- Menu -->
    <nav style="padding-bottom:24px;">
        <?php foreach ($menu_items as $item): ?>
            <?php if (isset($item['section'])): ?>
                <div class="sidebar-section"><?= e($item['section']) ?></div>
            <?php else: ?>
                <ul class="sidebar-menu">
                    <li>
                        <a href="<?= $base_url . e($item['url']) ?>"
                           class="<?= ($menu_active === $item['id']) ? 'active' : '' ?>">
                            <i class="bi <?= e($item['icon']) ?>"></i>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    </li>
                </ul>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<!-- Overlay untuk mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>