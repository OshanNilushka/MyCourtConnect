<?php
// quick_email_fix_new.php - Immediate Email Problem Resolution
session_start();

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require_once 'classes/EmailService.php';

$message = '';
$message_type = '';

// Check current configuration
$emailService = new EmailService();
$config_check = $emailService->checkConfiguration();

// If POST request, handle the fix
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fix_method = $_POST['fix_method'] ?? '';
    
    if ($fix_method === 'disable_email') {
        // Temporarily disable email notifications but enable logging
        $config_content = '<?php
return [
    \'debug\' => true,
    \'sendgrid\' => [
        \'api_key\' => \'\',
        \'from_email\' => \'mycourtconnect@gmail.com\',
        \'from_name\' => \'MyCourtConnect\'
    ],
    \'use_sendgrid_api\' => false,
    \'smtp\' => [
        \'host\' => \'smtp.gmail.com\',
        \'username\' => \'\',
        \'password\' => \'\',
        \'port\' => 587,
        \'secure\' => \'tls\'
    ],
    \'allow_mail_fallback\' => true, // Enable logging fallback
    \'email_timeout\' => 5,
    \'company_info\' => [
        \'name\' => \'MyCourtConnect (Pvt) Ltd\',
        \'address\' => \'No. 45/2, Galle Road\',
        \'city\' => \'Colombo 03\',
        \'postal_code\' => \'00300\',
        \'country\' => \'Sri Lanka\',
        \'phone\' => \'+94-11-234-5678\',
        \'support_email\' => \'support@mycourtconnect.local\',
        \'registration\' => \'PV 12345 (Registered in Sri Lanka)\'
    ]
];
?>';
        
        if (file_put_contents(__DIR__ . '/config/email_config.php', $config_content)) {
            $message = 'Email notifications disabled. The system will log emails instead. Check email_sent_log.txt for notifications including the lawyer approval notification.';
            $message_type = 'success';
        } else {
            $message = 'Failed to write configuration file.';
            $message_type = 'error';
        }
        
    } elseif ($fix_method === 'update_gmail') {
        $gmail_email = trim($_POST['gmail_email'] ?? '');
        $gmail_password = trim($_POST['gmail_password'] ?? '');
        
        if ($gmail_email && $gmail_password) {
            $config_content = '<?php
return [
    \'debug\' => true,
    \'sendgrid\' => [
        \'api_key\' => \'\',
        \'from_email\' => \'' . addslashes($gmail_email) . '\',
        \'from_name\' => \'MyCourtConnect\'
    ],
    \'use_sendgrid_api\' => false,
    \'smtp\' => [
        \'host\' => \'smtp.gmail.com\',
        \'username\' => \'' . addslashes($gmail_email) . '\',
        \'password\' => \'' . addslashes($gmail_password) . '\',
        \'port\' => 587,
        \'secure\' => \'tls\'
    ],
    \'allow_mail_fallback\' => false,
    \'email_timeout\' => 5,
    \'company_info\' => [
        \'name\' => \'MyCourtConnect (Pvt) Ltd\',
        \'address\' => \'No. 45/2, Galle Road\',
        \'city\' => \'Colombo 03\',
        \'postal_code\' => \'00300\',
        \'country\' => \'Sri Lanka\',
        \'phone\' => \'+94-11-234-5678\',
        \'support_email\' => \'support@mycourtconnect.local\',
        \'registration\' => \'PV 12345 (Registered in Sri Lanka)\'
    ]
];
?>';
            
            if (file_put_contents(__DIR__ . '/config/email_config.php', $config_content)) {
                $message = 'Gmail SMTP configuration updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to write configuration file.';
                $message_type = 'error';
            }
        } else {
            $message = 'Please provide both Gmail email and App Password.';
            $message_type = 'error';
        }
    } elseif ($fix_method === 'send_manual_notification') {
        // Create manual notification content
        $notification_content = "
=== MANUAL LAWYER NOTIFICATION ===
Date: " . date('Y-m-d H:i:s') . "
Email: iit22033@std.uwu.ac.lk
Status: ACCOUNT APPROVED

Dear Lawyer,

Your lawyer account on MyCourtConnect has been successfully APPROVED by our administrator.

You can now:
✓ Log into your account at: http://localhost/MyCourtConnect/login.php
✓ Access the lawyer dashboard
✓ Manage clients and appointments
✓ Use all lawyer features

If you have any questions, please contact: support@mycourtconnect.local

Welcome to MyCourtConnect!

Best regards,
The MyCourtConnect Team
================================
";

        $log_file = __DIR__ . '/manual_notifications.txt';
        file_put_contents($log_file, $notification_content, FILE_APPEND | LOCK_EX);
        
        $message = 'Manual notification logged successfully. Please inform the lawyer manually at iit22033@std.uwu.ac.lk that their account has been approved.';
        $message_type = 'warning';
    }
    
    // Reload config check after changes
    $emailService = new EmailService();
    $config_check = $emailService->checkConfiguration();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Email Fix | MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #1a1a2e;
            color: #fff;
        }
        .card {
            background-color: #16213e;
            border: 1px solid #0f3460;
        }
        .fix-option {
            background-color: #0f3460;
            border: 1px solid #e94560;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .btn-primary {
            background-color: #e94560;
            border-color: #e94560;
        }
        .btn-success {
            background-color: #27ae60;
            border-color: #27ae60;
        }
        .btn-warning {
            background-color: #f39c12;
            border-color: #f39c12;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-tools"></i> Quick Email Fix</h1>
                    <div>
                        <a href="test_email.php" class="btn btn-outline-info me-2">
                            <i class="fas fa-test-tube"></i> Test Email
                        </a>
                        <a href="admin_lawyers.php" class="btn btn-outline-light">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type === 'success' ? 'success' : ($message_type === 'warning' ? 'warning' : 'danger') ?> alert-dismissible fade show">
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Current Status -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> Current Email Status</h3>
                    </div>
                    <div class="card-body">
                        <p><strong>Status:</strong> 
                            <span class="badge bg-<?= $config_check['status'] === 'success' ? 'success' : 'danger' ?>">
                                <?= strtoupper($config_check['status']) ?>
                            </span>
                        </p>
                        <p><strong>Message:</strong> <?= htmlspecialchars($config_check['message']) ?></p>
                        
                        <?php if (!empty($config_check['details'])): ?>
                            <h6>Configuration Details:</h6>
                            <ul>
                                <?php foreach ($config_check['details'] as $detail): ?>
                                    <li><?= htmlspecialchars($detail) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Manual Notification for Current Lawyer -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h3><i class="fas fa-user-check"></i> Immediate Action Required</h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <h5><i class="fas fa-exclamation-triangle"></i> Lawyer Waiting for Approval Notification</h5>
                            <p><strong>Email:</strong> iit22033@std.uwu.ac.lk</p>
                            <p><strong>Status:</strong> Account has been APPROVED but email notification failed</p>
                            <p><strong>Action Needed:</strong> Please notify the lawyer manually about their account approval.</p>
                        </div>
                        
                        <form method="POST" class="mb-3">
                            <input type="hidden" name="fix_method" value="send_manual_notification">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-clipboard-list"></i> Log Manual Notification
                            </button>
                        </form>
                        
                        <div class="alert alert-info">
                            <strong>Manual notification message to send:</strong><br>
                            "Your lawyer account on MyCourtConnect has been APPROVED. You can now log in at: 
                            <code>http://localhost/MyCourtConnect/login.php</code>"
                        </div>
                    </div>
                </div>

                <!-- Fix Options -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h3><i class="fas fa-wrench"></i> Email Configuration Fixes</h3>
                    </div>
                    <div class="card-body">
                        
                        <!-- Quick Disable Option -->
                        <div class="fix-option">
                            <h5><i class="fas fa-pause-circle"></i> Quick Fix: Disable Email Notifications</h5>
                            <p class="text-muted">Temporarily disable email sending. The system will log emails to a file instead.</p>
                            
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="fix_method" value="disable_email">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-pause"></i> Disable Emails & Use Logging
                                </button>
                            </form>
                            
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle"></i>
                                <strong>This will:</strong>
                                <ul class="mb-0">
                                    <li>Stop email sending attempts (no more timeouts)</li>
                                    <li>Log email content to <code>email_sent_log.txt</code></li>
                                    <li>Keep the system running smoothly</li>
                                    <li>Allow you to check notifications manually</li>
                                </ul>
                            </div>
                        </div>

                        <!-- Gmail Configuration -->
                        <div class="fix-option">
                            <h5><i class="fab fa-google"></i> Fix Gmail SMTP Configuration</h5>
                            <p class="text-muted">Update Gmail credentials with a fresh App Password.</p>
                            
                            <form method="POST">
                                <input type="hidden" name="fix_method" value="update_gmail">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Gmail Address</label>
                                            <input type="email" class="form-control" name="gmail_email" 
                                                   value="mycourtconnect@gmail.com" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">New Gmail App Password</label>
                                            <input type="password" class="form-control" name="gmail_password" 
                                                   placeholder="16-character app password" required>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-sync"></i> Update Gmail Configuration
                                </button>
                            </form>
                            
                            <div class="alert alert-info mt-3">
                                <strong>To generate a new Gmail App Password:</strong>
                                <ol class="mb-0">
                                    <li>Go to <a href="https://myaccount.google.com/security" target="_blank" class="text-info">Google Account Security</a></li>
                                    <li>Enable 2-Step Verification if not enabled</li>
                                    <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-info">App Passwords</a></li>
                                    <li>Generate new password for "MyCourtConnect"</li>
                                    <li>Use the 16-character password in the form above</li>
                                </ol>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Email Log Display -->
                <?php 
                $email_log_file = __DIR__ . '/email_sent_log.txt';
                if (file_exists($email_log_file)): 
                    $log_content = file_get_contents($email_log_file);
                    $log_lines = array_slice(explode("\n", $log_content), -10); // Last 10 lines
                ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-file-alt"></i> Recent Email Log (Last 10 entries)</h3>
                    </div>
                    <div class="card-body">
                        <pre style="background: #0f3460; padding: 15px; border-radius: 5px; max-height: 300px; overflow-y: auto;"><?= htmlspecialchars(implode("\n", $log_lines)) ?></pre>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>