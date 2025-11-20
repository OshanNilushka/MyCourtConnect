<?php
// debug_config.php - Debug configuration loading
echo "<h2>Configuration Debug</h2>";

// Test external config file loading
$externalPath = __DIR__ . '/config/email_config.php';
echo "External config path: " . $externalPath . "<br>";
echo "File exists: " . (file_exists($externalPath) ? 'YES' : 'NO') . "<br>";

if (file_exists($externalPath)) {
    $cfg = include $externalPath;
    echo "Config loaded type: " . gettype($cfg) . "<br>";
    if (is_array($cfg)) {
        echo "SMTP Username from external config: " . ($cfg['smtp']['username'] ?? 'NOT SET') . "<br>";
        echo "SMTP Password from external config: " . (isset($cfg['smtp']['password']) ? '[SET - ' . strlen($cfg['smtp']['password']) . ' chars]' : 'NOT SET') . "<br>";
    }
}

echo "<hr>";

// Test EmailService config loading
require_once __DIR__ . '/classes/EmailService.php';
$emailService = new EmailService();

// Use reflection to access private config
$reflection = new ReflectionClass($emailService);
$configProperty = $reflection->getProperty('config');
$configProperty->setAccessible(true);
$config = $configProperty->getValue($emailService);

echo "EmailService SMTP Username: " . ($config['smtp']['username'] ?? 'NOT SET') . "<br>";
echo "EmailService SMTP Password: " . (isset($config['smtp']['password']) ? '[SET - ' . strlen($config['smtp']['password']) . ' chars]' : 'NOT SET') . "<br>";

echo "<hr>";
echo "Configuration check result:<br>";
$check = $emailService->checkConfiguration();
echo "Status: " . $check['status'] . "<br>";
echo "Message: " . $check['message'] . "<br>";
foreach ($check['details'] as $detail) {
    echo "• " . $detail . "<br>";
}
?>