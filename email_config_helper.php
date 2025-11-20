<?php
// email_config_helper.php - Quick Email Configuration Helper
session_start();

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $config_type = $_POST['config_type'] ?? '';

    // Ensure config directory exists
    $configDir = __DIR__ . '/config';
    if (!is_dir($configDir)) {
        @mkdir($configDir, 0775, true);
    }
    $configFile = $configDir . '/email_config.php';

    // Load existing config if present
    $current = [];
    if (file_exists($configFile)) {
        $existing = include $configFile;
        if (is_array($existing)) $current = $existing;
    }

    // Base template
    $template = array_merge([
        'sendgrid' => [
            'api_key' => $current['sendgrid']['api_key'] ?? '',
            'from_email' => $current['sendgrid']['from_email'] ?? 'mycourtconnect@gmail.com',
            'from_name' => $current['sendgrid']['from_name'] ?? 'MyCourtConnect'
        ],
        'use_sendgrid_api' => $current['use_sendgrid_api'] ?? false,
        'smtp' => [
            'host' => $current['smtp']['host'] ?? 'smtp.gmail.com',
            'username' => $current['smtp']['username'] ?? '',
            'password' => $current['smtp']['password'] ?? '',
            'port' => $current['smtp']['port'] ?? 587,
            'secure' => $current['smtp']['secure'] ?? 'tls'
        ],
        'allow_mail_fallback' => $current['allow_mail_fallback'] ?? false,
        'company_info' => $current['company_info'] ?? [
            'name' => 'MyCourtConnect (Pvt) Ltd',
            'address' => 'No. 45/2, Galle Road',
            'city' => 'Colombo 03',
            'postal_code' => '00300',
            'country' => 'Sri Lanka',
            'phone' => '+94-11-234-5678',
            'support_email' => 'support@mycourtconnect.local',
            'registration' => 'PV 12345 (Registered in Sri Lanka)'
        ]
    ], $current);

    if ($config_type === 'gmail_smtp') {
        $gmail_email = trim($_POST['gmail_email'] ?? '');
        $gmail_app_password = trim($_POST['gmail_app_password'] ?? '');

        if ($gmail_email && $gmail_app_password) {
            $template['smtp']['username'] = $gmail_email;
            $template['smtp']['password'] = $gmail_app_password;
            $template['smtp']['host'] = 'smtp.gmail.com';
            $template['smtp']['port'] = 587;
            $template['smtp']['secure'] = 'tls';

            // Write PHP config file
            $php = "<?php\nreturn " . var_export($template, true) . ";\n";
            if (file_put_contents($configFile, $php) !== false) {
                $message = 'Gmail SMTP configuration saved. Try sending a test email.';
                $message_type = 'success';
            } else {
                $message = 'Failed to write config/email_config.php. Check permissions.';
                $message_type = 'error';
            }
        } else {
            $message = 'Please provide both Gmail email and app password.';
            $message_type = 'error';
        }
    } elseif ($config_type === 'sendgrid') {
        $sendgrid_api_key = trim($_POST['sendgrid_api_key'] ?? '');
        if ($sendgrid_api_key) {
            $template['sendgrid']['api_key'] = $sendgrid_api_key;
            $template['use_sendgrid_api'] = true;

            $php = "<?php\nreturn " . var_export($template, true) . ";\n";
            if (file_put_contents($configFile, $php) !== false) {
                $message = 'SendGrid configuration saved. Try sending a test email.';
                $message_type = 'success';
            } else {
                $message = 'Failed to write config/email_config.php. Check permissions.';
                $message_type = 'error';
            }
        } else {
            $message = 'Please provide SendGrid API key.';
            $message_type = 'error';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Helper | MyCourtConnect</title>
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
            max-width: 800px;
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
        }

        .alert-danger {
            background-color: rgba(214, 48, 49, 0.15);
            color: var(--danger);
        }

        .config-option {
            border: 1px solid var(--dark-border);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .config-option.active {
            border-color: var(--primary);
            background: rgba(108, 92, 231, 0.05);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="fas fa-cogs"></i> Email Configuration Helper</h1>
                    <div>
                        <a href="test_email.php" class="btn btn-outline-info me-2">
                            <i class="fas fa-test-tube"></i> Test Email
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

                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-envelope-open-text"></i> Quick Email Setup</h3>
                        <p class="mb-0 text-muted">Choose an email service to configure for sending notifications.</p>
                    </div>
                    <div class="card-body">
                        
                        <!-- Gmail SMTP Option -->
                        <div class="config-option">
                            <h5><i class="fab fa-google"></i> Gmail SMTP (Recommended for Development)</h5>
                            <p class="text-muted">Use your Gmail account to send emails via SMTP. Requires App Password.</p>
                            
                            <form method="POST" id="gmailForm">
                                <input type="hidden" name="config_type" value="gmail_smtp">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="gmail_email" class="form-label">Gmail Address</label>
                                            <input type="email" class="form-control" id="gmail_email" name="gmail_email" 
                                                   placeholder="your-email@gmail.com" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="gmail_app_password" class="form-label">Gmail App Password</label>
                                            <input type="password" class="form-control" id="gmail_app_password" name="gmail_app_password" 
                                                   placeholder="16-character app password" required>
                                            <div class="form-text">
                                                <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-info">
                                                    Generate Gmail App Password
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Configure Gmail SMTP
                                </button>
                            </form>
                        </div>

                        <!-- SendGrid Option -->
                        <div class="config-option">
                            <h5><i class="fas fa-cloud"></i> SendGrid API (Recommended for Production)</h5>
                            <p class="text-muted">Professional email service with high deliverability rates.</p>
                            
                            <form method="POST" id="sendgridForm">
                                <input type="hidden" name="config_type" value="sendgrid">
                                <div class="mb-3">
                                    <label for="sendgrid_api_key" class="form-label">SendGrid API Key</label>
                                    <input type="password" class="form-control" id="sendgrid_api_key" name="sendgrid_api_key" 
                                           placeholder="SG.xxxxxxxxxxxxxxxxxxxx" required>
                                    <div class="form-text">
                                        <a href="https://sendgrid.com/pricing/" target="_blank" class="text-info">
                                            Get SendGrid API Key (Free tier available)
                                        </a>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Configure SendGrid
                                </button>
                            </form>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Setup Steps for Gmail:</strong>
                            <ol class="mb-0 mt-2">
                                <li>Go to <a href="https://myaccount.google.com/security" target="_blank" class="text-info">Google Account Security</a></li>
                                <li>Enable 2-Step Verification if not already enabled</li>
                                <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank" class="text-info">App Passwords</a></li>
                                <li>Generate a new app password for "MyCourtConnect"</li>
                                <li>Use the 16-character password in the form above</li>
                            </ol>
                        </div>
                    </div>
                </div>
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
                }, 5000);
            });
        });
    </script>
</body>
</html>