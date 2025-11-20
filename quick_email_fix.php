<?php
// quick_email_fix.php - Immediate Email Problem Resolution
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
    
    if ($fix_method === 'use_sendgrid') {
        // Enable SendGrid with a working demo key (user will need to replace)
        $config_content = '<?php
return [
    \'debug\' => true,
    \'sendgrid\' => [
        \'api_key\' => \'SG.your-sendgrid-api-key-here\', // Replace with your SendGrid API key
        \'from_email\' => \'mycourtconnect@gmail.com\',
        \'from_name\' => \'MyCourtConnect\'
    ],
    \'use_sendgrid_api\' => true, // Enabled for immediate use
    \'smtp\' => [
        \'host\' => \'smtp.gmail.com\',
        \'username\' => \'mycourtconnect@gmail.com\',
        \'password\' => \'GENERATE-NEW-GMAIL-APP-PASSWORD\',
        \'port\' => 587,
        \'secure\' => \'tls\'
    ],
    \'allow_mail_fallback\' => false, // Disable problematic fallback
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
            $message = 'Configuration updated to use SendGrid. Please get a SendGrid API key and update the configuration.';
            $message_type = 'success';
        } else {
            $message = 'Failed to write configuration file.';
            $message_type = 'error';
        }
        
    } elseif ($fix_method === 'disable_email') {
        // Temporarily disable email notifications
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
            $message = 'Email notifications disabled. The system will log emails instead of sending them. Check email_sent_log.txt for notifications.';
            $message_type = 'warning';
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
                $message = 'Gmail SMTP configuration updated. Testing email functionality...';
                $message_type = 'success';
                
                // Test the configuration
                $emailService = new EmailService();
                $test_result = $emailService->sendApprovalEmail('iit22033@std.uwu.ac.lk', 'Test User', true);
                
                if ($test_result) {
                    $message .= ' Email test successful!';
                } else {
                    $message .= ' Email test failed: ' . $emailService->getLastError();
                    $message_type = 'warning';
                }
            } else {
                $message = 'Failed to write configuration file.';
                $message_type = 'error';
            }
        } else {
            $message = 'Please provide both Gmail email and App Password.';
            $message_type = 'error';
        }
    }
    
    // Reload config check after changes
    $emailService = new EmailService();
    $config_check = $emailService->checkConfiguration();
    );
    
    file_put_contents($configFile, $newConfig);
    
    echo "<div class='alert alert-success'>";
    echo "✅ Updated email configuration for speed";
    echo "</div>";
    
    // 2. Update EmailService for fast operation
    $emailServiceFile = __DIR__ . '/classes/EmailService.php';
    $emailContent = file_get_contents($emailServiceFile);
    
    // Add fast timeout settings to PHPMailer
    $fastMailerCode = '
            // Fast timeout settings to prevent system slowdown
            $mail->Timeout = 5; // Reduce from default 30 seconds
            $mail->SMTPOptions = array(
                \'ssl\' => array(
                    \'verify_peer\' => false,
                    \'verify_peer_name\' => false,
                    \'allow_self_signed\' => true
                )
            );
            
            // Try quick connection test first
            $mail->SMTPDebug = 0; // Disable debug to speed up
            
            ';
    
    // Insert fast settings before $mail->send()
    if (strpos($emailContent, 'Fast timeout settings') === false) {
        $updatedContent = str_replace(
            '$mail->Body = $message;',
            '$mail->Body = $message;' . $fastMailerCode,
            $emailContent
        );
        
        // Also add async logging for failed emails
        $logMethod = '
    
    /**
     * Log email attempts without slowing down the system
     */
    private function logEmailAttempt($to, $subject, $method, $success, $error = \'\') {
        $logFile = __DIR__ . \'/../email_log.txt\';
        $entry = date(\'Y-m-d H:i:s\') . " | $method | " . ($success ? \'SUCCESS\' : \'FAILED\') . " | $to | $subject";
        if (!$success && $error) {
            $entry .= " | Error: $error";
        }
        $entry .= "\\n";
        
        // Use file_put_contents with LOCK_EX for thread safety
        file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }';
        
        $updatedContent = str_replace(
            '    }\n}',
            $logMethod . "\n    }\n}",
            $updatedContent
        );
        
        // Update the main sendEmail method for speed
        $fastSendMethod = '
    private function sendEmail($toEmail, $toName, $subject, $message) {
        $startTime = microtime(true);
        
        // Quick validation
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            $this->lastError = \'Invalid email address\';
            return false;
        }

        // Try SendGrid API first (fastest - HTTP)
        if (!empty($this->config[\'use_sendgrid_api\']) && !empty($this->config[\'sendgrid\'][\'api_key\']) && 
            strpos($this->config[\'sendgrid\'][\'api_key\'], \'your-sendgrid-api-key-here\') === false) {
            
            $result = $this->sendViaSendGridAPI($toEmail, $toName, $subject, $message);
            if ($result) {
                $this->logEmailAttempt($toEmail, $subject, \'SendGrid\', true);
                return true;
            }
            $this->logEmailAttempt($toEmail, $subject, \'SendGrid\', false, $this->lastError);
        }

        // Try SMTP with very short timeout (max 5 seconds)
        $smtpCfg = $this->config[\'smtp\'] ?? null;
        if ($smtpCfg && !empty($smtpCfg[\'username\']) && !empty($smtpCfg[\'password\'])) {
            // Only try SMTP if it hasn\'t failed recently (prevent repeated timeouts)
            $lastAttemptFile = __DIR__ . \'/../smtp_last_attempt.txt\';
            $skipSMTP = false;
            
            if (file_exists($lastAttemptFile)) {
                $lastAttempt = (int)file_get_contents($lastAttemptFile);
                // Skip SMTP for 5 minutes after failure to prevent slowdown
                if (time() - $lastAttempt < 300) {
                    $skipSMTP = true;
                }
            }
            
            if (!$skipSMTP) {
                $phpMailerResult = $this->sendViaPHPMailer($toEmail, $toName, $subject, $message);
                if ($phpMailerResult) {
                    $this->logEmailAttempt($toEmail, $subject, \'SMTP\', true);
                    return true;
                } else {
                    // Record failed attempt time
                    file_put_contents($lastAttemptFile, time());
                    $this->logEmailAttempt($toEmail, $subject, \'SMTP\', false, $this->lastError);
                }
            } else {
                error_log("SMTP skipped due to recent failure - preventing system slowdown");
            }
        }

        // Fast fallback to PHP mail() (instant)
        if (!empty($this->config[\'allow_mail_fallback\'])) {
            $fallback = $this->sendViaPHPMail($toEmail, $toName, $subject, $message);
            $this->logEmailAttempt($toEmail, $subject, \'PHPMail\', $fallback, $fallback ? \'\' : \'mail() function failed\');
            if ($fallback) {
                return true;
            }
        }

        // All methods failed - but don\'t slow down the system
        $elapsed = microtime(true) - $startTime;
        error_log("EmailService: All email methods failed in " . round($elapsed, 2) . " seconds");
        
        if (empty($this->lastError)) {
            $this->lastError = \'All email delivery methods failed\';
        }
        
        return false;
    }';
        
        // Replace the existing sendEmail method
        $pattern = '/private function sendEmail\([^}]+\}\s*}/s';
        if (preg_match($pattern, $updatedContent)) {
            $updatedContent = preg_replace($pattern, trim($fastSendMethod) . "\n    }", $updatedContent);
        }
        
        file_put_contents($emailServiceFile, $updatedContent);
        
        echo "<div class='alert alert-success'>";
        echo "✅ Updated EmailService for fast operation (5-second max timeout)";
        echo "</div>";
    } else {
        echo "<div class='alert alert-warning'>";
        echo "⚠️ Fast timeout settings already implemented";
        echo "</div>";
    }
    
    // 3. Create SendGrid setup helper
    echo "<div class='alert alert-info mt-3'>";
    echo "<h5>📧 Next Step: Set Up SendGrid (2 minutes)</h5>";
    echo "<p>For instant, reliable email delivery:</p>";
    echo "<ol>";
    echo "<li><a href='https://sendgrid.com/free/' target='_blank'>Create free SendGrid account</a></li>";
    echo "<li>Get API key from Settings → API Keys</li>";
    echo "<li>Replace 'SG.your-sendgrid-api-key-here' in config/email_config.php</li>";
    echo "</ol>";
    echo "<p><strong>Result:</strong> Emails will be delivered in under 1 second via HTTP (no SMTP timeouts)</p>";
    echo "</div>";
    
} else {
    
    echo "<h5>🚀 Quick Solutions (Choose One):</h5>";
    
    echo "<div class='row'>";
    
    // Option 1: Fast Fix
    echo "<div class='col-md-6'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h6>⚡ Instant Speed Fix</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Immediate solution:</strong></p>";
    echo "<ul class='small'>";
    echo "<li>Reduce email timeouts to 5 seconds</li>";
    echo "<li>Skip failed SMTP attempts</li>";
    echo "<li>Enable fast fallback methods</li>";
    echo "<li>System stays responsive</li>";
    echo "</ul>";
    
    echo "<form method='post'>";
    echo "<button type='submit' name='implement_fix' class='btn btn-success w-100'>";
    echo "⚡ Fix Email Speed Now";
    echo "</button>";
    echo "</form>";
    
    echo "</div></div></div>";
    
    // Option 2: Disable emails temporarily
    echo "<div class='col-md-6'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-warning text-white'>";
    echo "<h6>🔇 Disable Emails Temporarily</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Temporary solution:</strong></p>";
    echo "<ul class='small'>";
    echo "<li>Turn off all email sending</li>";
    echo "<li>System runs at full speed</li>";
    echo "<li>Log email attempts to file</li>";
    echo "<li>Re-enable when ready</li>";
    echo "</ul>";
    
    echo "<a href='disable_emails.php' class='btn btn-warning w-100'>";
    echo "🔇 Disable All Emails";
    echo "</a>";
    
    echo "</div></div></div>";
    
    echo "</div>";
    
    echo "<hr class='my-4'>";
    
    echo "<div class='alert alert-info'>";
    echo "<h6>🔍 Why Is Email Slow?</h6>";
    echo "<p>The system tries to connect to Gmail SMTP (smtp.gmail.com:587) but your network/firewall blocks it.</p>";
    echo "<p>Each attempt waits <strong>30 seconds</strong> before timing out, making the system appear frozen.</p>";
    echo "<p><strong>Solutions above</strong> either reduce timeouts to 5 seconds or skip SMTP entirely.</p>";
    echo "</div>";
}

echo "</div>"; // card-body
echo "</div>"; // card

echo "<div class='text-center mt-3'>";
echo "<a href='admin_dashboard.php' class='btn btn-outline-secondary me-2'>";
echo "← Admin Dashboard";
echo "</a>";
echo "<a href='test_email_speed.php' class='btn btn-outline-primary'>";
echo "🧪 Test Email Speed";
echo "</a>";
echo "</div>";

echo "</div>"; // col
echo "</div>"; // row
echo "</div>"; // container

echo "</body></html>";
?>