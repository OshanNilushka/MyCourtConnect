<?php
// email_debug.php - Comprehensive email diagnosis
require_once 'classes/EmailService.php';

echo "<!DOCTYPE html><html><head><title>Email Debug</title>";
echo "<style>body{font-family:Arial;margin:20px;} .success{color:green;} .error{color:red;} .info{color:blue;} pre{background:#f5f5f5;padding:10px;}</style>";
echo "</head><body>";

echo "<h2>🔍 Email System Diagnosis</h2>";

$email = new EmailService();

// 1. Check Configuration
echo "<h3>1. Configuration Check</h3>";
$config = $email->checkConfiguration();
echo "<p><strong>Status:</strong> <span class='" . ($config['status'] === 'success' ? 'success' : 'error') . "'>" . $config['status'] . "</span></p>";
echo "<p><strong>Message:</strong> " . $config['message'] . "</p>";
echo "<h4>Details:</h4><ul>";
foreach($config['details'] as $detail) {
    echo "<li>" . htmlspecialchars($detail) . "</li>";
}
echo "</ul>";

// 2. Test PHPMailer directly
echo "<hr><h3>2. Testing SMTP Connection</h3>";
try {
    require_once __DIR__ . '/phpmailer/PHPMailer.php';
    require_once __DIR__ . '/phpmailer/SMTP.php';
    require_once __DIR__ . '/phpmailer/Exception.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'mycourtconnect@gmail.com';
    $mail->Password = 'qpnt uodg uueu bhif';
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->SMTPDebug = 0;

    // Test connection without sending
    if ($mail->smtpConnect()) {
        echo "<p class='success'>✅ SMTP Connection: SUCCESS</p>";
        $mail->smtpClose();
    } else {
        echo "<p class='error'>❌ SMTP Connection: FAILED</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ SMTP Connection Error: " . $e->getMessage() . "</p>";
}

// 3. Test actual email sending
echo "<hr><h3>3. Testing Email Sending</h3>";
echo "<p class='info'>Attempting to send test email to oshannilushka27@gmail.com...</p>";

ob_start(); // Capture any debug output
$result = $email->sendApprovalEmail('oshannilushka27@gmail.com', 'Test User', true);
$debugOutput = ob_get_clean();

if ($result) {
    echo "<p class='success'>✅ Email Result: SUCCESS (Email should be in inbox)</p>";
} else {
    echo "<p class='error'>❌ Email Result: FAILED</p>";
    echo "<p><strong>Error:</strong> " . $email->getLastError() . "</p>";
}

// 4. Show debug output if any
if ($debugOutput) {
    echo "<h4>Debug Output:</h4><pre>" . htmlspecialchars($debugOutput) . "</pre>";
}

// 5. Check email log
echo "<hr><h3>4. Recent Email Log</h3>";
$logFile = __DIR__ . '/email_sent_log.txt';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    $logLines = array_slice(explode("\n", $logContent), -15); // Last 15 lines
    echo "<pre>" . htmlspecialchars(implode("\n", $logLines)) . "</pre>";
} else {
    echo "<p class='info'>No email log file found.</p>";
}

echo "</body></html>";
?>