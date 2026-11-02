<?php
/**
 * HEADER - Bagian <head> HTML + CSS Variables dari branding.php
 * Wajib dipanggil di setiap halaman setelah koneksi.php
 * 
 * Variabel yang perlu disiapkan sebelum include file ini:
 *   $branding  → array dari config/branding.php (opsional, akan diload otomatis)
 *   $page_title → judul halaman (opsional, default: nama sekolah)
 */

// Load branding config jika belum ada
if (!isset($branding)) {
    $branding = require __DIR__ . '/../config/branding.php';
}

$page_title = $page_title ?? $branding['nama_sekolah'];
$base_url   = baseUrl();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($branding['deskripsi_singkat']) ?>">
    <title><?= e($page_title) ?> - <?= e($branding['nama_sekolah']) ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= $base_url ?>/assets/img/<?= e($branding['favicon']) ?>">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Google Fonts: Inter + Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= $base_url ?>/assets/css/style.css?v=<?= time() ?>">

    <!-- CSS Variables - Otomatis dari branding.php -->
    <style>
        :root {
            --primary:       <?= e($branding['warna']['primary']) ?>;
            --primary-dark:  <?= e($branding['warna']['primary_dark']) ?>;
            --primary-light: <?= e($branding['warna']['primary_light']) ?>;
            --accent:        <?= e($branding['warna']['accent']) ?>;
            --accent-dark:   <?= e($branding['warna']['accent_dark']) ?>;
            --accent-light:  <?= e($branding['warna']['accent_light']) ?>;
            --success:       <?= e($branding['warna']['success']) ?>;
            --warning:       <?= e($branding['warna']['warning']) ?>;
            --danger:        <?= e($branding['warna']['danger']) ?>;
            --info:          <?= e($branding['warna']['info']) ?>;
            --bg-body:       <?= e($branding['warna']['bg_body']) ?>;
            --bg-card:       <?= e($branding['warna']['bg_card']) ?>;
            --text-dark:     <?= e($branding['warna']['text_dark']) ?>;
            --text-muted:    <?= e($branding['warna']['text_muted']) ?>;
            --border:        <?= e($branding['warna']['border']) ?>;
            --font-utama:    <?= $branding['font']['utama'] ?>;
            --font-heading:  <?= $branding['font']['heading'] ?>;
        }
    </style>
</head>
<body>