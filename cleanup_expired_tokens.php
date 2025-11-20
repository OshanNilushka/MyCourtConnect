<?php
// cleanup_expired_tokens.php
// Run this script periodically (e.g., via cron job) to clean up expired password reset tokens

require_once __DIR__ . "/classes/PasswordReset.php";

$passwordReset = new PasswordReset();
$deletedCount = $passwordReset->cleanupExpiredTokens();

echo "Cleanup completed. Deleted {$deletedCount} expired password reset tokens.\n";
?>