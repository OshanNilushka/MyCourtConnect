<?php
// simple_email_test.php - Simple email test with clear output
require_once __DIR__ . "/classes/EmailService.php";

echo "MyCourtConnect Email Test\n";
echo "========================\n\n";

$emailService = new EmailService();

echo "Testing email to: oshannilushka27@gmail.com\n";
echo "Attempting to send approval email...\n\n";

$result = $emailService->sendApprovalEmail('oshannilushka27@gmail.com', 'Test User', true);

if ($result) {
    echo "SUCCESS: Email sent successfully!\n";
    echo "Check the inbox for oshannilushka27@gmail.com\n";
} else {
    echo "FAILED: " . $emailService->getLastError() . "\n";
    
    $error = $emailService->getLastError();
    if (strpos($error, 'authentication') !== false || 
        strpos($error, 'Username and Password not accepted') !== false) {
        echo "\nThis appears to be a Gmail authentication issue.\n";
        echo "The Gmail App Password may be invalid or expired.\n";
        echo "\nTo fix:\n";
        echo "1. Go to https://myaccount.google.com/apppasswords\n";
        echo "2. Generate new App Password for Mail\n";
        echo "3. Update config/email_config.php with new password (no spaces)\n";
    }
}

echo "\nTest completed.\n";
?>