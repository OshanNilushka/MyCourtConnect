<?php
// test_email_actual.php - Test actual email sending
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $testEmail = trim($_POST['email'] ?? '');
    
    if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        require_once __DIR__ . "/classes/EmailService.php";
        
        echo "<h3>Testing email send to: " . htmlspecialchars($testEmail) . "</h3>";
        echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0; font-family: monospace; font-size: 12px;'>";
        echo "Attempting to send email...<br>";
        
        $emailService = new EmailService();
        
        // Test password reset email
        $testToken = "test_token_" . time() . "_" . bin2hex(random_bytes(8));
        $result = $emailService->sendPasswordResetEmail($testEmail, $testToken, "Test User");
        
        echo "</div>";
        
        if ($result) {
            echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<strong>✅ SUCCESS!</strong><br>";
            echo "Password reset email sent successfully!<br>";
            echo "Check your inbox and spam folder for the email.";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<strong>❌ FAILED!</strong><br>";
            echo "<strong>Error:</strong> " . htmlspecialchars($emailService->getLastError());
            echo "</div>";
        }
        
        echo "<hr>";
        echo "<p><strong>Test Reset URL:</strong><br>";
        echo "<a href='reset_password.php?token=" . urlencode($testToken) . "' target='_blank'>";
        echo "http://localhost/MyCourtConnect/reset_password.php?token=" . htmlspecialchars($testToken);
        echo "</a></p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Email Test - MyCourtConnect</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 16px; }
        .btn { padding: 12px 24px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #0056b3; }
        .alert { padding: 15px; border-radius: 5px; margin: 10px 0; }
        .alert-info { background: #d1ecf1; border-left: 4px solid #17a2b8; }
        .alert-warning { background: #fff3cd; border-left: 4px solid #ffc107; }
    </style>
</head>
<body>
    <h2>🧪 Test Email Sending</h2>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-warning">
            <strong>⚠️ Error:</strong> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    
    <div class="alert alert-info">
        <strong>📧 Email Test Instructions:</strong><br>
        1. Enter your email address below<br>
        2. Click "Send Test Password Reset Email"<br>
        3. Check your inbox and spam folder<br>
        4. Click the reset link in the email to test the full flow
    </div>
    
    <form method="POST">
        <div class="form-group">
            <label for="email"><strong>Your Email Address:</strong></label>
            <input type="email" name="email" id="email" class="form-control" 
                   placeholder="Enter your email to receive test password reset email" 
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        
        <button type="submit" class="btn">📤 Send Test Password Reset Email</button>
    </form>
    
    <hr style="margin: 30px 0;">
    
    <h3>📋 Current Configuration Status:</h3>
    <?php
    require_once __DIR__ . "/classes/EmailService.php";
    $emailService = new EmailService();
    $configCheck = $emailService->checkConfiguration();
    
    if ($configCheck['status'] === 'success') {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px;'>";
        echo "<strong>✅ Configuration Status:</strong> " . $configCheck['message'] . "<br>";
        foreach ($configCheck['details'] as $detail) {
            echo "• " . htmlspecialchars($detail) . "<br>";
        }
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px;'>";
        echo "<strong>❌ Configuration Issue:</strong> " . $configCheck['message'] . "<br>";
        foreach ($configCheck['details'] as $detail) {
            echo "• " . htmlspecialchars($detail) . "<br>";
        }
        echo "</div>";
    }
    ?>
    
    <hr style="margin: 30px 0;">
    
    <h3>🔗 Quick Links:</h3>
    <p>
        <a href="forgot_password.php">🔑 Test Forgot Password Page</a> |
        <a href="login.php">🔐 Go to Login</a> |
        <a href="admin_dashboard.php">👨‍💼 Admin Dashboard</a>
    </p>
</body>
</html>