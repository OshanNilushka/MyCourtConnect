<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Diagnostic script to show exactly why emails fail
echo "<h1>🔍 Email System Diagnostic</h1>";
echo "<style>
body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
.pass { color: #28a745; font-weight: bold; }
.fail { color: #dc3545; font-weight: bold; }
.warning { color: #ffc107; font-weight: bold; }
.code { background: #f8f9fa; padding: 10px; border-radius: 5px; font-family: monospace; }
.step { background: #f8f9fa; padding: 15px; margin: 10px 0; border-left: 5px solid #007bff; }
</style>";

echo "<h2>📋 Step-by-Step Email Process Analysis</h2>";

// Step 1: Check if EmailService exists
echo "<div class='step'>";
echo "<h3>Step 1: EmailService Class Check</h3>";
if (file_exists(__DIR__ . '/classes/EmailService.php')) {
    echo "<span class='pass'>✅ PASS</span> - EmailService.php found<br>";
} else {
    echo "<span class='fail'>❌ FAIL</span> - EmailService.php missing<br>";
}
echo "</div>";

// Step 2: Load EmailService and config
require_once __DIR__ . '/classes/EmailService.php';

echo "<div class='step'>";
echo "<h3>Step 2: Configuration Loading</h3>";
$emailService = new EmailService();
$reflection = new ReflectionClass($emailService);
$configProperty = $reflection->getProperty('config');
$configProperty->setAccessible(true);
$config = $configProperty->getValue($emailService);

echo "<strong>Configuration File Status:</strong><br>";
if (file_exists(__DIR__ . '/config/email_config.php')) {
    echo "<span class='pass'>✅ PASS</span> - config/email_config.php found<br>";
} else {
    echo "<span class='warning'>⚠️ WARNING</span> - Using default config<br>";
}

echo "<br><strong>Current Configuration:</strong><br>";
echo "<div class='code'>";
echo "SendGrid API Enabled: " . ($config['use_sendgrid_api'] ? 'YES' : 'NO') . "<br>";
echo "SMTP Host: " . htmlspecialchars($config['smtp']['host'] ?? 'NOT SET') . "<br>";
echo "SMTP Username: " . htmlspecialchars($config['smtp']['username'] ?? 'NOT SET') . "<br>";
echo "SMTP Password: " . htmlspecialchars(strlen($config['smtp']['password'] ?? '') > 0 ? 'SET (' . strlen($config['smtp']['password']) . ' chars)' : 'NOT SET') . "<br>";
echo "SMTP Port: " . htmlspecialchars($config['smtp']['port'] ?? 'NOT SET') . "<br>";
echo "</div>";
echo "</div>";

// Step 3: Configuration Analysis
echo "<div class='step'>";
echo "<h3>Step 3: Configuration Analysis</h3>";

$smtp = $config['smtp'] ?? [];
$issues = [];

if (empty($smtp['username'])) {
    $issues[] = "SMTP username is empty";
}

if (empty($smtp['password'])) {
    $issues[] = "SMTP password is empty";
} elseif (in_array($smtp['password'], ['GENERATE-NEW-GMAIL-APP-PASSWORD', 'your-gmail-app-password'])) {
    $issues[] = "SMTP password is a placeholder: '" . $smtp['password'] . "'";
}

if (!$config['use_sendgrid_api'] && empty($issues)) {
    echo "<span class='pass'>✅ PASS</span> - SMTP configuration appears valid<br>";
} elseif (!empty($issues)) {
    echo "<span class='fail'>❌ FAIL</span> - Configuration issues found:<br>";
    foreach ($issues as $issue) {
        echo "  • " . htmlspecialchars($issue) . "<br>";
    }
} else {
    echo "<span class='warning'>⚠️ INFO</span> - SendGrid is enabled but not SMTP<br>";
}
echo "</div>";

// Step 4: Simulate Email Send Process
echo "<div class='step'>";
echo "<h3>Step 4: Email Send Process Simulation</h3>";

echo "<strong>What happens when sendApprovalEmail() is called:</strong><br><br>";

echo "1. <strong>Check SendGrid:</strong> ";
if ($config['use_sendgrid_api']) {
    echo "<span class='warning'>Would try SendGrid first</span><br>";
} else {
    echo "<span class='pass'>SendGrid disabled, skip to SMTP</span><br>";
}

echo "2. <strong>Check SMTP Config:</strong> ";
if (!empty($smtp['username']) && !empty($smtp['password'])) {
    echo "<span class='pass'>SMTP credentials found</span><br>";
    
    echo "3. <strong>Validate Credentials:</strong> ";
    if (in_array($smtp['password'], ['GENERATE-NEW-GMAIL-APP-PASSWORD', 'your-gmail-app-password'])) {
        echo "<span class='fail'>PLACEHOLDER PASSWORD DETECTED - EMAIL FAILS HERE!</span><br>";
        echo "   Error: 'Gmail App Password is a placeholder - please generate a valid Gmail App Password'<br>";
    } else {
        echo "<span class='pass'>Credentials look valid, would attempt SMTP connection</span><br>";
    }
} else {
    echo "<span class='fail'>SMTP credentials missing</span><br>";
}

echo "4. <strong>Fallback Options:</strong> ";
if ($config['allow_mail_fallback']) {
    echo "<span class='warning'>PHP mail() fallback enabled</span><br>";
} else {
    echo "<span class='fail'>No fallback - email fails completely</span><br>";
}
echo "</div>";

// Step 5: Solution
echo "<div class='step'>";
echo "<h3>Step 5: The Solution</h3>";

if (in_array($smtp['password'] ?? '', ['GENERATE-NEW-GMAIL-APP-PASSWORD', 'your-gmail-app-password', ''])) {
    echo "<span class='fail'>❌ PROBLEM IDENTIFIED</span><br><br>";
    echo "<strong>Issue:</strong> The SMTP password is set to: '<code>" . htmlspecialchars($smtp['password'] ?? 'EMPTY') . "</code>'<br><br>";
    echo "<strong>Solution:</strong><br>";
    echo "1. Go to <a href='https://myaccount.google.com/security' target='_blank'>Google Account Security</a><br>";
    echo "2. Enable 2-Factor Authentication<br>";
    echo "3. Generate an App Password for 'Mail'<br>";
    echo "4. Update config with the real 16-character password<br><br>";
    
    echo "<strong>Quick Fix:</strong><br>";
    echo "<a href='email_config_fix.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔧 Fix Configuration Now</a><br>";
} else {
    echo "<span class='pass'>✅ Configuration looks good!</span><br>";
    echo "Your SMTP password appears to be set correctly. If emails are still failing, the issue might be:<br>";
    echo "• Network connectivity<br>";
    echo "• Gmail account security settings<br>";
    echo "• Firewall blocking port 587<br>";
}
echo "</div>";

echo "<div class='step'>";
echo "<h3>📊 Summary</h3>";
echo "<strong>Current Status:</strong> ";

if (in_array($smtp['password'] ?? '', ['GENERATE-NEW-GMAIL-APP-PASSWORD', 'your-gmail-app-password', ''])) {
    echo "<span class='fail'>EMAIL SYSTEM NOT FUNCTIONAL</span><br>";
    echo "<strong>Impact:</strong> All lawyer approval emails will fail<br>";
    echo "<strong>Action Required:</strong> Generate and configure Gmail App Password<br>";
} else {
    echo "<span class='pass'>EMAIL CONFIGURATION APPEARS CORRECT</span><br>";
    echo "<strong>Next Step:</strong> Test email sending functionality<br>";
}

echo "<br><strong>Quick Actions:</strong><br>";
echo "<a href='email_config_fix.php'>Fix Configuration</a> | ";
echo "<a href='email_test_simple.php'>Test Email</a> | ";
echo "<a href='send_approval_email.php'>Send Pending Approval</a>";
echo "</div>";

echo "<hr>";
echo "<p style='color: #6c757d; font-size: 14px;'>";
echo "Generated on " . date('Y-m-d H:i:s') . " | ";
echo "MyCourtConnect Email Diagnostic Tool";
echo "</p>";
?>