<?php
// test_password_reset_email.php - Test password reset email functionality
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<p>Please <a href='login.php'>login as admin</a> to test email functionality.</p>";
    exit;
}

require_once 'classes/EmailService.php';

echo "<!DOCTYPE html><html><head><title>Password Reset Email Test</title>";
echo "<style>body{font-family:Arial;margin:20px;background:#1a1a2e;color:white;} .success{color:#4CAF50;} .error{color:#f44336;} .info{color:#00bcd4;}</style>";
echo "</head><body>";

echo "<h2>🔑 Password Reset Email Test</h2>";

// Test email configuration
$emailService = new EmailService();
$config = $emailService->checkConfiguration();

echo "<div class='info'>";
echo "<h3>📧 Email Configuration Status:</h3>";
echo "<p><strong>Status:</strong> <span class='" . ($config['status'] === 'success' ? 'success' : 'error') . "'>" . $config['status'] . "</span></p>";
echo "<p><strong>Message:</strong> " . $config['message'] . "</p>";
echo "</div>";

if ($_POST) {
    $test_email = trim($_POST['email'] ?? '');
    
    if (filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
        echo "<h3>🧪 Testing Password Reset Email...</h3>";
        echo "<p class='info'>Sending password reset email to: " . htmlspecialchars($test_email) . "</p>";
        
        $test_token = 'test_token_' . time();
        $result = $emailService->sendPasswordResetEmail($test_email, $test_token, 'Test User');
        
        if ($result) {
            echo "<p class='success'>✅ Password Reset Email Sent Successfully!</p>";
            echo "<p>Check the inbox (and spam folder) at " . htmlspecialchars($test_email) . "</p>";
            echo "<div style='background:#333;padding:15px;margin:10px 0;border-radius:5px;'>";
            echo "<h4>📋 Email Details:</h4>";
            echo "<p><strong>Test Reset Link:</strong><br>";
            echo "<code>http://localhost/MyCourtConnect/reset_password.php?token=" . htmlspecialchars($test_token) . "</code></p>";
            echo "</div>";
        } else {
            echo "<p class='error'>❌ Password Reset Email Failed!</p>";
            echo "<p><strong>Error:</strong> " . $emailService->getLastError() . "</p>";
            
            echo "<div style='background:#333;padding:15px;margin:10px 0;border-radius:5px;'>";
            echo "<h4>🔧 Quick Fixes:</h4>";
            
            $error = $emailService->getLastError();
            if (strpos($error, 'Authentication failed') !== false) {
                echo "<p class='error'>🔑 Gmail App Password Issue!</p>";
                echo "<ol>";
                echo "<li>Go to <a href='https://myaccount.google.com/apppasswords' target='_blank' style='color:#4CAF50;'>Google App Passwords</a></li>";
                echo "<li>Generate new password for 'MyCourtConnect'</li>";
                echo "<li>Update config/email_config.php with new password</li>";
                echo "<li><a href='test_gmail_smtp.php' style='color:#4CAF50;'>Test Gmail SMTP</a></li>";
                echo "</ol>";
            } else {
                echo "<p>1. <a href='test_gmail_smtp.php' style='color:#4CAF50;'>Test Gmail SMTP Configuration</a></p>";
                echo "<p>2. Check config/email_config.php settings</p>";
                echo "<p>3. Verify Gmail App Password is correct</p>";
            }
            echo "</div>";
        }
    } else {
        echo "<p class='error'>❌ Invalid email address!</p>";
    }
} else {
    echo "<h3>📝 Test Password Reset Email Functionality</h3>";
    echo "<p class='info'>This will test if password reset emails are working correctly.</p>";
    
    echo "<form method='POST' style='background:#333;padding:20px;border-radius:8px;margin:20px 0;'>";
    echo "<div style='margin-bottom:15px;'>";
    echo "<label style='display:block;margin-bottom:5px;'>Test Email Address:</label>";
    echo "<input type='email' name='email' placeholder='Enter email to test' required ";
    echo "style='width:300px;padding:8px;border-radius:4px;border:none;background:#555;color:white;'>";
    echo "</div>";
    echo "<button type='submit' style='background:#4CAF50;color:white;padding:10px 20px;border:none;border-radius:5px;cursor:pointer;'>📧 Send Test Reset Email</button>";
    echo "</form>";
}

echo "<hr>";
echo "<h3>🚀 Quick Actions:</h3>";
echo "<p><a href='test_gmail_smtp.php' style='background:#007bff;color:white;padding:8px 16px;text-decoration:none;border-radius:4px;margin:5px;'>Test Gmail SMTP</a></p>";
echo "<p><a href='forgot_password.php' style='background:#6c757d;color:white;padding:8px 16px;text-decoration:none;border-radius:4px;margin:5px;'>Try Forgot Password</a></p>";
echo "<p><a href='admin_dashboard.php' style='background:#28a745;color:white;padding:8px 16px;text-decoration:none;border-radius:4px;margin:5px;'>← Back to Admin</a></p>";

echo "</body></html>";
?>