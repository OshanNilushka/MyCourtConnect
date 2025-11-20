<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Manual email send for approved lawyer
$lawyerEmail = 'iit22033@std.uwu.ac.lk';
$lawyerName = 'Approved Lawyer'; // You can update this with the actual name

$message = '';
$messageType = '';

// Check if we should send the approval email
if (isset($_POST['send_approval']) && $_POST['send_approval'] === 'yes') {
    require_once __DIR__ . '/classes/EmailService.php';
    
    $emailService = new EmailService();
    
    // Check configuration first
    $configCheck = $emailService->checkConfiguration();
    
    if ($configCheck['status'] === 'error') {
        $message = "❌ Email configuration error: " . $configCheck['message'];
        $messageType = 'error';
    } else {
        // Try to send the approval email
        $emailSent = $emailService->sendApprovalEmail($lawyerEmail, $lawyerName, true);
        
        if ($emailSent) {
            $message = "✅ Approval email sent successfully to " . $lawyerEmail;
            $messageType = 'success';
        } else {
            $error = $emailService->getLastError();
            $message = "❌ Email failed to send. Error: " . $error;
            $messageType = 'error';
        }
    }
}

// Get current configuration status
require_once __DIR__ . '/classes/EmailService.php';
$emailService = new EmailService();
$configStatus = $emailService->checkConfiguration();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Email Send - MyCourtConnect</title>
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
            background: #ffc107;
            color: #212529;
            padding: 20px;
            text-align: center;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        .alert {
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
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
        .alert-warning {
            background: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }
        .alert-info {
            background: #d1ecf1;
            border-color: #17a2b8;
            color: #0c5460;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 16px;
            margin: 10px 5px 10px 0;
        }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn:hover { opacity: 0.9; }
        .lawyer-info {
            background: #e3f2fd;
            border: 2px solid #2196f3;
            border-radius: 5px;
            padding: 20px;
            margin: 20px 0;
        }
        .config-status {
            margin: 20px 0;
            padding: 15px;
            border-radius: 5px;
        }
        pre {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 3px;
            overflow-x: auto;
            font-size: 13px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📧 Manual Email Send</h1>
            <p>Send approval email to approved lawyer</p>
        </div>

        <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <div class="lawyer-info">
            <h3>👨‍⚖️ Approved Lawyer Details</h3>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($lawyerEmail); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($lawyerName); ?></p>
            <p><strong>Status:</strong> <span style="color: #28a745; font-weight: bold;">✅ APPROVED</span></p>
        </div>

        <!-- Configuration Status -->
        <div class="config-status alert-<?php echo $configStatus['status'] === 'success' ? 'success' : 'error'; ?>">
            <h3>⚙️ Email Configuration Status</h3>
            <p><strong><?php echo $configStatus['status'] === 'success' ? '✅' : '❌'; ?> <?php echo htmlspecialchars($configStatus['message']); ?></strong></p>
            
            <?php if (!empty($configStatus['details'])): ?>
            <ul>
                <?php foreach ($configStatus['details'] as $detail): ?>
                <li><?php echo htmlspecialchars($detail); ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <?php if ($configStatus['status'] === 'error'): ?>
        <!-- Configuration Fix Required -->
        <div class="alert alert-warning">
            <h3>🔧 Configuration Fix Required</h3>
            <p>Before you can send emails, you need to fix the email configuration:</p>
            <ol>
                <li><strong>Generate Gmail App Password:</strong> Visit <a href="https://myaccount.google.com/security" target="_blank">Google Security Settings</a></li>
                <li><strong>Update Configuration:</strong> Use the configuration helper below</li>
                <li><strong>Test Email:</strong> Verify emails work before sending to lawyer</li>
            </ol>
            
            <a href="email_config_fix.php" class="btn btn-danger">🔧 Fix Email Configuration Now</a>
        </div>
        <?php else: ?>
        <!-- Send Email Form -->
        <form method="POST" action="">
            <div class="alert alert-info">
                <h3>📤 Send Approval Email</h3>
                <p>The email configuration looks good. You can now send the approval email to the lawyer:</p>
                
                <button type="submit" name="send_approval" value="yes" class="btn btn-success">
                    📧 Send Approval Email Now
                </button>
            </div>
        </form>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #dee2e6;">
            <h3>🛠️ Quick Actions</h3>
            <a href="email_config_fix.php" class="btn btn-warning">⚙️ Fix Email Config</a>
            <a href="email_test_simple.php" class="btn btn-primary">🧪 Test Email</a>
            <a href="admin_lawyers.php" class="btn btn-primary">👨‍⚖️ Manage Lawyers</a>
            <a href="admin_dashboard.php" class="btn" style="background: #6c757d; color: white;">🏠 Admin Dashboard</a>
        </div>

        <!-- Help Section -->
        <div class="alert alert-info">
            <h3>💡 Need Help?</h3>
            <p><strong>The issue:</strong> Your SMTP password is set to a placeholder value instead of a real Gmail App Password.</p>
            <p><strong>The solution:</strong></p>
            <ol>
                <li>Generate a Gmail App Password (requires 2FA enabled)</li>
                <li>Update the configuration using the Fix Email Config tool</li>
                <li>Test the email functionality</li>
                <li>Return here to send the approval email</li>
            </ol>
        </div>
    </div>
</body>
</html>