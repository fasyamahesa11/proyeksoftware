<?php
/**
 * TEMPLATE HALAMAN ADMIN
 * 
 * Cara pakai di halaman admin:
 * 
 *   <?php
 *   require_once __DIR__ . '/../../koneksi.php';
 *   cekRole('admin');
 *   
 *   $page_title  = 'Dashboard';        // judul halaman (untuk navbar & <title>)
 *   $menu_active = 'dashboard';        // id menu sidebar yang akan di-highlight
 *   $branding    = require __DIR__ . '/../../config/branding.php';
 *   
 *   include __DIR__ . '/../../includes/header.php';
 *   ?>
 *   <div class="app-wrapper">
 *       <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
 *       <div class="app-main">
 *           <?php include __DIR__ . '/../../includes/navbar.php'; ?>
 *           <main class="app-content">
 *               <!-- ISI KONTEN DI SINI -->
 *           </main>
 *       </div>
 *   </div>
 *   <?php include __DIR__ . '/../../includes/footer.php'; ?>
 */
?>