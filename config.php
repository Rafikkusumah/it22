<?php
// config.php - PERBAIKAN DENGAN SEMUA CONSTANT EMAIL
// Mulai session hanya jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'it_loan_system');

// Email Configuration - Disesuaikan dengan config yang WORKING
define('SMTP_HOST', 'mail.limamail.net');
define('SMTP_PORT', 465);
define('SMTP_USER', 'sonia\240603.00025B0'); // GANTI dengan email Anda
define('SMTP_PASS', 'Risa1605'); // GANTI dengan App Password
define('SMTP_FROM', 'marisa.witanti@limamail.net');
define('SMTP_FROM_NAME', 'IT Loan System');
define('SMTP_SECURE', 'tls'); // Sama seperti config yang working (tls di port 465)
define('SMTP_DEBUG', 0); // 0=off, 1=client, 2=client+server

// Timezone
date_default_timezone_set('Asia/Jakarta');

function getDB() {
    static $db = null;
    if ($db === null) {
        try {
            $db = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    return $db;
}

// Function untuk sanitize input
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Check admin login
function checkAdminLogin() {
    if (!isset($_SESSION['admin_logged_in'])) {
        header('Location: admin_login.php');
        exit;
    }
}
?>