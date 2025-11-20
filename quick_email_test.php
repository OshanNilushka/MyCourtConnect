<?php
// quick_email_test.php - Simple test to identify email issue
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== EMAIL SYSTEM TEST ===\n";

try {
    require_once 'classes/EmailService.php';
    echo "✅ EmailService loaded\n";
    
    $email = new EmailService();
    echo "✅ EmailService created\n";
    
    $config = $email->checkConfiguration();
    echo "📋 Configuration Status: " . $config['status'] . "\n";
    echo "📋 Message: " . $config['message'] . "\n";
    
    if (!empty($config['details'])) {
        foreach ($config['details'] as $detail) {
            echo "  - " . $detail . "\n";
        }
    }
    
    echo "\n=== TESTING EMAIL SEND ===\n";
    
    $startTime = microtime(true);
    $result = $email->sendPasswordResetEmail('test@example.com', 'test-token-123', 'Test User');
    $elapsed = microtime(true) - $startTime;
    
    echo "⏱️ Time taken: " . round($elapsed, 2) . " seconds\n";
    
    if ($result) {
        echo "✅ EMAIL SENT SUCCESSFULLY!\n";
    } else {
        echo "❌ EMAIL FAILED\n";
        echo "Error: " . $email->getLastError() . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== CONFIGURATION CHECK ===\n";

$configFile = __DIR__ . '/config/email_config.php';
if (file_exists($configFile)) {
    $config = include $configFile;
    echo "SendGrid API: " . ($config['use_sendgrid_api'] ? 'ENABLED' : 'DISABLED') . "\n";
    echo "SendGrid Key: " . (empty($config['sendgrid']['api_key']) ? 'NOT SET' : 
        (strpos($config['sendgrid']['api_key'], 'your-sendgrid-api-key-here') !== false ? 'PLACEHOLDER' : 'CONFIGURED')) . "\n";
    echo "SMTP Host: " . ($config['smtp']['host'] ?? 'NOT SET') . "\n";
    echo "SMTP User: " . ($config['smtp']['username'] ?? 'NOT SET') . "\n";
    echo "SMTP Pass: " . (empty($config['smtp']['password']) ? 'NOT SET' : 'SET') . "\n";
    echo "Mail Fallback: " . ($config['allow_mail_fallback'] ? 'ENABLED' : 'DISABLED') . "\n";
} else {
    echo "❌ Config file not found\n";
}
?>