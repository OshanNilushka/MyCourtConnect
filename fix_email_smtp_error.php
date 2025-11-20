<?php
/**
 * SMTP Email Error Fix - Step by Step Solution
 * This script provides the exact steps to fix the SMTP authentication error
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix SMTP Email Error - MyCourtConnect</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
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
        .error-box {
            background: #ffebee;
            border-left: 4px solid #f44336;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .success-box {
            background: #e8f5e8;
            border-left: 4px solid #4caf50;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .step {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 20px;
            margin: 15px 0;
        }
        .step h3 {
            color: #007bff;
            margin-top: 0;
        }
        .code-block {
            background: #f8f8f8;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            overflow-x: auto;
            margin: 10px 0;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
        }
        .btn-success { background: #28a745; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-danger { background: #dc3545; }
        ul li {
            margin: 8px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix SMTP Email Error</h1>
        <p><strong>Error:</strong> "SMTP send failed (PHPMailer). Check credentials and network connectivity."</p>

        <div class="error-box">
            <h4>🚨 Root Cause Identified:</h4>
            <p>The Gmail App Password in your email configuration is set to a placeholder value: <code>'GENERATE-NEW-GMAIL-APP-PASSWORD'</code></p>
            <p>Gmail requires a valid App Password for SMTP authentication when using 2-Factor Authentication.</p>
        </div>

        <div class="step">
            <h3>Step 1: Generate Gmail App Password</h3>
            <p>You need to generate a new Gmail App Password for the account: <strong>mycourtconnect@gmail.com</strong></p>
            
            <ol>
                <li>Go to <a href="https://myaccount.google.com/security" target="_blank">Google Account Security</a></li>
                <li>Make sure <strong>2-Factor Authentication is enabled</strong> (required for App Passwords)</li>
                <li>Click on <strong>"App passwords"</strong> or <strong>"2-Step Verification"</strong></li>
                <li>Click <strong>"App passwords"</strong></li>
                <li>Select <strong>"Mail"</strong> and <strong>"Other (custom name)"</strong></li>
                <li>Name it: <strong>"MyCourtConnect SMTP"</strong></li>
                <li>Click <strong>"Generate"</strong></li>
                <li>Copy the 16-character password (example: <code>abcd efgh ijkl mnop</code>)</li>
            </ol>

            <div class="warning-box">
                <strong>⚠️ Important:</strong> Save this password immediately! Google will only show it once.
            </div>
        </div>

        <div class="step">
            <h3>Step 2: Update Email Configuration</h3>
            <p>Replace the placeholder password in your configuration file:</p>
            
            <p><strong>File:</strong> <code>config/email_config.php</code></p>
            
            <h4>Current (Broken) Configuration:</h4>
            <div class="code-block">
'smtp' => [
    'host' => 'smtp.gmail.com',
    'username' => 'mycourtconnect@gmail.com',
    'password' => 'GENERATE-NEW-GMAIL-APP-PASSWORD', // ❌ This is why it fails!
    'port' => 587,
    'secure' => 'tls'
],
            </div>

            <h4>New (Working) Configuration:</h4>
            <div class="code-block">
'smtp' => [
    'host' => 'smtp.gmail.com',
    'username' => 'mycourtconnect@gmail.com',
    'password' => 'abcd efgh ijkl mnop', // ✅ Replace with your actual App Password
    'port' => 587,
    'secure' => 'tls'
],
            </div>

            <p><strong>Replace <code>abcd efgh ijkl mnop</code> with your actual 16-character App Password from Step 1.</strong></p>
        </div>

        <div class="step">
            <h3>Step 3: Quick Fix Options</h3>
            
            <h4>Option A: Use the Configuration Helper</h4>
            <p>We've provided a helper tool to update the configuration:</p>
            <a href="email_config_fix.php" class="btn btn-success" target="_blank">🔧 Open Email Config Helper</a>
            
            <h4>Option B: Manual Edit</h4>
            <ol>
                <li>Open <code>config/email_config.php</code> in your text editor</li>
                <li>Find the line: <code>'password' => 'GENERATE-NEW-GMAIL-APP-PASSWORD',</code></li>
                <li>Replace it with: <code>'password' => 'YOUR-ACTUAL-APP-PASSWORD',</code></li>
                <li>Save the file</li>
            </ol>
        </div>

        <div class="step">
            <h3>Step 4: Test Email Functionality</h3>
            <p>After updating the password, test if emails work:</p>
            
            <a href="email_test_simple.php" class="btn btn-warning" target="_blank">📧 Test Email Sending</a>
            <a href="email_diagnostic.php" class="btn btn-warning" target="_blank">🔍 Run Email Diagnostics</a>
            
            <p>Or test by approving another lawyer account to see if the email sends successfully.</p>
        </div>

        <div class="success-box">
            <h4>✅ Expected Result After Fix:</h4>
            <ul>
                <li>Lawyer approval emails will be sent automatically</li>
                <li>No more "SMTP send failed" errors</li>
                <li>Lawyers will receive professional approval emails immediately</li>
                <li>System will log "PHPMailer SUCCESS" instead of errors</li>
            </ul>
        </div>

        <div class="step">
            <h3>🔧 Current Configuration Status</h3>
            <?php
            // Check current configuration
            $configPath = __DIR__ . '/config/email_config.php';
            if (file_exists($configPath)) {
                $config = include $configPath;
                $smtp = $config['smtp'] ?? [];
                
                echo "<div class='code-block'>";
                echo "Configuration File: EXISTS ✅<br>";
                echo "SMTP Host: " . ($smtp['host'] ?? 'NOT SET') . "<br>";
                echo "SMTP Username: " . ($smtp['username'] ?? 'NOT SET') . "<br>";
                
                if (!empty($smtp['password'])) {
                    if ($smtp['password'] === 'GENERATE-NEW-GMAIL-APP-PASSWORD') {
                        echo "SMTP Password: <span style='color: red;'>❌ PLACEHOLDER - NEEDS REPLACEMENT</span><br>";
                    } elseif (strlen($smtp['password']) === 16 || strlen($smtp['password']) === 19) { // 16 chars or 16 with spaces
                        echo "SMTP Password: <span style='color: green;'>✅ LOOKS LIKE VALID APP PASSWORD</span><br>";
                    } else {
                        echo "SMTP Password: <span style='color: orange;'>⚠️ SET BUT MAY BE INVALID (wrong length)</span><br>";
                    }
                } else {
                    echo "SMTP Password: <span style='color: red;'>❌ NOT SET</span><br>";
                }
                echo "</div>";
                
                // Show specific error for the reported lawyer
                if ($smtp['password'] === 'GENERATE-NEW-GMAIL-APP-PASSWORD') {
                    echo "<div class='error-box'>";
                    echo "<strong>This is why the email to iit22033@std.uwu.ac.lk failed!</strong><br>";
                    echo "The system detected the placeholder password and refused to attempt authentication to prevent account lockout.";
                    echo "</div>";
                }
            } else {
                echo "<div class='error-box'>Configuration file not found at: $configPath</div>";
            }
            ?>
        </div>

        <div class="step">
            <h3>📋 Troubleshooting Checklist</h3>
            <ul>
                <li>✅ Gmail account (mycourtconnect@gmail.com) exists and is accessible</li>
                <li>❓ 2-Factor Authentication enabled on Gmail account</li>
                <li>❌ Valid Gmail App Password generated and configured</li>
                <li>✅ SMTP settings are correct (smtp.gmail.com:587)</li>
                <li>✅ EmailService.php has proper error handling</li>
                <li>❓ Internet connection allows SMTP on port 587</li>
            </ul>
        </div>

        <div class="warning-box">
            <h4>🚨 Security Note:</h4>
            <p>Never share your Gmail App Password. It provides full access to send emails from your account. 
               If compromised, revoke it immediately and generate a new one.</p>
        </div>

        <hr>
        <p><small>Generated on <?php echo date('Y-m-d H:i:s'); ?> | MyCourtConnect Email System Diagnostics</small></p>
    </div>
</body>
</html>