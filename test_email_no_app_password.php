<?php
/**
 * Test Email Sending Without App Passwords
 * This script tests the new email functionality that doesn't require Gmail App Passwords
 */

require_once __DIR__ . '/classes/EmailService.php';

echo "<h2>Email Test - No App Password Required</h2>";

$emailService = new EmailService();

// Check current configuration
$config = $emailService->checkConfiguration();
echo "<h3>Current Configuration Status:</h3>";
echo "<p><strong>Status:</strong> {$config['status']}</p>";
echo "<p><strong>Message:</strong> {$config['message']}</p>";
echo "<ul>";
foreach ($config['details'] as $detail) {
    echo "<li>$detail</li>";
}
echo "</ul>";

if ($_POST['action'] ?? '' === 'send_test') {
    $testEmail = $_POST['email'] ?? '';
    
    if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
        echo "❌ Please enter a valid email address.";
        echo "</div>";
    } else {
        echo "<h3>Sending Test Email...</h3>";
        
        // Try to send a password reset email (this will use our new fallback methods)
        $result = $emailService->sendPasswordResetEmail($testEmail, 'test-token-' . time(), 'Test User');
        
        if ($result) {
            echo "<div style='color: green; padding: 15px; border: 2px solid green; margin: 10px 0; border-radius: 5px;'>";
            echo "✅ <strong>SUCCESS!</strong> Test email sent to <strong>$testEmail</strong>";
            echo "<br>Check your inbox (and spam folder) for the password reset email.";
            echo "</div>";
        } else {
            echo "<div style='color: red; padding: 15px; border: 2px solid red; margin: 10px 0; border-radius: 5px;'>";
            echo "❌ <strong>Failed to send email.</strong>";
            echo "<br>Error: " . $emailService->getLastError();
            echo "<br><br><strong>Note:</strong> This is normal if no email service is properly configured.";
            echo "<br>The email has been logged to: <code>email_sent_log.txt</code>";
            echo "</div>";
        }
    }
}

echo "<style>
    body { font-family: Arial, sans-serif; max-width: 600px; margin: 20px auto; padding: 20px; }
    .form-group { margin: 15px 0; }
    label { display: block; font-weight: bold; margin-bottom: 5px; }
    input[type='email'] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 3px; }
    button { background: #007cba; color: white; padding: 12px 24px; border: none; border-radius: 3px; cursor: pointer; font-size: 16px; }
    button:hover { background: #005a87; }
    .info { background: #e7f3ff; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #007cba; }
</style>";

echo "<div class='info'>";
echo "<h4>📧 How This Works:</h4>";
echo "<ol>";
echo "<li><strong>No Gmail App Password Required:</strong> This system tries alternative methods first</li>";
echo "<li><strong>PHP mail() Fallback:</strong> Uses PHP's built-in mail function as backup</li>";
echo "<li><strong>Logging Fallback:</strong> If all methods fail, emails are logged to a file</li>";
echo "<li><strong>Alternative SMTP:</strong> You can configure services like Mailgun or SendinBlue</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🧪 Send Test Email</h3>";
echo "<form method='POST'>";
echo "<input type='hidden' name='action' value='send_test'>";
echo "<div class='form-group'>";
echo "<label for='email'>Your Email Address:</label>";
echo "<input type='email' name='email' id='email' placeholder='your-email@example.com' required>";
echo "</div>";
echo "<button type='submit'>Send Test Email</button>";
echo "</form>";

echo "<hr>";
echo "<h3>📝 Email Logs</h3>";
echo "<p>If emails can't be sent, they're logged here:</p>";

$logFile = __DIR__ . '/email_sent_log.txt';
if (file_exists($logFile)) {
    $logContent = file_get_contents($logFile);
    if (!empty($logContent)) {
        echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px; max-height: 300px; overflow-y: auto;'>";
        echo htmlspecialchars($logContent);
        echo "</pre>";
    } else {
        echo "<p><em>Log file is empty.</em></p>";
    }
} else {
    echo "<p><em>No log file found yet.</em></p>";
}

echo "<hr>";
echo "<h3>⚙️ Configuration Options</h3>";
echo "<ul>";
echo "<li><a href='setup_email.php'>🔧 Configure Alternative Email Services</a> - Set up Mailgun, SendinBlue, etc.</li>";
echo "<li><strong>Current Method:</strong> PHP mail() fallback is enabled</li>";
echo "<li><strong>Log Location:</strong> <code>email_sent_log.txt</code></li>";
echo "</ul>";

echo "<div class='info'>";
echo "<h4>💡 Tips:</h4>";
echo "<ul>";
echo "<li>PHP mail() works immediately but may go to spam</li>";
echo "<li>For production, configure a proper email service via setup_email.php</li>";
echo "<li>Check the email_sent_log.txt file if emails don't arrive</li>";
echo "<li>Password reset links in logs can be used manually</li>";
echo "</ul>";
echo "</div>";
?>