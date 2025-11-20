<?php
// check_gmail_auth.php - Specifically test Gmail SMTP authentication
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Gmail SMTP Authentication Test</h2>";

// Load config
$config = include __DIR__ . '/config/email_config.php';

echo "<h3>Configuration Details:</h3>";
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><td><strong>SMTP Host</strong></td><td>" . htmlspecialchars($config['smtp']['host']) . "</td></tr>";
echo "<tr><td><strong>SMTP Port</strong></td><td>" . htmlspecialchars($config['smtp']['port']) . "</td></tr>";
echo "<tr><td><strong>Username</strong></td><td>" . htmlspecialchars($config['smtp']['username']) . "</td></tr>";
echo "<tr><td><strong>Password</strong></td><td>" . strlen($config['smtp']['password']) . " characters</td></tr>";
echo "<tr><td><strong>Security</strong></td><td>" . htmlspecialchars($config['smtp']['secure']) . "</td></tr>";
echo "<tr><td><strong>Allow Fallback</strong></td><td>" . ($config['allow_mail_fallback'] ? 'Yes' : 'No') . "</td></tr>";
echo "</table>";

echo "<h3>Testing SMTP Connection:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; font-family: monospace; font-size: 12px;'>";

try {
    require_once __DIR__ . "/phpmailer/PHPMailer.php";
    require_once __DIR__ . "/phpmailer/SMTP.php";
    require_once __DIR__ . "/phpmailer/Exception.php";

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

    // Configure SMTP with detailed logging
    $mail->isSMTP();
    $mail->SMTPDebug = 3; // Detailed debug output
    $mail->Debugoutput = 'html';
    $mail->Host = $config['smtp']['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $config['smtp']['username'];
    $mail->Password = $config['smtp']['password'];
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $config['smtp']['port'];
    
    // Set timeouts
    $mail->Timeout = 10;
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    echo "<strong>Attempting SMTP connection...</strong><br><br>";
    
    // Test connection
    if ($mail->smtpConnect()) {
        echo "</div>";
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>✅ SMTP Authentication Successful!</h4>";
        echo "Gmail SMTP connection established successfully.<br>";
        echo "The App Password is working correctly.";
        echo "</div>";
        
        // Close connection
        $mail->smtpClose();
        
    } else {
        echo "</div>";
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<h4>❌ SMTP Connection Failed</h4>";
        echo "Could not establish connection to Gmail SMTP server.";
        echo "</div>";
    }
    
} catch (\PHPMailer\PHPMailer\Exception $e) {
    echo "</div>";
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>❌ PHPMailer Exception</h4>";
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "<br>";
    
    // Provide specific solutions based on error
    $errorMsg = $e->getMessage();
    
    if (strpos($errorMsg, 'Username and Password not accepted') !== false ||
        strpos($errorMsg, 'Authentication failed') !== false ||
        strpos($errorMsg, 'BadCredentials') !== false) {
        
        echo "<h5>🔑 Authentication Problem - Solutions:</h5>";
        echo "<ol>";
        echo "<li><strong>Generate New App Password:</strong>";
        echo "<ul>";
        echo "<li>Go to <a href='https://myaccount.google.com/apppasswords' target='_blank'>Google App Passwords</a></li>";
        echo "<li>Delete existing MyCourtConnect password</li>";
        echo "<li>Create new App Password: Mail → Other (MyCourtConnect)</li>";
        echo "<li>Copy 16-character password (e.g., 'abcd efgh ijkl mnop')</li>";
        echo "</ul></li>";
        echo "<li><strong>Update Config:</strong>";
        echo "<ul>";
        echo "<li>Edit <code>config/email_config.php</code></li>";
        echo "<li>Replace password with: <code>'password' => 'abcdefghijklmnop',</code></li>";
        echo "<li><strong>Important:</strong> Remove ALL spaces from password</li>";
        echo "</ul></li>";
        echo "</ol>";
        
    } elseif (strpos($errorMsg, 'Could not connect') !== false ||
             strpos($errorMsg, 'Connection refused') !== false ||
             strpos($errorMsg, 'timed out') !== false) {
        
        echo "<h5>🌐 Network Connection Problem - Solutions:</h5>";
        echo "<ol>";
        echo "<li><strong>Check Internet Connection</strong></li>";
        echo "<li><strong>Firewall/Antivirus:</strong> Allow outgoing connections on port 587</li>";
        echo "<li><strong>Network:</strong> Try different network (mobile hotspot)</li>";
        echo "<li><strong>ISP Blocking:</strong> Some ISPs block SMTP - contact them</li>";
        echo "</ol>";
        
    } else {
        echo "<h5>🔧 General Solutions:</h5>";
        echo "<ul>";
        echo "<li>Verify Gmail account exists and is accessible</li>";
        echo "<li>Ensure 2-Factor Authentication is enabled</li>";
        echo "<li>Try creating new Gmail account for testing</li>";
        echo "<li>Consider using SendGrid instead of Gmail</li>";
        echo "</ul>";
    }
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "</div>";
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h4>❌ General Error</h4>";
    echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "<h3>Next Steps:</h3>";
echo "<div style='background: #e2e3e5; padding: 15px; border-radius: 5px;'>";

if (!isset($mail) || !$mail->smtpConnect()) {
    echo "<h4>🔧 Recommended Actions:</h4>";
    echo "<ol>";
    echo "<li><strong>Generate Fresh App Password</strong> (most common solution)</li>";
    echo "<li><strong>Test with simple email client</strong> (Thunderbird, Outlook) to verify credentials</li>";
    echo "<li><strong>Try from different network</strong> to rule out ISP/firewall issues</li>";
    echo "<li><strong>Consider SendGrid</strong> as alternative email service</li>";
    echo "</ol>";
} else {
    echo "<h4>✅ SMTP is working! Now test full email:</h4>";
    echo "<p><a href='email_troubleshoot.php' style='background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px;'>🧪 Test Full Email</a></p>";
}

echo "<p><strong>Quick Links:</strong></p>";
echo "<p>";
echo "<a href='admin_dashboard.php' style='background: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>👨‍💼 Admin Dashboard</a>";
echo "<a href='email_troubleshoot.php' style='background: #ffc107; color: black; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;'>🔧 Email Troubleshoot</a>";
echo "</p>";

echo "</div>";
?>