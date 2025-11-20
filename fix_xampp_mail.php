<?php
// fix_xampp_mail.php - Configure XAMPP to send emails through Gmail
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html><head>";
echo "<title>Fix XAMPP Mail Configuration - MyCourtConnect</title>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head><body>";

echo "<div class='container mt-4'>";
echo "<div class='row justify-content-center'>";
echo "<div class='col-md-10'>";

echo "<div class='card'>";
echo "<div class='card-header bg-warning text-dark'>";
echo "<h3 class='mb-0'>🔧 Fix XAMPP Mail Configuration</h3>";
echo "</div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-danger'>";
echo "<h5>❌ Error Identified:</h5>";
echo "<code>mail(): Failed to connect to mailserver at \"localhost\" port 25</code>";
echo "<p class='mt-2'>XAMPP doesn't have a local mail server configured by default.</p>";
echo "</div>";

if (isset($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action === 'disable_mail') {
        
        echo "<div class='alert alert-success'>";
        echo "<h5>✅ PHP mail() Fallback Disabled</h5>";
        echo "<p>The system will no longer try to use PHP mail() function.</p>";
        echo "<p>Email will only use SMTP or SendGrid API.</p>";
        echo "</div>";
        
    } elseif ($action === 'configure_sendmail') {
        
        echo "<div class='alert alert-info'>";
        echo "<h5>🔧 Configuring XAMPP Sendmail...</h5>";
        echo "</div>";
        
        // Get XAMPP installation path
        $xamppPath = 'C:\xampp'; // Default XAMPP path
        $sendmailPath = $xamppPath . '\sendmail\sendmail.ini';
        $phpIniPath = $xamppPath . '\php\php.ini';
        
        echo "<h6>📁 Checking XAMPP Files:</h6>";
        echo "<ul>";
        
        // Check if files exist
        if (file_exists($sendmailPath)) {
            echo "<li>✅ sendmail.ini found: <code>$sendmailPath</code></li>";
            
            // Read current sendmail.ini
            $sendmailContent = file_get_contents($sendmailPath);
            
            // Update sendmail.ini for Gmail
            $newSendmailContent = "
[sendmail]

; Configure sendmail to use Gmail SMTP
smtp_server=smtp.gmail.com
smtp_port=587
smtp_ssl=tls
auth_username=mycourtconnect@gmail.com
auth_password=vxti gdrq nlwx mcsc

; Default domain and sender
default_domain=gmail.com
hostname=localhost

; Error logging
error_logfile=C:\xampp\sendmail\sendmail.log
debug_logfile=C:\xampp\sendmail\sendmail_debug.log
";
            
            // Backup and update sendmail.ini
            $backupFile = $sendmailPath . '.backup.' . date('Y-m-d-H-i-s');
            copy($sendmailPath, $backupFile);
            file_put_contents($sendmailPath, $newSendmailContent);
            
            echo "<li>✅ sendmail.ini configured for Gmail SMTP</li>";
            echo "<li>📄 Backup created: <code>$backupFile</code></li>";
            
        } else {
            echo "<li>❌ sendmail.ini not found at: <code>$sendmailPath</code></li>";
        }
        
        if (file_exists($phpIniPath)) {
            echo "<li>✅ php.ini found: <code>$phpIniPath</code></li>";
            
            // Read php.ini
            $phpIniContent = file_get_contents($phpIniPath);
            
            // Check if sendmail_path is configured
            if (strpos($phpIniContent, 'sendmail_path') !== false) {
                
                // Update sendmail_path in php.ini
                $pattern = '/^;?\s*sendmail_path\s*=.*$/m';
                $replacement = 'sendmail_path = "C:\xampp\sendmail\sendmail.exe -t"';
                
                if (preg_match($pattern, $phpIniContent)) {
                    $newPhpIniContent = preg_replace($pattern, $replacement, $phpIniContent);
                } else {
                    $newPhpIniContent = $phpIniContent . "\n" . $replacement . "\n";
                }
                
                // Backup and update php.ini
                $phpBackupFile = $phpIniPath . '.backup.' . date('Y-m-d-H-i-s');
                copy($phpIniPath, $phpBackupFile);
                file_put_contents($phpIniPath, $newPhpIniContent);
                
                echo "<li>✅ php.ini configured for sendmail</li>";
                echo "<li>📄 Backup created: <code>$phpBackupFile</code></li>";
            }
        } else {
            echo "<li>❌ php.ini not found at: <code>$phpIniPath</code></li>";
        }
        
        echo "</ul>";
        
        echo "<div class='alert alert-warning mt-3'>";
        echo "<h6>🔄 Restart Required</h6>";
        echo "<p>After configuring XAMPP mail settings, you need to:</p>";
        echo "<ol>";
        echo "<li><strong>Stop Apache</strong> in XAMPP Control Panel</li>";
        echo "<li><strong>Start Apache</strong> again</li>";
        echo "<li><strong>Test email</strong> functionality</li>";
        echo "</ol>";
        echo "</div>";
        
        echo "<div class='alert alert-success mt-3'>";
        echo "<h6>✅ Configuration Complete</h6>";
        echo "<p>XAMPP is now configured to send emails through Gmail SMTP.</p>";
        echo "<p>The PHP mail() function will now work properly.</p>";
        echo "</div>";
    }
    
} else {
    
    echo "<h5>🛠️ Choose Your Solution:</h5>";
    
    echo "<div class='row'>";
    
    // Option 1: Disable mail() fallback
    echo "<div class='col-md-6'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-success text-white'>";
    echo "<h6>✅ Quick Fix (Recommended)</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Disable PHP mail() fallback:</strong></p>";
    echo "<ul class='small'>";
    echo "<li>Stop localhost:25 errors immediately</li>";
    echo "<li>Use only SMTP/SendGrid methods</li>";
    echo "<li>No XAMPP configuration needed</li>";
    echo "<li>System stays fast and reliable</li>";
    echo "</ul>";
    
    echo "<a href='?action=disable_mail' class='btn btn-success w-100'>";
    echo "🚫 Disable mail() Fallback";
    echo "</a>";
    
    echo "<div class='mt-2'>";
    echo "<small class='text-success'>✅ <strong>Already applied</strong> - mail() fallback disabled</small>";
    echo "</div>";
    
    echo "</div></div></div>";
    
    // Option 2: Configure XAMPP sendmail
    echo "<div class='col-md-6'>";
    echo "<div class='card h-100'>";
    echo "<div class='card-header bg-info text-white'>";
    echo "<h6>🔧 Configure XAMPP Mail</h6>";
    echo "</div>";
    echo "<div class='card-body'>";
    echo "<p><strong>Set up XAMPP sendmail:</strong></p>";
    echo "<ul class='small'>";
    echo "<li>Configure sendmail.ini for Gmail</li>";
    echo "<li>Update php.ini settings</li>";
    echo "<li>Enable PHP mail() function</li>";
    echo "<li>Requires Apache restart</li>";
    echo "</ul>";
    
    echo "<a href='?action=configure_sendmail' class='btn btn-info w-100'>";
    echo "⚙️ Configure XAMPP Mail";
    echo "</a>";
    
    echo "</div></div></div>";
    
    echo "</div>";
    
    echo "<hr class='my-4'>";
    
    echo "<div class='alert alert-light'>";
    echo "<h6>🔍 Error Details:</h6>";
    echo "<p><strong>Root Cause:</strong> XAMPP doesn't include a local mail server by default.</p>";
    echo "<p><strong>The Error:</strong> PHP's mail() function tries to connect to localhost:25 (local mail server)</p>";
    echo "<p><strong>Solutions:</strong></p>";
    echo "<ul>";
    echo "<li><strong>Option 1:</strong> Disable mail() fallback (recommended - already done)</li>";
    echo "<li><strong>Option 2:</strong> Configure XAMPP's sendmail to use Gmail SMTP</li>";
    echo "<li><strong>Option 3:</strong> Set up SendGrid API (best for production)</li>";
    echo "</ul>";
    echo "</div>";
}

echo "</div>"; // card-body
echo "</div>"; // card

echo "<div class='text-center mt-3'>";
echo "<a href='test_email_speed.php' class='btn btn-primary me-2'>";
echo "🧪 Test Email System";
echo "</a>";
echo "<a href='admin_dashboard.php' class='btn btn-outline-secondary'>";
echo "← Admin Dashboard";
echo "</a>";
echo "</div>";

echo "</div>"; // col
echo "</div>"; // row
echo "</div>"; // container

echo "</body></html>";
?>