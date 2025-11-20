<?php
// test_email_speed.php - Test the improved email system speed
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Email Speed Test - MyCourtConnect</title>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body>";

echo "<div class='container mt-4'>";
echo "<div class='row justify-content-center'>";
echo "<div class='col-md-8'>";

echo "<div class='card'>";
echo "<div class='card-header bg-primary text-white'>";
echo "<h3 class='mb-0'>⚡ Email Speed Test</h3>";
echo "</div>";
echo "<div class='card-body'>";

if (isset($_POST['test_email'])) {
    
    echo "<div class='alert alert-info'>";
    echo "<h5>🧪 Testing Email Speed...</h5>";
    echo "</div>";
    
    $testEmail = $_POST['test_email'] ?? 'test@example.com';
    
    // Load EmailService and test
    require_once __DIR__ . '/classes/EmailService.php';
    
    $emailService = new EmailService();
    
    // Test email speed
    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; font-family: monospace;'>";
    
    $startTime = microtime(true);
    echo "<strong>Testing email to: " . htmlspecialchars($testEmail) . "</strong><br><br>";
    
    echo "⏱️ Starting email test at " . date('H:i:s') . "<br>";
    
    // Test the email sending
    $success = $emailService->sendPasswordResetEmail($testEmail, 'test-token-12345', 'Test User');
    
    $endTime = microtime(true);
    $elapsed = round($endTime - $startTime, 2);
    
    echo "⏱️ Email test completed at " . date('H:i:s') . "<br>";
    echo "<strong>Total time: {$elapsed} seconds</strong><br><br>";
    
    if ($success) {
        echo "✅ <strong style='color: green;'>EMAIL SENT SUCCESSFULLY!</strong><br>";
        
        if ($elapsed < 2) {
            echo "🚀 <strong style='color: green;'>EXCELLENT SPEED</strong> - Under 2 seconds<br>";
        } elseif ($elapsed < 5) {
            echo "⚡ <strong style='color: orange;'>GOOD SPEED</strong> - Under 5 seconds<br>";
        } else {
            echo "🐌 <strong style='color: red;'>SLOW</strong> - Over 5 seconds (needs optimization)<br>";
        }
        
    } else {
        echo "❌ <strong style='color: red;'>EMAIL FAILED</strong><br>";
        echo "Error: " . htmlspecialchars($emailService->getLastError()) . "<br>";
        
        if ($elapsed > 10) {
            echo "🐌 <strong style='color: red;'>SYSTEM WAS SLOW</strong> - Took over 10 seconds to fail<br>";
            echo "💡 Recommendation: Use SendGrid API or disable problematic SMTP<br>";
        } else {
            echo "⚡ <strong style='color: green;'>FAILED QUICKLY</strong> - System stayed responsive<br>";
        }
    }
    
    echo "</div>";
    
    // Show configuration status
    echo "<div class='mt-4'>";
    echo "<h5>📊 Configuration Status:</h5>";
    
    $config = include __DIR__ . '/config/email_config.php';
    
    echo "<table class='table table-sm'>";
    echo "<tr><td><strong>SendGrid API</strong></td><td>" . ($config['use_sendgrid_api'] ? '✅ Enabled' : '❌ Disabled') . "</td></tr>";
    echo "<tr><td><strong>SMTP Timeout</strong></td><td>" . ($config['email_timeout'] ?? '30') . " seconds</td></tr>";
    echo "<tr><td><strong>Mail Fallback</strong></td><td>" . ($config['allow_mail_fallback'] ? '✅ Enabled' : '❌ Disabled') . "</td></tr>";
    
    // Check if SendGrid is properly configured
    if ($config['use_sendgrid_api']) {
        $apiKeyConfigured = !empty($config['sendgrid']['api_key']) && 
                           strpos($config['sendgrid']['api_key'], 'your-sendgrid-api-key-here') === false;
        echo "<tr><td><strong>SendGrid API Key</strong></td><td>" . ($apiKeyConfigured ? '✅ Configured' : '❌ Not Set') . "</td></tr>";
    }
    
    echo "</table>";
    echo "</div>";
    
    // Recommendations
    echo "<div class='alert alert-info mt-3'>";
    echo "<h5>💡 Speed Optimization Tips:</h5>";
    echo "<ul class='mb-0'>";
    
    if ($elapsed > 5) {
        echo "<li><strong>High Priority:</strong> Set up SendGrid API for instant delivery</li>";
        echo "<li><strong>Alternative:</strong> Disable SMTP temporarily and use mail() fallback</li>";
    } else {
        echo "<li>✅ Email system is running at good speed</li>";
    }
    
    if (!$success) {
        echo "<li>Check email configuration and network connectivity</li>";
        echo "<li>Consider using logging workaround for development</li>";
    }
    
    echo "</ul>";
    echo "</div>";
    
} else {
    
    // Show test form
    echo "<div class='alert alert-warning'>";
    echo "<h5>⚠️ Email System Speed Issue</h5>";
    echo "<p>The system has been optimized to prevent email timeouts from slowing down the application.</p>";
    echo "<p><strong>Changes made:</strong></p>";
    echo "<ul>";
    echo "<li>Reduced email timeouts from 30s to 5s</li>";
    echo "<li>Skip failed SMTP attempts for 5 minutes</li>";
    echo "<li>Enable fast PHP mail() fallback</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<h5>🧪 Test Email Speed:</h5>";
    
    echo "<form method='post'>";
    echo "<div class='mb-3'>";
    echo "<label class='form-label'>Test Email Address:</label>";
    echo "<input type='email' name='test_email' class='form-control' value='test@example.com' required>";
    echo "<small class='text-muted'>Email will attempt to be sent to this address</small>";
    echo "</div>";
    
    echo "<button type='submit' class='btn btn-primary'>";
    echo "⚡ Test Email Speed";
    echo "</button>";
    echo "</form>";
    
    echo "<hr class='my-4'>";
    
    echo "<div class='row'>";
    
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h6>🚀 For Production Speed</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Set up SendGrid API:</strong></p>";
    echo "<ol class='small'>";
    echo "<li>Create free SendGrid account</li>";
    echo "<li>Get API key</li>";
    echo "<li>Update email_config.php</li>";
    echo "<li>Enable use_sendgrid_api = true</li>";
    echo "</ol>";
    echo "<a href='setup_sendgrid.php' class='btn btn-success btn-sm'>Setup SendGrid</a>";
    echo "</div></div></div>";
    
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-header bg-info text-white'>";
    echo "<h6>🔧 Alternative Solution</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Disable emails temporarily:</strong></p>";
    echo "<ol class='small'>";
    echo "<li>System runs at full speed</li>";
    echo "<li>Log attempts to file</li>";
    echo "<li>Test without email delays</li>";
    echo "<li>Re-enable when ready</li>";
    echo "</ol>";
    echo "<a href='email_workaround.php' class='btn btn-info btn-sm'>Use Logging</a>";
    echo "</div></div></div>";
    
    echo "</div>";
}

echo "</div>"; // card-body
echo "</div>"; // card

echo "<div class='text-center mt-3'>";
echo "<a href='admin_dashboard.php' class='btn btn-outline-secondary me-2'>";
echo "← Admin Dashboard";
echo "</a>";
echo "<a href='forgot_password.php' class='btn btn-outline-primary'>";
echo "🔑 Test Password Reset";
echo "</a>";
echo "</div>";

echo "</div>"; // col
echo "</div>"; // row
echo "</div>"; // container

echo "</body></html>";
?>