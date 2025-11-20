<?php
// clear_email_log.php - Utility to clear the email log file
session_start();

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$log_file = __DIR__ . '/email_sent_log.txt';

if (file_exists($log_file)) {
    unlink($log_file);
    $message = "Email log cleared successfully.";
} else {
    $message = "No email log file found.";
}

// Redirect back to test_email.php with message
header("Location: test_email.php?message=" . urlencode($message));
exit;
?>