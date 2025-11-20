<?php
// setup_sendgrid.php - Alternative email service setup
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🚀 SendGrid Email Service Setup</h2>";
echo "<p><strong>Problem Identified:</strong> Network connectivity is blocking Gmail SMTP (port 587)</p>";
echo "<p><strong>Solution:</strong> Use SendGrid Web API (HTTP) instead of SMTP</p>";

echo "<div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
echo "<h3>📋 Quick Setup Instructions:</h3>";
echo "<ol>";
echo "<li><strong>Create SendGrid Account:</strong>";
echo "<ul>";
echo "<li>Go to <a href='https://sendgrid.com/free/' target='_blank'>SendGrid Free Account</a></li>";
echo "<li>Sign up with your email (100 emails/day free)</li>";
echo "</ul></li>";

echo "<li><strong>Get API Key:</strong>";
echo "<ul>";
echo "<li>Login → Settings → API Keys</li>";
echo "<li>Create API Key → 'MyCourtConnect' → Full Access</li>";
echo "<li>Copy the API key (starts with 'SG.')</li>";
echo "</ul></li>";

echo "<li><strong>Update Configuration:</strong>";
echo "<ul>";
echo "<li>Add API key to <code>config/email_config.php</code></li>";
echo "<li>SendGrid uses HTTP (port 80/443) - no firewall issues</li>";
echo "</ul></li>";
echo "</ol>";
echo "</div>";

// Check if user wants to proceed with SendGrid
if (isset($_GET['setup']) && $_GET['setup'] === 'sendgrid') {
    
    echo "<h3>🔧 Configuring SendGrid Integration:</h3>";
    
    // Read current config
    $configFile = __DIR__ . '/config/email_config.php';
    if (file_exists($configFile)) {
        $currentConfig = file_get_contents($configFile);
        
        // Add SendGrid configuration
        $sendgridConfig = "
        
        // SendGrid Configuration (Alternative to SMTP)
        'sendgrid' => [
            'api_key' => '', // Add your SendGrid API key here (SG.xxxx)
            'from_email' => 'noreply@mycourtconnect.com',
            'from_name' => 'MyCourtConnect'
        ],
        
        // Email Service Priority (1=first choice, 2=fallback)
        'service_priority' => [
            1 => 'sendgrid',  // Try SendGrid first (works through firewalls)
            2 => 'smtp'       // Fallback to Gmail SMTP if available
        ],";

        // Insert before the closing array bracket
        $newConfig = str_replace(
            "    'allow_mail_fallback' => false",
            "    'allow_mail_fallback' => false," . $sendgridConfig,
            $currentConfig
        );
        
        if ($newConfig !== $currentConfig) {
            file_put_contents($configFile, $newConfig);
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px;'>";
            echo "✅ SendGrid configuration added to email_config.php<br>";
            echo "<strong>Next:</strong> Add your SendGrid API key to the config file";
            echo "</div>";
        } else {
            echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px;'>";
            echo "⚠️ SendGrid configuration may already exist in config file";
            echo "</div>";
        }
    }
    
    // Update EmailService class to support SendGrid
    $emailServiceFile = __DIR__ . '/classes/EmailService.php';
    if (file_exists($emailServiceFile)) {
        echo "<h4>📧 Updating EmailService for SendGrid...</h4>";
        
        $emailService = file_get_contents($emailServiceFile);
        
        // Add SendGrid method if not exists
        if (strpos($emailService, 'sendViaSendGrid') === false) {
            
            $sendgridMethod = '
    
    /**
     * Send email via SendGrid Web API
     */
    private function sendViaSendGrid($to, $subject, $body, $fromEmail = null, $fromName = null) {
        $config = $this->config[\'sendgrid\'];
        
        if (empty($config[\'api_key\'])) {
            throw new Exception("SendGrid API key not configured");
        }
        
        $fromEmail = $fromEmail ?: $config[\'from_email\'];
        $fromName = $fromName ?: $config[\'from_name\'];
        
        $data = [
            "personalizations" => [[
                "to" => [["email" => $to]],
                "subject" => $subject
            ]],
            "from" => [
                "email" => $fromEmail,
                "name" => $fromName
            ],
            "content" => [[
                "type" => "text/html",
                "value" => $body
            ]]
        ];
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => "https://api.sendgrid.com/v3/mail/send",
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . $config[\'api_key\'],
                "Content-Type: application/json"
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("SendGrid cURL Error: " . $error);
        }
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        } else {
            $errorMsg = "SendGrid API Error (HTTP $httpCode)";
            if ($response) {
                $errorData = json_decode($response, true);
                if (isset($errorData[\'errors\'][0][\'message\'])) {
                    $errorMsg .= ": " . $errorData[\'errors\'][0][\'message\'];
                }
            }
            throw new Exception($errorMsg);
        }
    }';
            
            // Insert before the last closing brace
            $updatedEmailService = str_replace(
                '    }\n}', // Find the end of class
                $sendgridMethod . "\n    }\n}",
                $emailService
            );
            
            // Update the main send method to use service priority
            $newSendMethod = '
    public function sendPasswordResetEmail($to, $token, $resetLink = null) {
        if (empty($to) || empty($token)) {
            throw new Exception("Email and token are required");
        }

        $resetLink = $resetLink ?: "http://localhost/MyCourtConnect/reset_password.php?token=" . urlencode($token);
        $subject = "Password Reset Request - MyCourtConnect";
        $body = $this->getPasswordResetEmailBody($resetLink);

        // Try services in priority order
        $priorities = $this->config[\'service_priority\'] ?? [1 => \'smtp\'];
        $lastException = null;

        foreach ($priorities as $priority => $service) {
            try {
                switch ($service) {
                    case \'sendgrid\':
                        if (isset($this->config[\'sendgrid\'][\'api_key\']) && !empty($this->config[\'sendgrid\'][\'api_key\'])) {
                            return $this->sendViaSendGrid($to, $subject, $body);
                        }
                        break;
                        
                    case \'smtp\':
                        return $this->sendViaPHPMailer($to, $subject, $body);
                        
                    case \'sendgrid_smtp\':
                        return $this->sendViaSendGridSMTP($to, $subject, $body);
                }
            } catch (Exception $e) {
                error_log("Email service \'$service\' failed: " . $e->getMessage());
                $lastException = $e;
                continue; // Try next service
            }
        }

        // If all services failed, throw the last exception
        throw $lastException ?: new Exception("All email services failed");
    }';
            
            // Replace the existing sendPasswordResetEmail method
            $pattern = '/public function sendPasswordResetEmail\([^}]+\}/s';
            if (preg_match($pattern, $updatedEmailService)) {
                $updatedEmailService = preg_replace($pattern, trim($newSendMethod), $updatedEmailService);
            } else {
                // If method doesn't exist, add it
                $updatedEmailService = str_replace(
                    $sendgridMethod . "\n    }\n}",
                    $sendgridMethod . $newSendMethod . "\n    }\n}",
                    $updatedEmailService
                );
            }
            
            file_put_contents($emailServiceFile, $updatedEmailService);
            
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px;'>";
            echo "✅ EmailService updated with SendGrid support<br>";
            echo "📧 Service will try SendGrid first, then fallback to SMTP";
            echo "</div>";
        } else {
            echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px;'>";
            echo "⚠️ SendGrid method already exists in EmailService";
            echo "</div>";
        }
    }
}

if (!isset($_GET['setup'])) {
    echo "<div style='text-align: center; margin: 30px 0;'>";
    echo "<a href='?setup=sendgrid' style='background: #28a745; color: white; padding: 12px 24px; text-decoration: none; border-radius: 8px; font-size: 18px;'>";
    echo "🚀 Set Up SendGrid Now</a>";
    echo "</div>";
    
    echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>🤔 Why SendGrid instead of Gmail?</h4>";
    echo "<ul>";
    echo "<li><strong>Firewall Friendly:</strong> Uses HTTP instead of SMTP</li>";
    echo "<li><strong>More Reliable:</strong> 99.9% delivery rate</li>";
    echo "<li><strong>Free Tier:</strong> 100 emails per day</li>";
    echo "<li><strong>Professional:</strong> Better for business applications</li>";
    echo "<li><strong>No Authentication Issues:</strong> Simple API key</li>";
    echo "</ul>";
    echo "</div>";
    
    echo "<p><strong>Alternative:</strong> If you prefer to fix Gmail SMTP, check firewall settings and try from a different network.</p>";
}

echo "<hr>";
echo "<p><a href='admin_dashboard.php'>← Back to Admin Dashboard</a> | ";
echo "<a href='forgot_password.php'>Test Password Reset →</a></p>";
?>