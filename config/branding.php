<?php
/**
 * ============================================================
 * BRANDING CONFIG - MULIA ANGKASA AKADEMI
 * ============================================================
 * File ini adalah PUSAT KUSTOMISASI tampilan.
 * Ubah di sini, semua halaman otomatis ikut berubah.
 * TIDAK PERLU edit file lain untuk ganti warna / logo / nama.
 * ============================================================
 */

return [

    // ---------------------------------------------------------
    // 1. IDENTITAS SEKOLAH
    // ---------------------------------------------------------
    'nama_sekolah'     => 'MULIA ANGKASA AKADEMI',
    'nama_singkat'     => 'Mulia Angkasa',
    'tagline'          => 'Learning Management System',
    'deskripsi_singkat'=> 'Sistem pembelajaran digital untuk taruna penerbangan',
    'tahun_berdiri'    => '2020',

    // ---------------------------------------------------------
    // 2. LOGO & GAMBAR
    // ---------------------------------------------------------
    // Taruh file logo Anda di: assets/img/logo.png
    // Lalu cukup ganti nama file di bawah ini.
    // Ukuran rekomendasi: 200x200 px, format PNG transparan.
    // ---------------------------------------------------------
    'logo'             => 'logo.png',       // ← ganti nama file di sini
    'logo_login'       => 'logo-login.png', // ← logo khusus halaman login (opsional)
    'favicon'          => 'favicon.ico',    // ← ikon di tab browser
    'background_login' => 'bg-login.jpg',   // ← background halaman login (opsional)

    // ---------------------------------------------------------
    // 3. WARNA BRAND (Ganti sesuai selera!)
    // ---------------------------------------------------------
    // Format: HEX (#RRGGBB) atau RGB.
    // Warna-warna ini akan dipakai di SELURUH halaman.
    // ---------------------------------------------------------
    'warna' => [
        // Warna utama — identitas utama sekolah (misal biru penerbangan)
        'primary'         => '#0d47a1',
        'primary_dark'    => '#0a3577',
        'primary_light'   => '#1976d2',

        // Warna aksen — untuk tombol utama, highlight (misal merah aviation)
        'accent'          => '#d32f2f',
        'accent_dark'     => '#b71c1c',
        'accent_light'    => '#ef5350',

        // Warna status
        'success'         => '#2e7d32',
        'warning'         => '#ed6c02',
        'danger'          => '#d32f2f',
        'info'            => '#0288d1',

        // Warna netral (background, teks)
        'bg_body'         => '#f4f6fb',
        'bg_card'         => '#ffffff',
        'text_dark'       => '#1a1a2e',
        'text_muted'      => '#6b7280',
        'border'          => '#e5e7eb',
    ],

    // ---------------------------------------------------------
    // 4. TIPOGRAFI (Font)
    // ---------------------------------------------------------
    'font' => [
        // Font utama — untuk teks body
        'utama'    => "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
        // Font heading — untuk judul
        'heading'  => "'Poppins', 'Inter', sans-serif",
    ],

    // ---------------------------------------------------------
    // 5. KONTAK & FOOTER
    // ---------------------------------------------------------
    'kontak' => [
        'alamat'  => 'Jl. Kesambi Raya NO92 B Kota Cirebon, Jawa Barat',
        'telepon' => '0812-5540-1558',
        'email'   => 'muliaangkasaakademi@gmail.com',
        'website' => 'www.muliaangkasaakademi.com',
    ],

    // ---------------------------------------------------------
    // 6. FITUR TOGGLE (Nyalakan/matikan fitur tertentu)
    // ---------------------------------------------------------
    'fitur' => [
        'dark_mode'         => false,  // ← true kalau mau ada toggle dark mode
        'animasi'           => true,   // ← true kalau mau animasi halus
        'notifikasi_bell'   => true,   // ← ikon lonceng di navbar
        'pencarian_global'  => true,   // ← kolom search di navbar
    ],

];