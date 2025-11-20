<?php
// test_smtp_detailed.php - Detailed SMTP testing with full debug output
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔍 Detailed SMTP Test</h2>";

require_once __DIR__ . "/classes/EmailService.php";

// Load config directly
$config = include __DIR__ . '/config/email_config.php';

echo "<h3>📋 Configuration Check:</h3>";
echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Setting</th><th>Value</th></tr>";
echo "<tr><td>SMTP Host</td><td>" . htmlspecialchars($config['smtp']['host']) . "</td></tr>";
echo "<tr><td>SMTP Port</td><td>" . htmlspecialchars($config['smtp']['port']) . "</td></tr>";
echo "<tr><td>SMTP Username</td><td>" . htmlspecialchars($config['smtp']['username']) . "</td></tr>";
echo "<tr><td>SMTP Password</td><td>" . (strlen($config['smtp']['password']) . " characters") . "</td></tr>";
echo "<tr><td>SMTP Security</td><td>" . htmlspecialchars($config['smtp']['secure']) . "</td></tr>";
echo "<tr><td>Debug Mode</td><td>" . ($config['debug'] ? 'Enabled' : 'Disabled') . "</td></tr>";
echo "</table>";

echo "<h3>🧪 Testing SMTP Connection:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; font-family: monospace; font-size: 12px;'>";

// Enable output buffering to capture debug output
ob_start();

try {
    require_once __DIR__ . "/phpmailer/PHPMailer.php";
    require_once __DIR__ . "/phpmailer/SMTP.php";
    require_once __DIR__ . "/phpmailer/Exception.php";

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    // Enable verbose debug output
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = function($str, $level) {
        echo htmlspecialchars(trim($str)) . "<br>";
    };

    // Server settings
    $mail->isSMTP();
    $mail->Host = $config['smtp']['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp']['username'];
    $mail->Password = $config['smtp']['password'];
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $config['smtp']['port'];

    // Recipients
    $mail->setFrom($config['smtp']['username'], 'MyCourtConnect Test');
    $mail->addAddress('oshannilushka27@gmail.com', 'Test User');

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email - MyCourtConnect SMTP Test';
    $mail->Body = '<h2>SMTP Test Email</h2><p>If you receive this, the SMTP configuration is working correctly!</p>';
    $mail->AltBody = 'SMTP Test Email - If you receive this, the SMTP configuration is working correctly!';

    echo "<strong>🚀 Attempting to send email...</strong><br><br>";
    
    $result = $mail->send();
    
    if ($result) {
        echo "<br><div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>✅ SUCCESS!</strong> Email sent successfully to oshannilushka27@gmail.com";
        echo "</div>";
    }
    
} catch (\PHPMailer\PHPMailer\Exception $e) {
    echo "<br><div style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>❌ PHPMailer Error:</strong><br>";
    echo htmlspecialchars($e->getMessage());
    echo "</div>";
    
    // Provide specific solutions based on error type
    $errorMsg = $e->getMessage();
    if (strpos($errorMsg, 'Username and Password not accepted') !== false || 
        strpos($errorMsg, 'Authentication failed') !== false ||
        strpos($errorMsg, 'BadCredentials') !== false) {
        
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>🔑 Authentication Issue Detected</h4>";
        echo "<p><strong>The Gmail App Password is invalid or expired.</strong></p>";
        echo "<p><strong>Solution Steps:</strong></p>";
        echo "<ol>";
        echo "<li>Go to <a href='https://myaccount.google.com/security' target='_blank'>Google Account Security</a></li>";
        echo "<li>Make sure 2-Step Verification is enabled</li>";
        echo "<li>Go to <a href='https://myaccount.google.com/apppasswords' target='_blank'>App Passwords</a></li>";
        echo "<li>Generate a new App Password for Mail → Other (MyCourtConnect)</li>";
        echo "<li>Copy the 16-character password (remove spaces)</li>";
        echo "<li>Update config/email_config.php with the new password</li>";
        echo "</ol>";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<br><div style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>❌ General Error:</strong><br>";
    echo htmlspecialchars($e->getMessage());
    echo "</div>";
}

$debugOutput = ob_get_clean();
echo $debugOutput;

echo "</div>";

echo "<h3>🔧 Quick Fixes:</h3>";
echo "<div style='background: #e2e3e5; padding: 15px; border-radius: 5px;'>";
echo "<h4>Method 1: Generate New Gmail App Password</h4>";
echo "<ol>";
echo "<li><a href='https://myaccount.google.com/apppasswords' target='_blank'>Visit Google App Passwords</a></li>";
echo "<li>Select 'Mail' and 'Other (Custom name)'</li>";
echo "<li>Enter 'MyCourtConnect' as the name</li>";
echo "<li>Copy the generated 16-character password</li>";
echo "<li>Update the password in config/email_config.php</li>";
echo "</ol>";

echo "<h4>Method 2: Use Different Email Service (Alternative)</h4>";
echo "<p>If Gmail continues to cause issues, consider:</p>";
echo "<ul>";
echo "<li>Using a dedicated business email service</li>";
echo "<li>Setting up SendGrid (free tier available)</li>";
echo "<li>Using a different Gmail account specifically for this app</li>";
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<h3>🔗 Navigation:</h3>";
echo "<p>";
echo "<a href='test_email_actual.php' style='background: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 5px; margin: 5px;'>📧 Test Email Interface</a> ";
echo "<a href='admin_dashboard.php' style='background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 5px; margin: 5px;'>👨‍💼 Admin Dashboard</a> ";
echo "<a href='forgot_password.php' style='background: #6c757d; color: white; padding: 8px 16px; text-decoration: none; border-radius: 5px; margin: 5px;'>🔑 Test Forgot Password</a>";
echo "</p>";
?>