<?php
// test_app_password.php - Simple Gmail App Password Test
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

echo "<!DOCTYPE html><html><head><title>Gmail App Password Test</title>";
echo "<style>
body{font-family:Arial;margin:20px;background:#1a1a2e;color:white;} 
.success{color:#4CAF50;} .error{color:#f44336;} .info{color:#00bcd4;} 
.box{background:#16213e;padding:20px;border-radius:8px;margin:15px 0;border:1px solid #0f3460;}
pre{background:#0f3460;padding:10px;border-radius:5px;overflow-x:auto;}
.btn{background:#007bff;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;}
</style>";
echo "</head><body>";

echo "<h2>📧 Gmail App Password Test</h2>";

$config = include 'config/email_config.php';

echo "<div class='box'>";
echo "<h3>Current Configuration:</h3>";
echo "<p><strong>Gmail:</strong> " . $config['smtp']['username'] . "</p>";
echo "<p><strong>Password:</strong> " . substr($config['smtp']['password'], 0, 4) . " " . substr($config['smtp']['password'], 5, 4) . " **** ****</p>";
echo "<p><strong>SendGrid:</strong> " . ($config['use_sendgrid_api'] ? 'Enabled' : 'Disabled') . "</p>";
echo "</div>";

if ($_POST && isset($_POST['test_email'])) {
    echo "<div class='box'>";
    echo "<h3>🧪 Testing Gmail SMTP...</h3>";
    
    try {
        require_once 'phpmailer/PHPMailer.php';
        require_once 'phpmailer/SMTP.php';
        require_once 'phpmailer/Exception.php';

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        
        // Gmail SMTP settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp']['username'];
        $mail->Password = $config['smtp']['password'];
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPDebug = 0; // No debug for clean output
        
        // Simple connection test
        echo "<p class='info'>Testing connection to Gmail SMTP...</p>";
        if ($mail->smtpConnect()) {
            echo "<p class='success'>✅ Connection: SUCCESS</p>";
            
            // Send test email
            echo "<p class='info'>Sending test email...</p>";
            $mail->setFrom($config['smtp']['username'], 'MyCourtConnect Test');
            $mail->addAddress('iit22033@std.uwu.ac.lk', 'Test Recipient');
            $mail->isHTML(true);
            $mail->Subject = 'Gmail App Password Test - ' . date('H:i:s');
            $mail->Body = '
                <div style="font-family:Arial;padding:20px;">
                    <h2 style="color:#4CAF50;">✅ Gmail App Password Working!</h2>
                    <p>This test email confirms your Gmail App Password is configured correctly.</p>
                    <p><strong>Test time:</strong> ' . date('Y-m-d H:i:s') . '</p>
                    <p>Your lawyer approval emails should now work properly.</p>
                    <hr>
                    <small>MyCourtConnect Email System</small>
                </div>
            ';
            
            $mail->send();
            echo "<p class='success'>✅ Email sent successfully!</p>";
            echo "<p>Check inbox and spam folder at iit22033@std.uwu.ac.lk</p>";
            
            $mail->smtpClose();
            
        } else {
            echo "<p class='error'>❌ Connection failed</p>";
        }
        
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        
        $error = $e->getMessage();
        if (strpos($error, 'Authentication failed') !== false || strpos($error, 'Username and Password not accepted') !== false) {
            echo "<div style='background:#2d1b1b;padding:15px;border-radius:5px;margin:10px 0;border-left:4px solid #f44336;'>";
            echo "<h4>🔑 Gmail App Password Issue</h4>";
            echo "<p>The App Password is incorrect or expired.</p>";
            echo "<h5>Steps to fix:</h5>";
            echo "<ol>";
            echo "<li>Go to <a href='https://myaccount.google.com/apppasswords' target='_blank' style='color:#4CAF50;'>Google App Passwords</a></li>";
            echo "<li>Make sure 2-Step Verification is enabled</li>";
            echo "<li>Delete old MyCourtConnect app password if exists</li>";
            echo "<li>Generate NEW app password for 'MyCourtConnect'</li>";
            echo "<li>Update config/email_config.php with new password</li>";
            echo "</ol>";
            echo "</div>";
        }
    }
    echo "</div>";
    
    // Test with MyCourtConnect EmailService
    echo "<div class='box'>";
    echo "<h3>🔧 Testing MyCourtConnect Email System...</h3>";
    
    try {
        require_once 'classes/EmailService.php';
        $emailService = new EmailService();
        
        echo "<p class='info'>Testing lawyer approval email...</p>";
        $result = $emailService->sendApprovalEmail('iit22033@std.uwu.ac.lk', 'Test Lawyer', true);
        
        if ($result) {
            echo "<p class='success'>✅ MyCourtConnect Email System: Working!</p>";
        } else {
            echo "<p class='error'>❌ MyCourtConnect Email System: Failed</p>";
            echo "<p>Error: " . htmlspecialchars($emailService->getLastError()) . "</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ EmailService Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    echo "</div>";
    
} else {
    echo "<div class='box'>";
    echo "<h3>📤 Ready to Test</h3>";
    echo "<p>Click the button below to test your Gmail App Password configuration:</p>";
    echo "<form method='post'>";
    echo "<button type='submit' name='test_email' value='1' style='background:#4CAF50;color:white;padding:15px 30px;border:none;border-radius:5px;font-size:16px;cursor:pointer;'>";
    echo "🧪 Test Gmail App Password";
    echo "</button>";
    echo "</form>";
    echo "</div>";
}

echo "<hr>";
echo "<p><a href='admin_lawyers.php' class='btn'>← Back to Admin Dashboard</a></p>";
echo "</body></html>";
?>