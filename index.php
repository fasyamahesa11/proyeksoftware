<?php
require_once __DIR__ . '/koneksi.php';

if (isset($_SESSION['user_id'])) {
    redirectByRole($_SESSION['role']);
}
header("Location: " . baseUrl() . "/login.php");
exit;