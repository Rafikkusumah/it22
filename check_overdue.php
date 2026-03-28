<?php
// check_overdue.php - Run this daily at 9 AM using Windows Task Scheduler
require_once 'config.php';
require_once 'send_notification.php';

$db = getDB();

// Get all overdue loans
$stmt = $db->prepare("
    SELECT l.id 
    FROM loans l 
    WHERE l.status = 'Approved' 
    AND l.expected_return_date < CURDATE()
    AND l.actual_return_date IS NULL
");
$stmt->execute();
$overdue_loans = $stmt->fetchAll();

foreach ($overdue_loans as $loan) {
    sendReminderEmail($loan['id']);
    sleep(1); // Small delay between emails
}

// Log execution
file_put_contents('cron_log.txt', date('Y-m-d H:i:s') . " - Sent reminders for " . count($overdue_loans) . " loans\n", FILE_APPEND);
?>