<?php
require_once __DIR__ . '/helpers/mailer.php';

// GANTI dengan email tujuan uji coba Anda
$email_tujuan = "asamahesa011@gmail.com"; // <--- UBAH INI

echo "<h3>Memulai Uji Coba Pengiriman Email...</h3>";

$subject = "Uji Coba Sistem Email LMS";
$body = "<h1>Berhasil!</h1><p>Jika Anda membaca ini, berarti konfigurasi SMTP Gmail Anda sudah benar.</p>";

$hasil = kirimEmail($email_tujuan, $subject, $body);

if ($hasil) {
    echo "<h4 style='color:green;'>✅ Fungsi mengembalikan nilai TRUE. Silakan cek Inbox/Spam Gmail Anda.</h4>";
} else {
    echo "<h4 style='color:red;'>❌ Fungsi mengembalikan nilai FALSE. Email gagal dikirim.</h4>";
    echo "<p>Cek isi file <b>logs/email_log.txt</b> untuk melihat pesan error asli dari Gmail (biasanya karena App Password salah).</p>";
}
?>