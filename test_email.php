<?php
// test_email.php - Email Configuration Diagnostic and Test Tool
session_start();

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

require_once 'classes/EmailService.php';

$message = '';
$message_type = '';
$diagnostic_results = [];
$test_results = [];

// Initialize EmailService
$emailService = new EmailService();

// Run diagnostics
$config_check = $emailService->checkConfiguration();
$diagnostic_results[] = $config_check;

// Test email functionality if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_email'])) {
    $test_email_address = trim($_POST['test_email_address'] ?? '');
    
    if (!empty($test_email_address) && filter_var($test_email_address, FILTER_VALIDATE_EMAIL)) {
        // Test approval email (similar to the one that failed)
        $test_success = $emailService->sendApprovalEmail(
            $test_email_address, 
            'Test User', 
            true
        );
        
        if ($test_success) {
            $message = 'Test email sent successfully to ' . htmlspecialchars($test_email_address);
            $message_type = 'success';
        } else {
            $message = 'Test email failed: ' . $emailService->getLastError();
            $message_type = 'error';
        }
    } else {
        $message = 'Please provide a valid email address for testing.';
        $message_type = 'error';
    }
}

// Check XAMPP mail configuration
$xampp_mail_config = [];
$sendmail_path = ini_get('sendmail_path');
$smtp_server = ini_get('SMTP');
$smtp_port = ini_get('smtp_port');

$xampp_mail_config['sendmail_path'] = $sendmail_path ?: 'Not configured';
$xampp_mail_config['smtp_server'] = $smtp_server ?: 'Not configured';
$xampp_mail_config['smtp_port'] = $smtp_port ?: 'Not configured';

// Load current email config
$config_file = __DIR__ . '/config/email_config.php';
$current_config = [];
if (file_exists($config_file)) {
    $current_config = include $config_file;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Test | MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #6c5ce7;
            --success: #00b894;
            --danger: #d63031;
            --warning: #fdcb6e;
            --info: #0984e3;
            --dark-bg: #121826;
            --dark-card: #1a2236;
            --dark-border: #2a3449;
            --text-primary: #f8f9fa;
            --text-secondary: #adb5bd;
        }

        body {
            background-color: var(--dark-bg);
            color: var(--text-primary);
            font-family: 'Arial', sans-serif;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .card-header {
            background: rgba(108, 92, 231, 0.1);
            border-bottom: 1px solid var(--dark-border);
            padding: 20px;
            border-radius: 12px 12px 0 0;
        }

        .form-control {
            background-color: rgba(26, 34, 54, 0.5);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .form-control:focus {
            background-color: rgba(26, 34, 54, 0.8);
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(108, 92, 231, 0.25);
            color: var(--text-primary);
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .alert {
            border: none;
            border-radius: 8px;
        }

        .alert-success {
            background-color: rgba(0, 184, 148, 0.15);
            color: var(--success);
            border: 1px solid rgba(0, 184, 148, 0.3);
        }

        .alert-danger {
            background-color: rgba(214, 48, 49, 0.15);
            color: var(--danger);
            border: 1px solid rgba(214, 48, 49, 0.3);
        }

        .alert-warning {
            background-color: rgba(253, 203, 110, 0.15);
            color: var(--warning);
            border: 1px solid rgba(253, 203, 110, 0.3);
        }

        .status-good { color: var(--success); }
        .status-bad { color: var(--danger); }
        .status-warning { color: var(--warning); }

        .diagnostic-item {
            background: rgba(26, 34, 54, 0.3);
            border: 1px solid var(--dark-border);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
        }

        .config-display {
            background: rgba(26, 34, 54, 0.5);
            border: 1px solid var(--dark-border);
            border-radius: 8px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            max-height: 300px;
            overflow-y: auto;
        }

        .quick-fix {
            background: rgba(253, 203, 110, 0.1);
            border: 1px solid rgba(253, 203, 110, 0.3);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-envelope-circle-check"></i> Email Configuration Test</h1>
                    <div>
                        <a href="email_config_helper.php" class="btn btn-outline-warning me-2">
                            <i class="fas fa-cogs"></i> Fix Email Settings
                        </a>
                        <a href="admin_lawyers.php" class="btn btn-outline-light">
                            <i class="fas fa-arrow-left"></i> Back to Lawyers
                        </a>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?= $message_type === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
                        <?= $message ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Configuration Status -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-diagnostic"></i> Email Configuration Status</h3>
                    </div>
                    <div class="card-body">
                        <?php foreach ($diagnostic_results as $result): ?>
                            <div class="diagnostic-item">
                                <h5>
                                    <?php if ($result['status'] === 'success'): ?>
                                        <i class="fas fa-check-circle status-good"></i>
                                    <?php elseif ($result['status'] === 'error'): ?>
                                        <i class="fas fa-times-circle status-bad"></i>
                                    <?php else: ?>
                                        <i class="fas fa-exclamation-triangle status-warning"></i>
                                    <?php endif; ?>
                                    Configuration Check
                                </h5>
                                <p><strong>Status:</strong> <?= ucfirst($result['status']) ?></p>
                                <p><strong>Message:</strong> <?= htmlspecialchars($result['message']) ?></p>
                                
                                <?php if (!empty($result['details'])): ?>
                                    <h6>Details:</h6>
                                    <ul>
                                        <?php foreach ($result['details'] as $detail): ?>
                                            <li><?= htmlspecialchars($detail) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Quick Fixes for Common Issues -->
                <?php if ($config_check['status'] === 'error'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-wrench"></i> Quick Fixes</h3>
                    </div>
                    <div class="card-body">
                        <div class="quick-fix">
                            <h5><i class="fas fa-lightbulb"></i> Recommended Solutions:</h5>
                            
                            <?php if (strpos($config_check['message'], 'Gmail App Password') !== false): ?>
                                <div class="mb-3">
                                    <h6>Gmail App Password Issue:</h6>
                                    <ol>
                                        <li>Go to <a href="https://myaccount.google.com/security" target="_blank" class="text-info">Google Account Security</a></li>
                                        <li>Enable 2-Step Verification if not already enabled</li>
                                        <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-info">App Passwords</a></li>
                                        <li>Generate a new app password for "MyCourtConnect"</li>
                                        <li>Update the password in <a href="email_config_helper.php" class="text-info">Email Configuration Helper</a></li>
                                    </ol>
                                </div>
                            <?php endif; ?>

                            <?php if (strpos($config_check['message'], 'SendGrid') !== false): ?>
                                <div class="mb-3">
                                    <h6>SendGrid Configuration:</h6>
                                    <ol>
                                        <li>Sign up for <a href="https://sendgrid.com/pricing/" target="_blank" class="text-info">SendGrid (free tier available)</a></li>
                                        <li>Create an API key in SendGrid dashboard</li>
                                        <li>Verify your sender email address</li>
                                        <li>Update the API key in <a href="email_config_helper.php" class="text-info">Email Configuration Helper</a></li>
                                    </ol>
                                </div>
                            <?php endif; ?>

                            <div class="alert alert-info">
                                <strong>Current Issue:</strong> <?= htmlspecialchars($config_check['message']) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Test Email -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-paper-plane"></i> Test Email Sending</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="test_email_address" class="form-label">Test Email Address</label>
                                <input type="email" class="form-control" id="test_email_address" 
                                       name="test_email_address" placeholder="your-email@example.com" 
                                       value="iit22033@std.uwu.ac.lk" required>
                                <div class="form-text">This will send a test approval email to verify email functionality.</div>
                            </div>
                            <button type="submit" name="test_email" value="1" class="btn btn-primary">
                                <i class="fas fa-test-tube"></i> Send Test Email
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Current Configuration Display -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-cog"></i> Current Email Configuration</h3>
                    </div>
                    <div class="card-body">
                        <h6>Email Config (config/email_config.php):</h6>
                        <div class="config-display">
                            <?php if (!empty($current_config)): ?>
                                <pre><?= htmlspecialchars(print_r($current_config, true)) ?></pre>
                            <?php else: ?>
                                <span class="status-bad">No email configuration file found!</span>
                            <?php endif; ?>
                        </div>

                        <h6 class="mt-3">XAMPP Mail Settings:</h6>
                        <div class="config-display">
                            <?php foreach ($xampp_mail_config as $key => $value): ?>
                                <div><strong><?= $key ?>:</strong> <?= htmlspecialchars($value) ?></div>
                            <?php endforeach; ?>
                        </div>

                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-info-circle"></i>
                            <strong>Note:</strong> XAMPP doesn't include a mail server by default. The PHP mail() function 
                            will fail unless you configure an SMTP server or use external services like Gmail SMTP or SendGrid.
                        </div>
                    </div>
                </div>

                <!-- Email Log Display -->
                <?php 
                $email_log_file = __DIR__ . '/email_sent_log.txt';
                if (file_exists($email_log_file)): 
                    $log_content = file_get_contents($email_log_file);
                ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-file-alt"></i> Recent Email Log</h3>
                    </div>
                    <div class="card-body">
                        <p>The following emails were logged when email sending failed:</p>
                        <div class="config-display">
                            <pre><?= htmlspecialchars($log_content) ?></pre>
                        </div>
                        <div class="mt-3">
                            <a href="clear_email_log.php" class="btn btn-outline-warning btn-sm" 
                               onclick="return confirm('Clear email log?')">
                                <i class="fas fa-trash"></i> Clear Log
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-dismissible');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 10000);
            });
        });
    </script>
</body>
</html>