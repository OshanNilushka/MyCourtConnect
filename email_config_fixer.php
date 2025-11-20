<?php
/**
 * Quick Email Configuration Fixer
 * Updates the Gmail App Password in email_config.php
 */

$message = '';
$currentConfig = null;

// Load current configuration
$configPath = __DIR__ . '/config/email_config.php';
if (file_exists($configPath)) {
    $currentConfig = include $configPath;
}

// Handle form submission
if ($_POST && isset($_POST['app_password'])) {
    $newPassword = trim($_POST['app_password']);
    
    if (empty($newPassword)) {
        $message = '<div class="alert alert-danger">Please enter a Gmail App Password.</div>';
    } elseif ($newPassword === 'GENERATE-NEW-GMAIL-APP-PASSWORD') {
        $message = '<div class="alert alert-warning">Please enter your actual Gmail App Password, not the placeholder text.</div>';
    } else {
        // Update the configuration
        if ($currentConfig) {
            $currentConfig['smtp']['password'] = $newPassword;
            
            // Write back to file
            $configContent = "<?php\nreturn " . var_export($currentConfig, true) . ";\n?>";
            
            if (file_put_contents($configPath, $configContent)) {
                $message = '<div class="alert alert-success">✅ Gmail App Password updated successfully! You can now send emails.</div>';
                
                // Test the configuration
                try {
                    require_once __DIR__ . '/classes/EmailService.php';
                    $emailService = new EmailService();
                    $configCheck = $emailService->checkConfiguration();
                    
                    if ($configCheck['status'] === 'success') {
                        $message .= '<div class="alert alert-info">🎉 Email configuration is now valid and ready to send emails!</div>';
                    } else {
                        $message .= '<div class="alert alert-warning">⚠️ Configuration updated but there may still be issues: ' . $configCheck['message'] . '</div>';
                    }
                } catch (Exception $e) {
                    $message .= '<div class="alert alert-warning">Configuration updated but could not test: ' . $e->getMessage() . '</div>';
                }
                
                // Reload the updated config
                $currentConfig = include $configPath;
            } else {
                $message = '<div class="alert alert-danger">❌ Could not update configuration file. Check file permissions.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">❌ Could not load current configuration.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Gmail App Password - MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .container { max-width: 800px; margin-top: 30px; }
        .config-display { background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0; }
        .password-input { font-family: monospace; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1>🔧 Fix Gmail App Password</h1>
                <p class="lead">Update your Gmail App Password to fix the SMTP email error.</p>
                
                <?php echo $message; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h4>Current Configuration Status</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($currentConfig): ?>
                            <div class="config-display">
                                <strong>SMTP Host:</strong> <?php echo htmlspecialchars($currentConfig['smtp']['host'] ?? 'Not set'); ?><br>
                                <strong>SMTP Username:</strong> <?php echo htmlspecialchars($currentConfig['smtp']['username'] ?? 'Not set'); ?><br>
                                <strong>SMTP Password:</strong> 
                                <?php 
                                $password = $currentConfig['smtp']['password'] ?? '';
                                if ($password === 'GENERATE-NEW-GMAIL-APP-PASSWORD') {
                                    echo '<span class="text-danger">❌ PLACEHOLDER - NEEDS REPLACEMENT</span>';
                                } elseif (empty($password)) {
                                    echo '<span class="text-danger">❌ NOT SET</span>';
                                } elseif (strlen($password) >= 16) {
                                    echo '<span class="text-success">✅ SET (length: ' . strlen($password) . ' chars)</span>';
                                } else {
                                    echo '<span class="text-warning">⚠️ SET BUT MAY BE TOO SHORT (length: ' . strlen($password) . ' chars)</span>';
                                }
                                ?><br>
                                <strong>SMTP Port:</strong> <?php echo htmlspecialchars($currentConfig['smtp']['port'] ?? 'Not set'); ?><br>
                                <strong>SMTP Security:</strong> <?php echo htmlspecialchars($currentConfig['smtp']['secure'] ?? 'Not set'); ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger">Configuration file not found or could not be loaded.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h4>Update Gmail App Password</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h5>📋 Before you start:</h5>
                            <ol>
                                <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                                <li>Enable <strong>2-Factor Authentication</strong> if not already enabled</li>
                                <li>Go to <strong>App passwords</strong></li>
                                <li>Generate a new password for <strong>Mail</strong> → <strong>Other (MyCourtConnect)</strong></li>
                                <li>Copy the 16-character password and paste it below</li>
                            </ol>
                        </div>

                        <form method="POST">
                            <div class="mb-3">
                                <label for="app_password" class="form-label">Gmail App Password</label>
                                <input 
                                    type="text" 
                                    class="form-control password-input" 
                                    id="app_password" 
                                    name="app_password" 
                                    placeholder="abcd efgh ijkl mnop (16 characters from Google)"
                                    maxlength="19"
                                    required>
                                <div class="form-text">
                                    Paste the 16-character password from Google (spaces are okay).
                                    Example: <code>abcd efgh ijkl mnop</code>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                💾 Update Password & Fix Email
                            </button>
                            
                            <a href="email_test_simple.php" class="btn btn-success">
                                📧 Test Email After Update
                            </a>
                        </form>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h4>🔍 What This Fix Does</h4>
                    </div>
                    <div class="card-body">
                        <ul>
                            <li><strong>Replaces the placeholder password</strong> in <code>config/email_config.php</code></li>
                            <li><strong>Enables SMTP authentication</strong> with Gmail servers</li>
                            <li><strong>Allows automatic email sending</strong> for lawyer approvals</li>
                            <li><strong>Fixes the error:</strong> "SMTP send failed (PHPMailer)"</li>
                        </ul>
                        
                        <div class="alert alert-success mt-3">
                            <strong>After the fix:</strong> The lawyer at <strong>iit22033@std.uwu.ac.lk</strong> and future lawyers will receive approval emails automatically.
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="fix_email_smtp_error.php" class="btn btn-outline-info">📖 View Complete Guide</a>
                    <a href="admin_lawyers.php" class="btn btn-outline-secondary">👈 Back to Lawyer Management</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>