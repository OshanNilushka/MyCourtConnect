<?php
// simple_gmail_test.php - Simple Gmail App Password Test
echo "<!DOCTYPE html><html><head><title>Simple Gmail Test</title>";
echo "<style>body{font-family:Arial;margin:20px;background:#f0f0f0;} .success{color:green;font-weight:bold;} .error{color:red;font-weight:bold;} .box{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}</style>";
echo "</head><body>";

echo "<h2>📧 Simple Gmail App Password Test</h2>";

// Load configuration
$config = include 'config/email_config.php';

echo "<div class='box'>";
echo "<h3>Current Gmail Configuration:</h3>";
echo "<p><strong>Host:</strong> " . $config['smtp']['host'] . "</p>";
echo "<p><strong>Username:</strong> " . $config['smtp']['username'] . "</p>";
echo "<p><strong>Password:</strong> " . str_repeat('*', 12) . " (Hidden for security)</p>";
echo "<p><strong>Port:</strong> " . $config['smtp']['port'] . "</p>";
echo "</div>";

// Test Gmail SMTP
echo "<div class='box'>";
echo "<h3>Testing Gmail SMTP Connection...</h3>";

try {
    require_once 'phpmailer/PHPMailer.php';
    require_once 'phpmailer/SMTP.php';
    require_once 'phpmailer/Exception.php';

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    // Simple Gmail SMTP setup
    $mail->isSMTP();
    $mail->Host = $config['smtp']['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp']['username'];
    $mail->Password = $config['smtp']['password'];
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $config['smtp']['port'];
    $mail->SMTPDebug = 0; // No debug output
    
    // Test connection only
    if ($mail->smtpConnect()) {
        echo "<p class='success'>✅ Gmail SMTP Connection: SUCCESS!</p>";
        echo "<p>Your Gmail App Password is working correctly.</p>";
        
        // Test sending actual email
        echo "<h4>Sending test email to iit22033@std.uwu.ac.lk...</h4>";
        
        $mail->setFrom($config['smtp']['username'], 'MyCourtConnect');
        $mail->addAddress('iit22033@std.uwu.ac.lk', 'Test User');
        $mail->isHTML(true);
        $mail->Subject = 'MyCourtConnect Email Test - ' . date('H:i:s');
        $mail->Body = '
            <h2>✅ Email System Working!</h2>
            <p>This test email confirms that Gmail SMTP is working correctly with your App Password.</p>
            <p><strong>Sent:</strong> ' . date('Y-m-d H:i:s') . '</p>
            <p>Your lawyer approval emails should now work properly.</p>
        ';
        
        $mail->send();
        echo "<p class='success'>✅ TEST EMAIL SENT SUCCESSFULLY!</p>";
        echo "<p>Check inbox and spam folder at iit22033@std.uwu.ac.lk</p>";
        
        $mail->smtpClose();
        
        echo "<div style='background:#d4edda;padding:15px;border-radius:5px;margin:10px 0;'>";
        echo "<h4>🎉 Email System Fixed!</h4>";
        echo "<p>Your Gmail App Password is working. Now try approving a lawyer again - the email should be sent successfully.</p>";
        echo "</div>";
        
    } else {
        echo "<p class='error'>❌ Gmail SMTP Connection: FAILED</p>";
        echo "<p>Cannot connect to Gmail SMTP server.</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Gmail SMTP Error: " . $e->getMessage() . "</p>";
    
    $errorMsg = $e->getMessage();
    echo "<div style='background:#f8d7da;padding:15px;border-radius:5px;margin:10px 0;'>";
    
    if (strpos($errorMsg, 'Authentication failed') !== false || 
        strpos($errorMsg, 'Username and Password not accepted') !== false) {
        echo "<h4>🔑 Gmail App Password Problem</h4>";
        echo "<p>Your Gmail App Password is incorrect or expired.</p>";
        echo "<h5>How to fix:</h5>";
        echo "<ol>";
        echo "<li>Go to <a href='https://myaccount.google.com/apppasswords' target='_blank'>Google App Passwords</a></li>";
        echo "<li>Make sure 2-Step Verification is ON</li>";
        echo "<li>Generate NEW App Password for 'MyCourtConnect'</li>";
        echo "<li>Replace the password in config/email_config.php</li>";
        echo "<li>Test again</li>";
        echo "</ol>";
    } elseif (strpos($errorMsg, 'Could not connect') !== false) {
        echo "<h4>🌐 Connection Problem</h4>";
        echo "<p>Cannot connect to Gmail servers. Check your internet connection.</p>";
    }
    echo "</div>";
}

echo "</div>";

// Test with EmailService class
echo "<div class='box'>";
echo "<h3>Testing MyCourtConnect Email System...</h3>";

try {
    require_once 'classes/EmailService.php';
    $emailService = new EmailService();
    
    echo "<p>Testing approval email send...</p>";
    $result = $emailService->sendApprovalEmail('iit22033@std.uwu.ac.lk', 'Test Lawyer', true);
    
    if ($result) {
        echo "<p class='success'>✅ MyCourtConnect Email System: SUCCESS!</p>";
        echo "<p>Lawyer approval emails will now work correctly.</p>";
    } else {
        echo "<p class='error'>❌ MyCourtConnect Email System: FAILED</p>";
        echo "<p>Error: " . $emailService->getLastError() . "</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ EmailService Error: " . $e->getMessage() . "</p>";
}

echo "</div>";

echo "<hr>";
echo "<p><a href='admin_lawyers.php' style='background:#007bff;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>← Back to Admin</a></p>";
echo "</body></html>";
?>