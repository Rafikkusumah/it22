<?php
// send_notification.php - Versi perbaikan, disesuaikan dengan config yang working
require_once 'config.php';

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
} else {
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';
    require_once __DIR__ . '/PHPMailer/src/Exception.php';
}

// Function to send reminder email
function sendReminderEmail($loan_id) {
    $db = getDB();
    
    // Get loan details
    $stmt = $db->prepare("
        SELECT l.*, a.type 
        FROM loans l 
        JOIN assets a ON l.asset_code = a.asset_code 
        WHERE l.id = ?
    ");
    $stmt->execute([$loan_id]);
    $loan = $stmt->fetch();
    
    if (!$loan) {
        return ['success' => false, 'message' => 'Loan not found'];
    }
    
    // Calculate days overdue
    $expected_date = strtotime($loan['expected_return_date']);
    $today = time();
    $days_overdue = floor(($today - $expected_date) / (60 * 60 * 24));
    
    if ($days_overdue <= 0) {
        return ['success' => false, 'message' => 'Loan is not overdue yet'];
    }
    
    // Create email - PERSIS seperti pattern config yang working
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = 'tls';
        $mail->Port       = SMTP_PORT;
        
        // SMTPOptions - PERSIS seperti config yang working
        $mail->SMTPOptions = [
            'ssl' => [
                // 'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];
        
        // Encoding
        $mail->CharSet = 'UTF-8';
        
        // Recipients
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($loan['email'], $loan['full_name']);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = '[IT Loan System] Reminder: Asset Return Overdue';
        
        // HTML Body
        $mail->Body = "
            <!DOCTYPE html>
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
                    .content { background-color: white; padding: 30px; }
                    .footer { background-color: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
                    .table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                    .table th, .table td { border: 1px solid #ddd; padding: 12px; text-align: left; }
                    .table th { background-color: #f2f2f2; }
                    .alert { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>IT Asset Return Reminder</h2>
                    </div>
                    
                    <div class='content'>
                        <p>Dear <strong>" . htmlspecialchars($loan['full_name']) . "</strong>,</p>
                        
                        <p>This is a reminder that the following IT asset is <strong>overdue for return</strong>:</p>
                        
                        <table class='table'>
                            <tr>
                                <th>Asset Code</th>
                                <td>" . htmlspecialchars($loan['asset_code']) . "</td>
                            </tr>
                            <tr>
                                <th>Asset Type</th>
                                <td>" . htmlspecialchars($loan['type']) . "</td>
                            </tr>
                            <tr>
                                <th>Expected Return Date</th>
                                <td>" . date('d F Y', strtotime($loan['expected_return_date'])) . "</td>
                            </tr>
                            <tr>
                                <th>Days Overdue</th>
                                <td><strong style='color: #dc3545;'>" . $days_overdue . " days</strong></td>
                            </tr>
                        </table>
                        
                        <div class='alert'>
                            <p><strong>Important:</strong> Please return the asset to the IT department as soon as possible.</p>
                        </div>
                        
                        <p>If you have already returned the asset, please ignore this email.</p>
                        
                        <p>For any questions, please contact the IT department.</p>
                        
                        <p>Thank you for your cooperation.</p>
                    </div>
                    
                    <div class='footer'>
                        <p>This is an automated email from IT Loan System.</p>
                        <p>&copy; " . date('Y') . " IT Loan System. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
        
        // Plain text version
        $mail->AltBody = strip_tags($mail->Body);
        
        // Send email
        $mail->send();
        
        // Record in notifications table (if exists)
        try {
            $stmt = $db->prepare("
                INSERT INTO notifications (loan_id, notification_date, status) 
                VALUES (?, CURDATE(), 'sent')
            ");
            $stmt->execute([$loan_id]);
        } catch (\Exception $e) {
            // Jika tabel notifications tidak ada, skip
            error_log("Notifications table error: " . $e->getMessage());
        }
        
        return [
            'success' => true, 
            'message' => 'Email sent successfully to ' . $loan['email']
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false, 
            'message' => 'Mailer Error: ' . $mail->ErrorInfo
        ];
    }
}

// ============================================================
// HANDLER: Dipanggil dari admin_dashboard.php
// Link: send_notification.php?loan_id=X
// ============================================================
if (isset($_GET['loan_id']) && is_numeric($_GET['loan_id'])) {
    // Pastikan admin sudah login
    if (!isset($_SESSION['admin_logged_in'])) {
        header('Location: admin_login.php');
        exit;
    }
    
    $loan_id = intval($_GET['loan_id']);
    $result = sendReminderEmail($loan_id);
    
    if ($result['success']) {
        $_SESSION['message'] = $result['message'];
    } else {
        $_SESSION['message'] = $result['message'];
    }
    
    header('Location: admin_dashboard.php');
    exit;
}

// If called directly for testing
if (isset($_GET['test_direct'])) {
    echo "<h2>Email Notification Test</h2>";
    
    // Test sending email
    if (isset($_GET['to_email'])) {
        echo "<h3>Testing Email Send:</h3>";
        
        $test_mail = new PHPMailer(true);
        try {
            $test_mail->isSMTP();
            $test_mail->Host       = SMTP_HOST;
            $test_mail->SMTPAuth   = true;
            $test_mail->Username   = SMTP_USER;
            $test_mail->Password   = SMTP_PASS;
            $test_mail->SMTPSecure = 'tls';
            $test_mail->Port       = SMTP_PORT;
            $test_mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ],
            ];
            
            $test_mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $test_mail->addAddress($_GET['to_email']);
            
            $test_mail->isHTML(true);
            $test_mail->Subject = 'Test Email from IT Loan System';
            $test_mail->Body    = '<h1>Test Email</h1><p>This is a test email from IT Loan System.</p>';
            $test_mail->AltBody = 'Test Email from IT Loan System';
            
            if ($test_mail->send()) {
                echo "<p style='color: green;'>✓ Test email sent successfully to " . htmlspecialchars($_GET['to_email']) . "</p>";
            } else {
                echo "<p style='color: red;'>✗ Failed to send test email</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Error: " . $test_mail->ErrorInfo . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Quick Test Form:</h3>";
    echo "<form method='GET'>
        <input type='hidden' name='test_direct' value='1'>
        <label>Test Email Address: </label>
        <input type='email' name='to_email' required>
        <button type='submit'>Send Test Email</button>
    </form>";
    
    exit;
}
?>