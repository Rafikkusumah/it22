<?php
// send_wa_notification.php - Kirim reminder pengembalian via WhatsApp
require_once 'config.php';

// Pastikan admin sudah login
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

if (!isset($_GET['loan_id']) || !is_numeric($_GET['loan_id'])) {
    $_SESSION['message'] = "Invalid loan ID!";
    header('Location: admin_dashboard.php');
    exit;
}

$loan_id = intval($_GET['loan_id']);
$db = getDB();

// Get loan details
$stmt = $db->prepare("
    SELECT l.*, a.type, a.brand, a.model 
    FROM loans l 
    JOIN assets a ON l.asset_code = a.asset_code 
    WHERE l.id = ?
");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) {
    $_SESSION['message'] = "Loan not found!";
    header('Location: admin_dashboard.php');
    exit;
}

// Format nomor WhatsApp ke format internasional (Indonesia)
$wa_number = $loan['wa_number'];

// Bersihkan nomor dari karakter non-digit
$wa_number = preg_replace('/\D/', '', $wa_number);

// Konversi format nomor Indonesia
if (substr($wa_number, 0, 2) === '08') {
    // 08xx -> 628xx
    $wa_number = '62' . substr($wa_number, 1);
} elseif (substr($wa_number, 0, 1) === '8') {
    // 8xx -> 628xx
    $wa_number = '62' . $wa_number;
} elseif (substr($wa_number, 0, 3) === '+62') {
    // +62xx -> 62xx
    $wa_number = substr($wa_number, 1);
}
// Jika sudah 62xx, biarkan

// Hitung hari keterlambatan
$expected_date = strtotime($loan['expected_return_date']);
$today = time();
$days_overdue = floor(($today - $expected_date) / (60 * 60 * 24));

// Buat pesan WhatsApp
$asset_info = htmlspecialchars_decode($loan['asset_code']);
$asset_type = htmlspecialchars_decode($loan['type']);
$asset_brand = htmlspecialchars_decode($loan['brand'] ?? '');
$asset_model = htmlspecialchars_decode($loan['model'] ?? '');
$borrower_name = htmlspecialchars_decode($loan['full_name']);
$expected_return = date('d F Y', strtotime($loan['expected_return_date']));

// Compose message
if ($days_overdue > 0) {
    // Pesan untuk yang sudah overdue
    $message = "Halo *{$borrower_name}*,\n\n";
    $message .= "Kami dari *IT Department* ingin mengingatkan bahwa asset IT yang Anda pinjam sudah *melewati batas waktu pengembalian*.\n\n";
    $message .= "📋 *Detail Peminjaman:*\n";
    $message .= "━━━━━━━━━━━━━━━\n";
    $message .= "🔹 Kode Asset: *{$asset_info}*\n";
    $message .= "🔹 Tipe: {$asset_type}\n";
    if ($asset_brand) {
        $message .= "🔹 Brand/Model: {$asset_brand}";
        if ($asset_model) $message .= " {$asset_model}";
        $message .= "\n";
    }
    $message .= "🔹 Tanggal Pengembalian: *{$expected_return}*\n";
    $message .= "🔹 Keterlambatan: *{$days_overdue} hari*\n";
    $message .= "━━━━━━━━━━━━━━━\n\n";
    $message .= "⚠️ Mohon segera mengembalikan asset tersebut ke IT Department.\n\n";
    $message .= "Jika sudah dikembalikan, mohon abaikan pesan ini.\n\n";
    $message .= "Terima kasih atas kerjasamanya. 🙏\n\n";
    $message .= "_IT Loan System - " . date('d/m/Y H:i') . "_";
} else {
    // Pesan untuk reminder sebelum jatuh tempo
    $days_remaining = abs($days_overdue);
    $message = "Halo *{$borrower_name}*,\n\n";
    $message .= "Kami dari *IT Department* ingin mengingatkan bahwa asset IT yang Anda pinjam akan *segera jatuh tempo*.\n\n";
    $message .= "📋 *Detail Peminjaman:*\n";
    $message .= "━━━━━━━━━━━━━━━\n";
    $message .= "🔹 Kode Asset: *{$asset_info}*\n";
    $message .= "🔹 Tipe: {$asset_type}\n";
    if ($asset_brand) {
        $message .= "🔹 Brand/Model: {$asset_brand}";
        if ($asset_model) $message .= " {$asset_model}";
        $message .= "\n";
    }
    $message .= "🔹 Tanggal Pengembalian: *{$expected_return}*\n";
    $message .= "🔹 Sisa Waktu: *{$days_remaining} hari lagi*\n";
    $message .= "━━━━━━━━━━━━━━━\n\n";
    $message .= "📌 Mohon persiapkan pengembalian asset tepat waktu.\n\n";
    $message .= "Terima kasih atas kerjasamanya. 🙏\n\n";
    $message .= "_IT Loan System - " . date('d/m/Y H:i') . "_";
}

// Encode pesan untuk URL
$encoded_message = urlencode($message);

// Buat URL WhatsApp API
$wa_url = "https://api.whatsapp.com/send?phone={$wa_number}&text={$encoded_message}";

// Log notifikasi ke database (jika tabel notifications ada)
try {
    $stmt = $db->prepare("
        INSERT INTO notifications (loan_id, notification_date, status) 
        VALUES (?, CURDATE(), 'wa_sent')
    ");
    $stmt->execute([$loan_id]);
} catch (\Exception $e) {
    // Jika tabel notifications tidak ada, skip
    error_log("Notifications table error: " . $e->getMessage());
}

// Redirect ke WhatsApp
header("Location: {$wa_url}");
exit;
?>