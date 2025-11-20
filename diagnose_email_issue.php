<?php
// diagnose_email_issue.php - Quick diagnosis of email sending problems
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Email Diagnosis - MyCourtConnect</title>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body>";

echo "<div class='container mt-4'>";
echo "<div class='row justify-content-center'>";
echo "<div class='col-md-10'>";

echo "<div class='card'>";
echo "<div class='card-header bg-danger text-white'>";
echo "<h3 class='mb-0'>🚨 Email Not Sending - Diagnosis</h3>";
echo "</div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-warning'>";
echo "<h5>🔍 Diagnosing Email Issues...</h5>";
echo "</div>";

// Step 1: Check configuration
echo "<h5>📋 Step 1: Configuration Check</h5>";
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; font-family: monospace; font-size: 12px;'>";

$config = include __DIR__ . '/config/email_config.php';

echo "<strong>Email Configuration Status:</strong><br>";
echo "SendGrid API Enabled: " . ($config['use_sendgrid_api'] ? 'YES' : 'NO') . "<br>";
echo "SendGrid API Key: " . (empty($config['sendgrid']['api_key']) ? 'NOT SET' : 
    (strpos($config['sendgrid']['api_key'], 'your-sendgrid-api-key-here') !== false ? 'PLACEHOLDER' : 'CONFIGURED')) . "<br>";
echo "SMTP Username: " . ($config['smtp']['username'] ?? 'NOT SET') . "<br>";
echo "SMTP Password: " . (empty($config['smtp']['password']) ? 'NOT SET' : 'SET (' . strlen($config['smtp']['password']) . ' chars)') . "<br>";
echo "Mail Fallback: " . ($config['allow_mail_fallback'] ? 'ENABLED' : 'DISABLED') . "<br>";
echo "Email Timeout: " . ($config['email_timeout'] ?? '30') . " seconds<br>";

echo "</div>";

// Step 2: Test EmailService loading
echo "<h5 class='mt-4'>📦 Step 2: EmailService Loading</h5>";
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; font-family: monospace; font-size: 12px;'>";

try {
    require_once __DIR__ . '/classes/EmailService.php';
    echo "✅ EmailService class loaded successfully<br>";
    
    $emailService = new EmailService();
    echo "✅ EmailService instance created<br>";
    
    // Check configuration
    $configCheck = $emailService->checkConfiguration();
    echo "Configuration Status: " . $configCheck['status'] . "<br>";
    echo "Message: " . $configCheck['message'] . "<br>";
    
    if (!empty($configCheck['details'])) {
        foreach ($configCheck['details'] as $detail) {
            echo "- " . $detail . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error loading EmailService: " . $e->getMessage() . "<br>";
}

echo "</div>";

// Step 3: Test actual email sending
if (isset($_POST['test_email'])) {
    
    echo "<h5 class='mt-4'>📧 Step 3: Email Sending Test</h5>";
    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; font-family: monospace; font-size: 12px;'>";
    
    $testEmail = $_POST['email'] ?? 'test@example.com';
    
    echo "Testing email to: $testEmail<br>";
    echo "Starting test at: " . date('H:i:s') . "<br><br>";
    
    $startTime = microtime(true);
    
    try {
        $result = $emailService->sendPasswordResetEmail($testEmail, 'test-token-' . time(), 'Test User');
        
        $endTime = microtime(true);
        $elapsed = round($endTime - $startTime, 2);
        
        if ($result) {
            echo "✅ <strong style='color: green;'>EMAIL SENT SUCCESSFULLY!</strong><br>";
            echo "Time taken: {$elapsed} seconds<br>";
        } else {
            echo "❌ <strong style='color: red;'>EMAIL FAILED</strong><br>";
            echo "Time taken: {$elapsed} seconds<br>";
            echo "Error: " . $emailService->getLastError() . "<br>";
        }
        
    } catch (Exception $e) {
        $endTime = microtime(true);
        $elapsed = round($endTime - $startTime, 2);
        echo "❌ <strong style='color: red;'>EXCEPTION OCCURRED</strong><br>";
        echo "Error: " . $e->getMessage() . "<br>";
        echo "Time taken: {$elapsed} seconds<br>";
    }
    
    echo "</div>";
    
    // Step 4: Provide solutions based on results
    echo "<h5 class='mt-4'>💡 Step 4: Solutions</h5>";
    
    if (!$result) {
        $error = $emailService->getLastError();
        
        echo "<div class='alert alert-danger'>";
        echo "<h6>❌ Email Failed - Here's How to Fix It:</h6>";
        
        if (strpos($error, 'SendGrid') !== false) {
            echo "<h6>🔧 SendGrid Issue:</h6>";
            echo "<ol>";
            echo "<li><strong>Get SendGrid API Key:</strong> <a href='https://app.sendgrid.com/settings/api_keys' target='_blank'>SendGrid API Keys</a></li>";
            echo "<li><strong>Update Config:</strong> Replace 'SG.your-sendgrid-api-key-here' with real API key</li>";
            echo "<li><strong>Enable SendGrid:</strong> Set 'use_sendgrid_api' => true</li>";
            echo "</ol>";
            
        } elseif (strpos($error, 'SMTP') !== false || strpos($error, 'authentication') !== false) {
            echo "<h6>🔧 Gmail SMTP Issue:</h6>";
            echo "<ol>";
            echo "<li><strong>Generate New App Password:</strong> <a href='https://myaccount.google.com/apppasswords' target='_blank'>Google App Passwords</a></li>";
            echo "<li><strong>Update Password:</strong> Replace current password with new 16-character code</li>";
            echo "<li><strong>Remove Spaces:</strong> Ensure no spaces in the password</li>";
            echo "</ol>";
            
        } else {
            echo "<h6>🔧 General Solutions:</h6>";
            echo "<ol>";
            echo "<li><strong>Try SendGrid:</strong> Most reliable option</li>";
            echo "<li><strong>Check Network:</strong> Try from different WiFi/network</li>";
            echo "<li><strong>Use Logging Workaround:</strong> For immediate testing</li>";
            echo "</ol>";
        }
        
        echo "</div>";
        
    } else {
        echo "<div class='alert alert-success'>";
        echo "<h6>✅ Email Working!</h6>";
        echo "<p>Your email system is functioning correctly.</p>";
        echo "</div>";
    }
}

if (!isset($_POST['test_email'])) {
    echo "<h5 class='mt-4'>🧪 Step 3: Test Email Sending</h5>";
    
    echo "<form method='post'>";
    echo "<div class='mb-3'>";
    echo "<label class='form-label'>Test Email Address:</label>";
    echo "<input type='email' name='email' class='form-control' value='test@example.com' required>";
    echo "</div>";
    echo "<button type='submit' name='test_email' class='btn btn-primary'>";
    echo "🧪 Test Email Sending";
    echo "</button>";
    echo "</form>";
}

echo "<hr class='my-4'>";

echo "<h5>🚀 Quick Fix Options:</h5>";
echo "<div class='row'>";

// SendGrid Setup
echo "<div class='col-md-4'>";
echo "<div class='card h-100'>";
echo "<div class='card-header bg-success text-white'>";
echo "<h6>🚀 SendGrid (Recommended)</h6>";
echo "</div>";
echo "<div class='card-body'>";
echo "<ul class='small'>";
echo "<li>100% reliable delivery</li>";
echo "<li>No firewall issues</li>";
echo "<li>Free 100 emails/day</li>";
echo "<li>5-minute setup</li>";
echo "</ul>";
echo "<a href='setup_sendgrid.php' class='btn btn-success w-100'>Setup SendGrid</a>";
echo "</div></div></div>";

// Logging Workaround
echo "<div class='col-md-4'>";
echo "<div class='card h-100'>";
echo "<div class='card-header bg-warning text-dark'>";
echo "<h6>📝 Logging Solution</h6>";
echo "</div>";
echo "<div class='card-body'>";
echo "<ul class='small'>";
echo "<li>Immediate testing</li>";
echo "<li>Log reset links to file</li>";
echo "<li>No email dependencies</li>";
echo "<li>2-minute setup</li>";
echo "</ul>";
echo "<a href='email_workaround.php' class='btn btn-warning w-100'>Use Logging</a>";
echo "</div></div></div>";

// XAMPP Mail Fix
echo "<div class='col-md-4'>";
echo "<div class='card h-100'>";
echo "<div class='card-header bg-info text-white'>";
echo "<h6>⚙️ XAMPP Mail</h6>";
echo "</div>";
echo "<div class='card-body'>";
echo "<ul class='small'>";
echo "<li>Configure sendmail.ini</li>";
echo "<li>Use PHP mail() function</li>";
echo "<li>Requires restart</li>";
echo "<li>Local solution</li>";
echo "</ul>";
echo "<a href='fix_xampp_mail.php' class='btn btn-info w-100'>Configure XAMPP</a>";
echo "</div></div></div>";

echo "</div>";

echo "</div>"; // card-body
echo "</div>"; // card

echo "<div class='text-center mt-3'>";
echo "<a href='admin_dashboard.php' class='btn btn-outline-secondary me-2'>← Admin Dashboard</a>";
echo "<a href='forgot_password.php' class='btn btn-outline-primary'>🔑 Test Password Reset</a>";
echo "</div>";

echo "</div>"; // col
echo "</div>"; // row
echo "</div>"; // container

echo "</body></html>";
?>