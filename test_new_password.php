<?php
// test_new_password.php - Test the new Gmail App Password
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing Gmail App Password\n";
echo "=========================\n\n";

// Load config
$config = include __DIR__ . '/config/email_config.php';

echo "SMTP Configuration:\n";
echo "Host: " . $config['smtp']['host'] . "\n";
echo "Username: " . $config['smtp']['username'] . "\n";
echo "Password: " . strlen($config['smtp']['password']) . " characters\n";
echo "Port: " . $config['smtp']['port'] . "\n\n";

// Test with PHPMailer directly
try {
    require_once __DIR__ . "/phpmailer/PHPMailer.php";
    require_once __DIR__ . "/phpmailer/SMTP.php";
    require_once __DIR__ . "/phpmailer/Exception.php";

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    // Server settings
    $mail->isSMTP();
    $mail->Host = $config['smtp']['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp']['username'];
    $mail->Password = $config['smtp']['password'];
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $config['smtp']['port'];

    // Enable debug output
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = function($str, $level) {
        echo "DEBUG: " . trim($str) . "\n";
    };

    // Test connection only (don't send email)
    echo "Testing SMTP connection...\n";
    
    // Just test the connection
    $mail->smtpConnect();
    
    if ($mail->smtpConnect()) {
        echo "\n✅ SUCCESS: SMTP connection established!\n";
        echo "Gmail authentication is working.\n\n";
        
        // Now test actual email sending
        $mail->setFrom($config['smtp']['username'], 'MyCourtConnect Test');
        $mail->addAddress('oshannilushka27@gmail.com', 'Test User');
        $mail->Subject = 'Test - MyCourtConnect Email Working';
        $mail->Body = 'This is a test email to confirm MyCourtConnect email system is working!';
        
        echo "Attempting to send test email...\n";
        
        if ($mail->send()) {
            echo "\n✅ EMAIL SENT SUCCESSFULLY!\n";
            echo "Check oshannilushka27@gmail.com inbox.\n";
        } else {
            echo "\n❌ Email sending failed.\n";
        }
        
    } else {
        echo "\n❌ SMTP connection failed.\n";
    }
    
} catch (\PHPMailer\PHPMailer\Exception $e) {
    echo "\n❌ PHPMailer Error: " . $e->getMessage() . "\n";
    
    if (strpos($e->getMessage(), 'Username and Password not accepted') !== false) {
        echo "\n🔑 Authentication failed - the App Password may still be incorrect.\n";
        echo "Try generating a new App Password:\n";
        echo "1. Go to https://myaccount.google.com/apppasswords\n";
        echo "2. Delete old MyCourtConnect password\n";
        echo "3. Create new one\n";
        echo "4. Update config with new password (no spaces)\n";
    }
} catch (Exception $e) {
    echo "\n❌ General Error: " . $e->getMessage() . "\n";
}

echo "\nTest completed.\n";
?>