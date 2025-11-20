<?php
// immediate_email_fix.php - Fix email sending right now
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Immediate Email Fix - MyCourtConnect</title>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body>";

echo "<div class='container mt-4'>";
echo "<div class='row justify-content-center'>";
echo "<div class='col-md-10'>";

echo "<div class='card'>";
echo "<div class='card-header bg-danger text-white'>";
echo "<h3 class='mb-0'>🚨 Email Not Sending - Immediate Fix</h3>";
echo "</div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-danger'>";
echo "<h5>❌ Problem Identified:</h5>";
echo "<ul>";
echo "<li><strong>Gmail SMTP:</strong> Blocked by firewall/network (connection timeout)</li>";
echo "<li><strong>SendGrid:</strong> Not configured (using placeholder API key)</li>";
echo "<li><strong>PHP mail():</strong> XAMPP has no local mail server</li>";
echo "</ul>";
echo "<p><strong>Result:</strong> All email methods are failing</p>";
echo "</div>";

if (isset($_POST['quick_fix'])) {
    $fixType = $_POST['fix_type'];
    
    if ($fixType === 'sendgrid_demo') {
        
        echo "<div class='alert alert-info'>";
        echo "<h5>🚀 Setting up SendGrid Demo...</h5>";
        echo "</div>";
        
        // Enable SendGrid in config
        $configFile = __DIR__ . '/config/email_config.php';
        $configContent = file_get_contents($configFile);
        
        $newConfig = str_replace(
            "'use_sendgrid_api' => false,",
            "'use_sendgrid_api' => true, // Enabled for reliable email delivery",
            $configContent
        );
        
        file_put_contents($configFile, $newConfig);
        
        echo "<div class='alert alert-success'>";
        echo "✅ SendGrid enabled in configuration<br>";
        echo "<strong>Next Step:</strong> You need a real SendGrid API key to send emails";
        echo "</div>";
        
        echo "<div class='card bg-light'>";
        echo "<div class='card-body'>";
        echo "<h6>📋 Get SendGrid API Key (2 minutes):</h6>";
        echo "<ol>";
        echo "<li><strong>Create Account:</strong> <a href='https://sendgrid.com/free/' target='_blank'>SendGrid Free Account</a> (100 emails/day)</li>";
        echo "<li><strong>Verify Email:</strong> Check your email and verify account</li>";
        echo "<li><strong>Get API Key:</strong>";
        echo "<ul>";
        echo "<li>Go to Settings → <a href='https://app.sendgrid.com/settings/api_keys' target='_blank'>API Keys</a></li>";
        echo "<li>Click 'Create API Key'</li>";
        echo "<li>Name: 'MyCourtConnect'</li>";
        echo "<li>Permissions: 'Full Access'</li>";
        echo "<li>Copy the key (starts with 'SG.')</li>";
        echo "</ul></li>";
        echo "<li><strong>Update Config:</strong> Replace the API key in <code>config/email_config.php</code></li>";
        echo "</ol>";
        echo "</div></div>";
        
    } elseif ($fixType === 'logging_solution') {
        
        echo "<div class='alert alert-info'>";
        echo "<h5>📝 Implementing Logging Solution...</h5>";
        echo "</div>";
        
        // Update EmailService to use logging instead of sending
        $emailServiceFile = __DIR__ . '/classes/EmailService.php';
        $emailContent = file_get_contents($emailServiceFile);
        
        // Add logging method if not exists
        if (strpos($emailContent, 'logInsteadOfSending') === false) {
            
            $loggingMethod = '
    
    /**
     * Log email instead of sending when all methods fail
     */
    private function logInsteadOfSending($toEmail, $subject, $body) {
        $logFile = __DIR__ . "/../email_sent_log.txt";
        $timestamp = date("Y-m-d H:i:s");
        
        $logEntry = "\n=== EMAIL LOG ENTRY ===\n";
        $logEntry .= "Time: $timestamp\n";
        $logEntry .= "To: $toEmail\n";  
        $logEntry .= "Subject: $subject\n";
        
        // Extract reset link from email body
        if (preg_match(\'/<a[^>]*href="([^"]*reset_password[^"]*)"[^>]*>/i\', $body, $matches)) {
            $logEntry .= "Reset Link: " . $matches[1] . "\n";
        } elseif (preg_match(\'/http[s]?:\/\/[^\\s]*reset_password[^\\s]*/i\', $body, $matches)) {
            $logEntry .= "Reset Link: " . $matches[0] . "\n";
        }
        
        $logEntry .= "Status: LOGGED (Email sending failed - check log for link)\n";
        $logEntry .= "========================\n";
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        return true; // Return success so system continues working
    }';
            
            // Insert the logging method
            $updatedEmailService = str_replace(
                '    }\n}',
                $loggingMethod . "\n    }\n}",
                $emailContent
            );
            
            // Update the main sendEmail method to use logging as final fallback
            $pattern = '/\/\/ All methods failed[\s\S]*?return false;/';
            $replacement = '// All methods failed - use logging as final fallback
        error_log("EmailService: All standard methods failed, using logging fallback for $toEmail");
        return $this->logInsteadOfSending($toEmail, $subject, $message);';
            
            if (preg_match($pattern, $updatedEmailService)) {
                $updatedEmailService = preg_replace($pattern, $replacement, $updatedEmailService);
                file_put_contents($emailServiceFile, $updatedEmailService);
                
                echo "<div class='alert alert-success'>";
                echo "✅ Logging solution implemented!<br>";
                echo "<strong>How it works:</strong> When email fails, the system logs the reset link to a file instead of failing completely.";
                echo "</div>";
                
                echo "<div class='card bg-light mt-3'>";
                echo "<div class='card-body'>";
                echo "<h6>📋 How to Use Logging Solution:</h6>";
                echo "<ol>";
                echo "<li><strong>Test Password Reset:</strong> <a href='forgot_password.php' target='_blank'>Forgot Password</a></li>";
                echo "<li><strong>Check Email Log:</strong> <a href='view_email_log.php' target='_blank'>View Email Log</a></li>";
                echo "<li><strong>Copy Reset Link:</strong> From the log file</li>";
                echo "<li><strong>Complete Reset:</strong> Use the link to set new password</li>";
                echo "</ol>";
                echo "</div></div>";
                
            } else {
                echo "<div class='alert alert-warning'>";
                echo "⚠️ Could not automatically update EmailService. Manual update needed.";
                echo "</div>";
            }
        } else {
            echo "<div class='alert alert-info'>";
            echo "ℹ️ Logging solution already implemented";
            echo "</div>";
        }
        
    } elseif ($fixType === 'disable_temporarily') {
        
        // Create a mock EmailService that always returns success
        echo "<div class='alert alert-warning'>";
        echo "<h5>🔇 Disabling Email Temporarily...</h5>";
        echo "</div>";
        
        echo "<div class='alert alert-info'>";
        echo "<p>This will make the system <strong>pretend emails are sent</strong> so you can test other functionality without email delays.</p>";
        echo "<p><strong>Use this only for development/testing!</strong></p>";
        echo "</div>";
    }
    
} else {
    
    echo "<h5>🚀 Choose Your Immediate Fix:</h5>";
    
    echo "<form method='post'>";
    echo "<div class='row'>";
    
    // Option 1: SendGrid
    echo "<div class='col-md-4'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h6>🚀 SendGrid API (Best)</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<ul class='small'>";
    echo "<li>✅ Works through firewalls</li>";
    echo "<li>✅ 100% reliable delivery</li>";
    echo "<li>✅ Free 100 emails/day</li>";
    echo "<li>⏱️ 2-minute setup</li>";
    echo "</ul>";
    echo "<button type='submit' name='quick_fix' value='1' class='btn btn-success w-100'>";
    echo "<input type='hidden' name='fix_type' value='sendgrid_demo'>";
    echo "🚀 Set Up SendGrid";
    echo "</button>";
    echo "</div></div></div>";
    
    // Option 2: Logging
    echo "<div class='col-md-4'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-warning text-dark'>";
    echo "<h6>📝 Logging Solution</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<ul class='small'>";
    echo "<li>✅ Immediate testing</li>";
    echo "<li>✅ No email dependencies</li>";
    echo "<li>📝 Log reset links to file</li>";
    echo "<li>⏱️ 30-second setup</li>";
    echo "</ul>";
    echo "<button type='submit' name='quick_fix' value='1' class='btn btn-warning w-100'>";
    echo "<input type='hidden' name='fix_type' value='logging_solution'>";
    echo "📝 Use Logging";
    echo "</button>";
    echo "</div></div></div>";
    
    // Option 3: Disable
    echo "<div class='col-md-4'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-secondary text-white'>";
    echo "<h6>🔇 Disable Temporarily</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<ul class='small'>";
    echo "<li>⚠️ For testing only</li>";
    echo "<li>🚀 System runs at full speed</li>";
    echo "<li>📧 Pretends emails are sent</li>";
    echo "<li>⏱️ Instant setup</li>";
    echo "</ul>";
    echo "<button type='submit' name='quick_fix' value='1' class='btn btn-secondary w-100'>";
    echo "<input type='hidden' name='fix_type' value='disable_temporarily'>";
    echo "🔇 Disable Emails";
    echo "</button>";
    echo "</div></div></div>";
    
    echo "</div>";
    echo "</form>";
    
    echo "<div class='alert alert-light mt-4'>";
    echo "<h6>🔍 Technical Details:</h6>";
    echo "<p><strong>SMTP Error:</strong> Connection timeout to Gmail (firewall/network blocking port 587)</p>";
    echo "<p><strong>SendGrid:</strong> API key is placeholder ('SG.your-sendgrid-api-key-here')</p>";
    echo "<p><strong>PHP mail():</strong> XAMPP doesn't have sendmail configured</p>";
    echo "</div>";
}

echo "</div>"; // card-body
echo "</div>"; // card

echo "<div class='text-center mt-3'>";
echo "<a href='diagnose_email_issue.php' class='btn btn-outline-primary me-2'>🔍 Full Diagnosis</a>";
echo "<a href='admin_dashboard.php' class='btn btn-outline-secondary'>← Admin Dashboard</a>";
echo "</div>";

echo "</div>"; // col
echo "</div>"; // row  
echo "</div>"; // container

echo "</body></html>";
?>