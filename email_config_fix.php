<?php
/**
 * Quick Email Configuration Fix for MyCourtConnect
 */

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_config'])) {
    $gmail_email = trim($_POST['gmail_email'] ?? '');
    $gmail_password = trim($_POST['gmail_password'] ?? '');
    
    if (!empty($gmail_email) && !empty($gmail_password) && filter_var($gmail_email, FILTER_VALIDATE_EMAIL)) {
        $configPath = __DIR__ . '/config/email_config.php';
        
        // Create config directory if it doesn't exist
        if (!is_dir(dirname($configPath))) {
            mkdir(dirname($configPath), 0755, true);
        }
        
        $config = [
            'debug' => false,
            'sendgrid' => [
                'api_key' => '',
                'from_email' => $gmail_email,
                'from_name' => 'MyCourtConnect'
            ],
            'use_sendgrid_api' => false,
            'smtp' => [
                'host' => 'smtp.gmail.com',
                'username' => $gmail_email,
                'password' => $gmail_password,
                'port' => 587,
                'secure' => 'tls'
            ],
            'allow_mail_fallback' => false,
            'company_info' => [
                'name' => 'MyCourtConnect (Pvt) Ltd',
                'address' => 'No. 45/2, Galle Road',
                'city' => 'Colombo 03',
                'postal_code' => '00300',
                'country' => 'Sri Lanka',
                'phone' => '+94-11-234-5678',
                'support_email' => 'support@mycourtconnect.local',
                'registration' => 'PV 12345 (Registered in Sri Lanka)'
            ]
        ];
        
        $configContent = "<?php\n// Email configuration for MyCourtConnect\nreturn " . var_export($config, true) . ";\n?>";
        
        if (file_put_contents($configPath, $configContent)) {
            $message = "✅ Email configuration updated successfully! You can now test email sending.";
            $messageType = "success";
        } else {
            $message = "❌ Failed to save configuration. Check file permissions.";
            $messageType = "error";
        }
    } else {
        $message = "❌ Please provide a valid Gmail address and App Password.";
        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Configuration Fix - MyCourtConnect</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            max-width: 700px; 
            margin: 0 auto; 
            padding: 20px; 
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            background: #dc3545;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            border-left: 5px solid;
        }
        .alert-success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        .alert-error {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .alert-info {
            background: #d1ecf1;
            border-color: #17a2b8;
            color: #0c5460;
        }
        .form-group {
            margin: 20px 0;
        }
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #495057;
        }
        .form-group input {
            width: 100%;
            max-width: 400px;
            padding: 12px;
            border: 2px solid #ced4da;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px 5px 10px 0;
        }
        .btn:hover {
            background: #0056b3;
        }
        .btn-test {
            background: #28a745;
        }
        .btn-test:hover {
            background: #1e7e34;
        }
        .steps {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
        .steps h3 {
            margin-top: 0;
            color: #495057;
        }
        .steps ol li {
            margin: 10px 0;
        }
        .problem-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔧 Email Configuration Fix</h1>
            <p>Fix SMTP send failed (PHPMailer) error</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="problem-box">
            <h3>🚨 Problem Detected</h3>
            <p><strong>Current Issue:</strong> Your SMTP password is set to a placeholder: <code>GENERATE-NEW-GMAIL-APP-PASSWORD</code></p>
            <p><strong>Solution:</strong> Generate a real Gmail App Password and update the configuration below.</p>
        </div>

        <div class="steps">
            <h3>📋 How to Generate Gmail App Password</h3>
            <ol>
                <li><strong>Go to Gmail Security:</strong> <a href="https://myaccount.google.com/security" target="_blank">https://myaccount.google.com/security</a></li>
                <li><strong>Enable 2-Factor Authentication</strong> (if not already enabled)</li>
                <li><strong>Search for "App passwords"</strong> in the security page</li>
                <li><strong>Generate a new app password</strong> for "Mail"</li>
                <li><strong>Copy the 16-character password</strong> (format: xxxx xxxx xxxx xxxx)</li>
                <li><strong>Enter it in the form below</strong> and click "Update Configuration"</li>
            </ol>
        </div>

        <form method="POST" action="">
            <h3>⚙️ Update Email Configuration</h3>
            
            <div class="form-group">
                <label for="gmail_email">Gmail Address:</label>
                <input type="email" 
                       id="gmail_email" 
                       name="gmail_email" 
                       placeholder="yourname@gmail.com"
                       value="mycourtconnect@gmail.com"
                       required>
            </div>
            
            <div class="form-group">
                <label for="gmail_password">Gmail App Password (16 characters):</label>
                <input type="password" 
                       id="gmail_password" 
                       name="gmail_password" 
                       placeholder="xxxx xxxx xxxx xxxx"
                       required>
                <small style="color: #6c757d; display: block; margin-top: 5px;">
                    Enter the 16-character app password from Google (spaces are optional)
                </small>
            </div>
            
            <button type="submit" name="update_config" class="btn">💾 Update Configuration</button>
        </form>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6;">
            <h3>🧪 Test After Configuration</h3>
            <p>After updating the configuration, test if emails are working:</p>
            <a href="test_email.php" class="btn btn-test">📧 Test Email Sending</a>
            <a href="admin_dashboard.php" class="btn" style="background: #6c757d;">Return to Admin</a>
        </div>

        <div class="alert alert-info">
            <strong>💡 Important:</strong>
            <ul style="margin: 10px 0;">
                <li>Use Gmail App Passwords, not your regular Gmail password</li>
                <li>2-Factor Authentication must be enabled on your Gmail account</li>
                <li>App Passwords are more secure for SMTP authentication</li>
                <li>You can generate multiple App Passwords for different applications</li>
            </ul>
        </div>
    </div>
</body>
</html>