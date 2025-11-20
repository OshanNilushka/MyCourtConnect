<?php
/**
 * Email Configuration Helper
 * 
 * This file helps you set up alternative email services that don't require Gmail App Passwords.
 * Run this file to configure your preferred email service.
 */

require_once __DIR__ . '/classes/EmailService.php';

// Initialize EmailService
$emailService = new EmailService();

echo "<h2>MyCourtConnect - Email Configuration Helper</h2>";
echo "<p>Set up email services that don't require Gmail App Passwords.</p>";

if ($_POST['action'] ?? '' === 'configure') {
    $service = $_POST['service'] ?? '';
    $config = [
        'host' => $_POST['host'] ?? '',
        'port' => (int)($_POST['port'] ?? 587),
        'secure' => $_POST['secure'] ?? 'tls',
        'username' => $_POST['username'] ?? '',
        'password' => $_POST['password'] ?? '',
        'from_email' => $_POST['from_email'] ?? ''
    ];
    
    if ($emailService->configureAlternativeEmail($service, $config)) {
        echo "<div style='color: green; padding: 10px; border: 1px solid green; margin: 10px 0;'>";
        echo "✅ Successfully configured $service email service!";
        echo "</div>";
    } else {
        echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
        echo "❌ Failed to configure email: " . $emailService->getLastError();
        echo "</div>";
    }
}

$services = $emailService->getAlternativeServices();

echo "<style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 20px auto; padding: 20px; }
    .service { border: 1px solid #ddd; margin: 20px 0; padding: 20px; border-radius: 5px; }
    .service h3 { margin-top: 0; color: #333; }
    .form-group { margin: 10px 0; }
    label { display: block; font-weight: bold; margin-bottom: 5px; }
    input, select { width: 100%; padding: 8px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 3px; }
    button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
    button:hover { background: #005a87; }
    .example { background: #f5f5f5; padding: 10px; margin: 10px 0; border-radius: 3px; font-family: monospace; }
</style>";

foreach ($services as $serviceKey => $service) {
    echo "<div class='service'>";
    echo "<h3>{$service['name']}</h3>";
    echo "<p>{$service['description']}</p>";
    echo "<p><strong>Setup:</strong> <a href='{$service['setup_url']}' target='_blank'>Get credentials here</a></p>";
    
    echo "<form method='POST'>";
    echo "<input type='hidden' name='action' value='configure'>";
    echo "<input type='hidden' name='service' value='$serviceKey'>";
    
    echo "<div class='form-group'>";
    echo "<label>Host:</label>";
    echo "<input type='text' name='host' value='{$service['example_config']['host']}' required>";
    echo "</div>";
    
    echo "<div class='form-group'>";
    echo "<label>Port:</label>";
    echo "<input type='number' name='port' value='{$service['example_config']['port']}' required>";
    echo "</div>";
    
    echo "<div class='form-group'>";
    echo "<label>Security:</label>";
    echo "<select name='secure'>";
    echo "<option value='tls'" . ($service['example_config']['secure'] === 'tls' ? ' selected' : '') . ">TLS</option>";
    echo "<option value='ssl'" . ($service['example_config']['secure'] === 'ssl' ? ' selected' : '') . ">SSL</option>";
    echo "<option value='false'" . ($service['example_config']['secure'] === false ? ' selected' : '') . ">None</option>";
    echo "</select>";
    echo "</div>";
    
    if (!empty($service['example_config']['username'])) {
        echo "<div class='form-group'>";
        echo "<label>Username/Email:</label>";
        echo "<input type='text' name='username' placeholder='{$service['example_config']['username']}' required>";
        echo "</div>";
        
        echo "<div class='form-group'>";
        echo "<label>Password/API Key:</label>";
        echo "<input type='password' name='password' placeholder='Enter your credentials' required>";
        echo "</div>";
    }
    
    echo "<div class='form-group'>";
    echo "<label>From Email:</label>";
    echo "<input type='email' name='from_email' placeholder='{$service['example_config']['from_email']}' required>";
    echo "</div>";
    
    echo "<button type='submit'>Configure {$service['name']}</button>";
    echo "</form>";
    echo "</div>";
}

// Test email section
echo "<div class='service'>";
echo "<h3>🧪 Test Email Sending</h3>";
echo "<p>Send a test email to verify your configuration works.</p>";

if ($_POST['action'] ?? '' === 'test') {
    $testEmail = $_POST['test_email'] ?? '';
    if ($testEmail && filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        $result = $emailService->sendPasswordResetEmail($testEmail, 'test-token-123', 'Test User');
        if ($result) {
            echo "<div style='color: green; padding: 10px; border: 1px solid green; margin: 10px 0;'>";
            echo "✅ Test email sent successfully to $testEmail!";
            echo "</div>";
        } else {
            echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
            echo "❌ Failed to send test email: " . $emailService->getLastError();
            echo "</div>";
        }
    } else {
        echo "<div style='color: red; padding: 10px; border: 1px solid red; margin: 10px 0;'>";
        echo "❌ Please enter a valid email address.";
        echo "</div>";
    }
}

echo "<form method='POST'>";
echo "<input type='hidden' name='action' value='test'>";
echo "<div class='form-group'>";
echo "<label>Test Email Address:</label>";
echo "<input type='email' name='test_email' placeholder='your-email@example.com' required>";
echo "</div>";
echo "<button type='submit'>Send Test Email</button>";
echo "</form>";
echo "</div>";

// Current configuration display
echo "<div class='service'>";
echo "<h3>📋 Current Configuration</h3>";
$config = $emailService->checkConfiguration();
echo "<p><strong>Status:</strong> {$config['message']}</p>";
echo "<ul>";
foreach ($config['details'] as $detail) {
    echo "<li>$detail</li>";
}
echo "</ul>";
echo "</div>";

echo "<hr>";
echo "<p><strong>Note:</strong> After configuring an alternative email service, your MyCourtConnect application will automatically use it instead of requiring Gmail App Passwords.</p>";
?>