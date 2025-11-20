<?php
// test_phpmailer_fix.php - Quick test to verify PHPMailer is working
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>PHPMailer Test</h2>";

try {
    echo "Testing PHPMailer includes...<br>";
    
    require_once __DIR__ . "/phpmailer/PHPMailer.php";
    echo "✅ PHPMailer.php loaded successfully<br>";
    
    require_once __DIR__ . "/phpmailer/SMTP.php";
    echo "✅ SMTP.php loaded successfully<br>";
    
    require_once __DIR__ . "/phpmailer/Exception.php";
    echo "✅ Exception.php loaded successfully<br>";
    
    // Test PHPMailer instantiation
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    echo "✅ PHPMailer object created successfully<br>";
    
    echo "<hr>";
    echo "Testing EmailService class...<br>";
    
    require_once __DIR__ . "/classes/EmailService.php";
    echo "✅ EmailService class loaded successfully<br>";
    
    $emailService = new EmailService();
    echo "✅ EmailService object created successfully<br>";
    
    $configCheck = $emailService->checkConfiguration();
    echo "<strong>Configuration Status:</strong> " . $configCheck['status'] . "<br>";
    echo "<strong>Message:</strong> " . $configCheck['message'] . "<br>";
    
    if ($configCheck['status'] === 'error') {
        echo "<div style='background: #ffe6e6; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "⚠️ <strong>Email Configuration Issue:</strong><br>";
        foreach ($configCheck['details'] as $detail) {
            echo "• " . htmlspecialchars($detail) . "<br>";
        }
        echo "</div>";
        
        echo "<div style='background: #e6f3ff; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>To Fix:</strong><br>";
        echo "1. Go to <a href='https://myaccount.google.com/apppasswords' target='_blank'>Google App Passwords</a><br>";
        echo "2. Generate new app password for Mail → Other (MyCourtConnect)<br>";
        echo "3. Update config/email_config.php with the new 16-character password<br>";
        echo "</div>";
    } else {
        echo "<div style='background: #e6ffe6; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ <strong>Email configuration looks good!</strong><br>";
        echo "You can now test the forgot password functionality.";
        echo "</div>";
    }
    
    echo "<hr>";
    echo "<h3>Next Steps:</h3>";
    echo "<ul>";
    echo "<li><a href='forgot_password.php'>Test Forgot Password Page</a></li>";
    echo "<li><a href='login.php'>Go to Login Page</a></li>";
    echo "<li><a href='admin_dashboard.php'>Go to Admin Dashboard</a></li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<div style='background: #ffe6e6; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ <strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<strong>File:</strong> " . htmlspecialchars($e->getFile()) . "<br>";
    echo "<strong>Line:</strong> " . $e->getLine() . "<br>";
    echo "</div>";
}
?>