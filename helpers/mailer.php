<?php
/**
 * Mailer Helper - Mulia Angkasa Akademi
 * 
 * Mode DEV  : Email disimpan ke logs/email_log.txt (default, XAMPP lokal)
 * Mode PROD : Kirim email asli via SMTP (isi konfigurasi SMTP di bawah, aktifkan USE_SMTP)
 */

// ============================================
// KONFIGURASI MODE
// ============================================
define('USE_SMTP', false); // ← Ubah ke true kalau sudah setup Gmail SMTP

// ============================================
// FUNGSI UTAMA: kirimEmail()
// ============================================
function kirimEmail($to, $subject, $body_html) {
    if (USE_SMTP) {
        return kirimViaSMTP($to, $subject, $body_html);
    }
    return kirimViaLog($to, $subject, $body_html);
}

// ============================================
// MODE DEV: Simpan ke file log
// ============================================
function kirimViaLog($to, $subject, $body) {
    $log_dir  = __DIR__ . '/../logs/';
    $log_file = $log_dir . 'email_log.txt';

    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0777, true);
    }

    $tanggal = date('Y-m-d H:i:s');
    $entry  = "===========================================\n";
    $entry .= "TANGGAL : $tanggal\n";
    $entry .= "KE      : $to\n";
    $entry .= "SUBJECT : $subject\n";
    $entry .= "-------------------------------------------\n";
    $entry .= strip_tags($body) . "\n";
    $entry .= "===========================================\n\n";

    file_put_contents($log_file, $entry, FILE_APPEND);
    return true;
}

// ============================================
// MODE PROD: Kirim via SMTP (butuh PHPMailer - Tahap Lanjut)
// ============================================
function kirimViaSMTP($to, $subject, $body_html) {
    // Nanti kita pakai PHPMailer via Composer.
    // Untuk sekarang, fallback ke log kalau belum di-setup.
    return kirimViaLog($to, $subject, $body_html);
}

/**
 * Template email reset password
 */
function templateEmailReset($nama, $link_reset) {
    return "
        <h2>Reset Password - Mulia Angkasa Akademi</h2>
        <p>Halo <strong>" . htmlspecialchars($nama) . "</strong>,</p>
        <p>Kami menerima permintaan untuk mereset password akun Anda.</p>
        <p>Klik link di bawah ini untuk membuat password baru (berlaku 30 menit):</p>
        <p><a href='$link_reset'>$link_reset</a></p>
        <p>Jika Anda tidak meminta reset password, abaikan email ini.</p>
        <br>
        <p>Salam,<br>Tim IT Mulia Angkasa Akademi</p>
    ";
}
?>