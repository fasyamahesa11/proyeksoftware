<?php
/**
 * Mailer Helper - Mulia Angkasa Akademi
 */

// Konfigurasi SMTP
define('USE_SMTP', true); // Ubah jadi true jika sudah setup Gmail
define('SMTP_EMAIL', 'muliaangkasaakademi@gmail.com'); // GANTI DENGAN EMAIL ANDA
define('SMTP_PASS', 'rsnf vgha jdok bquo'); // GANTI DENGAN 16 DIGIT APP PASSWORD

function kirimEmail($to, $subject, $body_html) {
    if (!USE_SMTP) {
        return kirimViaLog($to, $subject, $body_html);
    }

    // Panggil PHPMailer manual (tanpa composer)
    require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/../phpmailer/src/SMTP.php';
    require_once __DIR__ . '/../phpmailer/src/Exception.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // Konfigurasi Server SMTP Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_EMAIL;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Pengirim & Penerima
        $mail->setFrom(SMTP_EMAIL, 'Mulia Angkasa Akademi');
        $mail->addAddress($to);

        // Konten Email
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body_html;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Jika gagal, simpan ke log untuk debugging
        kirimViaLog($to, $subject, "GAGAL KIRIM SMTP: " . $mail->ErrorInfo . "\n\n" . $body_html);
        return false;
    }
}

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