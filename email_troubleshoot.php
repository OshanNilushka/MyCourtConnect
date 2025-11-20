<?php
// email_troubleshoot.php - Step by step email troubleshooting
?>
<!DOCTYPE html>
<html>
<head>
    <title>Email Troubleshoot - MyCourtConnect</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .step { background: #f8f9fa; border-left: 4px solid #007bff; padding: 15px; margin: 10px 0; }
        .success { background: #d4edda; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; border-left: 4px solid #dc3545; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; }
        .code { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; margin: 10px 0; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin: 5px; }
        button:hover { background: #0056b3; }
        .test-button { background: #28a745; }
        .test-button:hover { background: #1e7e34; }
    </style>
</head>
<body>

<h1>🔧 Email System Troubleshoot</h1>

<div class="step">
    <h3>📋 Step 1: Check Current Configuration</h3>
    <?php
    $config = include __DIR__ . '/config/email_config.php';
    echo "<strong>Gmail Username:</strong> " . htmlspecialchars($config['smtp']['username']) . "<br>";
    echo "<strong>Password Length:</strong> " . strlen($config['smtp']['password']) . " characters<br>";
    echo "<strong>Current Password:</strong> <code>" . htmlspecialchars($config['smtp']['password']) . "</code><br>";
    
    // Check if password looks like Gmail App Password
    $password = $config['smtp']['password'];
    $hasSpaces = strpos($password, ' ') !== false;
    $correctLength = strlen(str_replace(' ', '', $password)) === 16;
    
    if ($hasSpaces) {
        echo "<div class='error'><strong>❌ Issue Found:</strong> Password contains spaces. Gmail App Passwords should not have spaces in config files.</div>";
    } elseif (!$correctLength) {
        echo "<div class='error'><strong>❌ Issue Found:</strong> Password should be exactly 16 characters (without spaces).</div>";
    } else {
        echo "<div class='success'><strong>✅ Password format looks correct</strong></div>";
    }
    ?>
</div>

<div class="step">
    <h3>🔑 Step 2: Verify App Password Setup</h3>
    <p><strong>Make sure you've done these steps:</strong></p>
    <ol>
        <li>✅ Gmail account has 2-Factor Authentication enabled</li>
        <li>✅ Generated App Password at <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
        <li>✅ Selected "Mail" and "Other (Custom name)"</li>
        <li>✅ Named it "MyCourtConnect"</li>
        <li>✅ Copied the 16-character password correctly</li>
    </ol>
    
    <div class="warning">
        <strong>⚠️ Common Issues:</strong>
        <ul>
            <li>Old app passwords may stop working - try generating a new one</li>
            <li>Make sure you're using the correct Gmail account</li>
            <li>Ensure 2FA is enabled before creating app passwords</li>
        </ul>
    </div>
</div>

<div class="step">
    <h3>🌐 Step 3: Test Network Connectivity</h3>
    <p>Check if your system can reach Gmail's SMTP server:</p>
    <div class="code">
        <strong>Command to test in Command Prompt:</strong><br>
        <code>telnet smtp.gmail.com 587</code>
    </div>
    <p>If this fails, there might be firewall/network issues blocking SMTP.</p>
</div>

<div class="step">
    <h3>🧪 Step 4: Quick Email Test</h3>
    
    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_email'])): ?>
        <div style="background: #e9ecef; padding: 15px; border-radius: 5px; margin: 10px 0;">
            <strong>Testing email...</strong><br>
            <?php
            try {
                require_once __DIR__ . "/classes/EmailService.php";
                $emailService = new EmailService();
                
                $testEmail = trim($_POST['test_email']);
                if (filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
                    echo "Attempting to send to: " . htmlspecialchars($testEmail) . "<br>";
                    
                    $result = $emailService->sendPasswordResetEmail($testEmail, 'test123', 'Test User');
                    
                    if ($result) {
                        echo "<div class='success'><strong>✅ SUCCESS!</strong> Email sent. Check your inbox.</div>";
                    } else {
                        echo "<div class='error'><strong>❌ FAILED!</strong><br>";
                        echo "Error: " . htmlspecialchars($emailService->getLastError()) . "</div>";
                        
                        $error = $emailService->getLastError();
                        if (strpos($error, 'authentication') !== false || strpos($error, 'Username and Password not accepted') !== false) {
                            echo "<div class='warning'>";
                            echo "<strong>🔑 This looks like an authentication issue.</strong><br>";
                            echo "Try these solutions:<br>";
                            echo "1. Generate a completely new App Password<br>";
                            echo "2. Make sure 2FA is enabled on Gmail<br>";
                            echo "3. Double-check the Gmail account email<br>";
                            echo "</div>";
                        }
                    }
                } else {
                    echo "<div class='error'>Invalid email address format</div>";
                }
            } catch (Exception $e) {
                echo "<div class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
            }
            ?>
        </div>
    <?php endif; ?>
    
    <form method="POST">
        <label><strong>Test Email Address:</strong></label><br>
        <input type="email" name="test_email" placeholder="Enter your email to test" 
               style="padding: 8px; width: 300px; margin: 5px 0;" required>
        <br>
        <button type="submit" class="test-button">🧪 Send Test Email</button>
    </form>
</div>

<div class="step">
    <h3>🔄 Step 5: Alternative Solutions</h3>
    
    <h4>Option A: Try New App Password</h4>
    <ol>
        <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
        <li>Delete the existing MyCourtConnect password</li>
        <li>Generate a completely new one</li>
        <li>Update config/email_config.php with the new password (no spaces)</li>
    </ol>
    
    <h4>Option B: Use Different Email Account</h4>
    <p>If the current Gmail account continues to have issues, try:</p>
    <ul>
        <li>Create a new Gmail account specifically for this app</li>
        <li>Enable 2FA and create app password</li>
        <li>Update the username and password in config</li>
    </ul>
    
    <h4>Option C: Use SendGrid (Professional Solution)</h4>
    <div class="code">
        Sign up at https://sendgrid.com (free tier available)<br>
        Get API key and update config to use SendGrid instead of SMTP
    </div>
</div>

<div class="step">
    <h3>🔗 Quick Actions</h3>
    <a href="admin_dashboard.php" style="background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;">👨‍💼 Admin Dashboard</a>
    <a href="quick_fix_email.php" style="background: #ffc107; color: black; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;">🔧 Quick Fix Helper</a>
    <a href="forgot_password.php" style="background: #6c757d; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin: 5px;">🔑 Test Forgot Password</a>
</div>

<div class="step">
    <h3>📞 Immediate Workaround</h3>
    <p>While fixing email, manually notify approved lawyers:</p>
    <div class="code">
        <strong>For: oshannilushka27@gmail.com</strong><br>
        Subject: Your MyCourtConnect Lawyer Account - APPROVED<br><br>
        Dear Lawyer,<br>
        Your account has been approved! Log in at:<br>
        http://localhost/MyCourtConnect/login.php<br><br>
        Best regards,<br>
        MyCourtConnect Team
    </div>
</div>

</body>
</html>