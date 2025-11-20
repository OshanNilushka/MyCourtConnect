<?php
// email_workaround.php - Immediate solution for testing password reset
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Email Workaround - MyCourtConnect</title>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body>";

echo "<div class='container mt-5'>";
echo "<div class='row justify-content-center'>";
echo "<div class='col-md-8'>";

echo "<div class='card'>";
echo "<div class='card-header bg-primary text-white'>";
echo "<h3 class='mb-0'>📧 Email Issue Workaround</h3>";
echo "</div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-info'>";
echo "<h5>🔍 Problem Identified:</h5>";
echo "<p>Your network/firewall is blocking SMTP connections to Gmail (port 587). This is common in corporate networks or with strict antivirus software.</p>";
echo "</div>";

if (isset($_POST['create_workaround'])) {
    
    // Create a temporary solution that logs password reset attempts instead of emailing
    echo "<div class='alert alert-warning'>";
    echo "<h5>🛠️ Implementing Temporary Solution...</h5>";
    echo "</div>";
    
    // Create password reset log file
    $logFile = __DIR__ . '/password_reset_log.txt';
    if (!file_exists($logFile)) {
        file_put_contents($logFile, "Password Reset Log - MyCourtConnect\n");
        file_put_contents($logFile, "=====================================\n", FILE_APPEND);
    }
    
    // Update EmailService to use logging instead of sending when SMTP fails
    $emailServiceFile = __DIR__ . '/classes/EmailService.php';
    if (file_exists($emailServiceFile)) {
        
        $emailService = file_get_contents($emailServiceFile);
        
        // Add logging method
        if (strpos($emailService, 'logPasswordResetRequest') === false) {
            
            $loggingMethod = '
    
    /**
     * Log password reset request when email sending fails
     */
    private function logPasswordResetRequest($to, $token, $resetLink) {
        $logFile = __DIR__ . "/../password_reset_log.txt";
        $timestamp = date("Y-m-d H:i:s");
        
        $logEntry = "\n--- Password Reset Request ---\n";
        $logEntry .= "Time: $timestamp\n";
        $logEntry .= "Email: $to\n";  
        $logEntry .= "Token: $token\n";
        $logEntry .= "Reset Link: $resetLink\n";
        $logEntry .= "Status: EMAIL_FAILED_LOGGED\n";
        $logEntry .= "--------------------------------\n";
        
        file_put_contents($logFile, $logEntry, FILE_APPEND);
        
        return true; // Return success so password reset process continues
    }';
            
            // Insert the logging method
            $updatedEmailService = str_replace(
                '    }\n}', // Find end of class
                $loggingMethod . "\n    }\n}",
                $emailService
            );
            
            // Update the main send method to use logging as fallback
            $pattern = '/public function sendPasswordResetEmail\([^}]+\}/s';
            
            $newSendMethod = '
    public function sendPasswordResetEmail($to, $token, $resetLink = null) {
        if (empty($to) || empty($token)) {
            throw new Exception("Email and token are required");
        }

        $resetLink = $resetLink ?: "http://localhost/MyCourtConnect/reset_password.php?token=" . urlencode($token);
        
        // First try to send email normally
        try {
            $subject = "Password Reset Request - MyCourtConnect";
            $body = $this->getPasswordResetEmailBody($resetLink);
            
            return $this->sendViaPHPMailer($to, $subject, $body);
            
        } catch (Exception $e) {
            // If email fails, log the request instead
            error_log("Email sending failed: " . $e->getMessage() . ". Logging password reset request.");
            
            return $this->logPasswordResetRequest($to, $token, $resetLink);
        }
    }';
            
            if (preg_match($pattern, $updatedEmailService)) {
                $updatedEmailService = preg_replace($pattern, trim($newSendMethod), $updatedEmailService);
                file_put_contents($emailServiceFile, $updatedEmailService);
                
                echo "<div class='alert alert-success'>";
                echo "<h5>✅ Workaround Implemented!</h5>";
                echo "<p>The system will now:</p>";
                echo "<ul>";
                echo "<li>Try to send email normally first</li>";
                echo "<li>If email fails, log the reset request to <code>password_reset_log.txt</code></li>";
                echo "<li>Continue with password reset process</li>";
                echo "</ul>";
                echo "</div>";
                
                echo "<div class='alert alert-info'>";
                echo "<h5>📋 How to Test:</h5>";
                echo "<ol>";
                echo "<li>Go to <a href='forgot_password.php' target='_blank'>Forgot Password</a></li>";
                echo "<li>Enter your email and submit</li>";
                echo "<li>Check <a href='view_reset_log.php' target='_blank'>Password Reset Log</a> for the reset link</li>";
                echo "<li>Copy the reset link from log and open it</li>";
                echo "<li>Set your new password</li>";
                echo "</ol>";
                echo "</div>";
                
            } else {
                echo "<div class='alert alert-danger'>";
                echo "❌ Could not update EmailService. Manual update needed.";
                echo "</div>";
            }
        } else {
            echo "<div class='alert alert-warning'>";
            echo "⚠️ Logging method already exists in EmailService";
            echo "</div>";
        }
    } else {
        echo "<div class='alert alert-danger'>";
        echo "❌ EmailService.php file not found";
        echo "</div>";
    }
    
} else {
    
    // Show the options
    echo "<h5>💡 Choose Your Solution:</h5>";
    
    echo "<div class='row'>";
    
    // Option 1: Quick Workaround
    echo "<div class='col-md-6'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h6>🚀 Quick Fix (Recommended)</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Temporary logging solution:</strong></p>";
    echo "<ul class='small'>";
    echo "<li>Log reset requests to file</li>";
    echo "<li>View reset links in log</li>";
    echo "<li>Test functionality immediately</li>";
    echo "<li>5-minute setup</li>";
    echo "</ul>";
    
    echo "<form method='post'>";
    echo "<button type='submit' name='create_workaround' class='btn btn-success w-100'>";
    echo "🛠️ Implement Logging Solution";
    echo "</button>";
    echo "</form>";
    
    echo "</div></div></div>";
    
    // Option 2: SendGrid
    echo "<div class='col-md-6'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-primary text-white'>";
    echo "<h6>📧 Professional Solution</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>SendGrid email service:</strong></p>";
    echo "<ul class='small'>";
    echo "<li>Works through firewalls</li>";
    echo "<li>Professional email delivery</li>";
    echo "<li>100 emails/day free</li>";
    echo "<li>15-minute setup</li>";
    echo "</ul>";
    
    echo "<a href='setup_sendgrid.php' class='btn btn-primary w-100'>";
    echo "🚀 Set Up SendGrid";
    echo "</a>";
    
    echo "</div></div></div>";
    
    echo "</div>"; // End row
    
    echo "<hr class='my-4'>";
    
    echo "<div class='alert alert-secondary'>";
    echo "<h6>🔧 Alternative Solutions:</h6>";
    echo "<ul class='mb-0'>";
    echo "<li><strong>Network:</strong> Try from different WiFi/mobile hotspot</li>";
    echo "<li><strong>Firewall:</strong> Allow outgoing connections on port 587</li>";
    echo "<li><strong>Antivirus:</strong> Whitelist PHP/Apache in security software</li>";
    echo "<li><strong>ISP:</strong> Contact internet provider about SMTP blocking</li>";
    echo "</ul>";
    echo "</div>";
}

echo "</div>"; // card-body
echo "</div>"; // card

echo "<div class='text-center mt-3'>";
echo "<a href='admin_dashboard.php' class='btn btn-outline-secondary'>";
echo "← Back to Admin Dashboard";
echo "</a>";
echo "</div>";

echo "</div>"; // col
echo "</div>"; // row
echo "</div>"; // container

echo "</body></html>";
?>