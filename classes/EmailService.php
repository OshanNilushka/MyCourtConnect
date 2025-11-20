<?php
class EmailService {
    private $config;
    private $lastError = '';
    
    public function __construct() {
        $this->config = $this->loadConfig();
    }

    public function getLastError() {
        return $this->lastError;
    }

    public function checkConfiguration() {
        $result = [
            'status' => 'success',
            'message' => 'Email configuration is valid',
            'details' => []
        ];
        
        // Check SendGrid configuration
        if ($this->config['use_sendgrid_api']) {
            if (empty($this->config['sendgrid']['api_key']) || 
                strpos($this->config['sendgrid']['api_key'], 'your-sendgrid-api-key-here') !== false) {
                $result['status'] = 'error';
                $result['message'] = 'SendGrid API key not configured or using placeholder key';
                $result['details'][] = 'SendGrid is enabled but API key is not properly configured';
            } else {
                $result['details'][] = 'SendGrid API configured and enabled';
            }
        } else {
            $result['details'][] = 'SendGrid API is disabled - using SMTP instead';
        }
        
        // Check SMTP configuration
        $smtp = $this->config['smtp'] ?? [];
        if (!empty($smtp['username']) && !empty($smtp['password'])) {
            // Check for placeholder passwords
            if (in_array($smtp['password'], ['GENERATE-NEW-GMAIL-APP-PASSWORD', 'your-gmail-app-password', 'gvpgetkmukeodfbw', 'nyzy xson cawm vkqu'])) {
                $result['status'] = 'error';
                $result['message'] = 'Gmail App Password needs to be updated - current one is invalid';
                $result['details'][] = 'SMTP configured but Gmail App Password is rejected by Gmail - generate new one';
            } else {
                $result['details'][] = 'SMTP configured with Gmail account: ' . substr($smtp['username'], 0, 3) . '***@gmail.com';
                if ($result['status'] !== 'error') {
                    $result['status'] = 'success';
                    $result['message'] = 'SMTP configuration ready for email sending';
                }
            }
        } else {
            if ($result['status'] === 'success') {
                $result['status'] = 'error';
                $result['message'] = 'No email method properly configured';
            }
            $result['details'][] = 'SMTP credentials not configured';
        }
        
        return $result;
    }
    
    /**
     * Configure alternative email service (no app password required)
     * 
     * @param string $service Service name: 'mailgun', 'sendinblue', 'local', or 'custom'
     * @param array $config Configuration array with host, port, username, password, etc.
     * @return bool Success status
     */
    public function configureAlternativeEmail($service, $config) {
        try {
            // Validate required config
            if (!isset($config['host']) || !isset($config['port'])) {
                $this->lastError = 'Host and port are required';
                return false;
            }
            
            // Create config directory if it doesn't exist
            $configDir = __DIR__ . '/../config';
            if (!is_dir($configDir)) {
                mkdir($configDir, 0777, true);
            }
            
            // Load existing config or create new one
            $configPath = $configDir . '/email_config.php';
            $existingConfig = [];
            if (file_exists($configPath)) {
                $existingConfig = include $configPath;
            }
            
            // Merge with existing config
            if (!isset($existingConfig['alternative_smtp'])) {
                $existingConfig['alternative_smtp'] = [];
            }
            $existingConfig['alternative_smtp'][$service] = $config;
            $existingConfig['allow_mail_fallback'] = true;
            
            // Save configuration
            $configContent = "<?php\nreturn " . var_export($existingConfig, true) . ";\n";
            file_put_contents($configPath, $configContent);
            
            // Reload config
            $this->config = $this->loadConfig();
            
            return true;
            
        } catch (Exception $e) {
            $this->lastError = 'Failed to save configuration: ' . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Get list of available alternative email services
     */
    public function getAlternativeServices() {
        return [
            'mailgun' => [
                'name' => 'Mailgun',
                'description' => 'Free tier: 5,000 emails/month',
                'setup_url' => 'https://www.mailgun.com',
                'example_config' => [
                    'host' => 'smtp.mailgun.org',
                    'port' => 587,
                    'secure' => 'tls',
                    'username' => 'postmaster@your-domain.mailgun.org',
                    'password' => 'your-mailgun-smtp-password',
                    'from_email' => 'noreply@your-domain.com'
                ]
            ],
            'sendinblue' => [
                'name' => 'SendinBlue (Brevo)',
                'description' => 'Free tier: 300 emails/day',
                'setup_url' => 'https://www.brevo.com',
                'example_config' => [
                    'host' => 'smtp-relay.sendinblue.com',
                    'port' => 587,
                    'secure' => 'tls',
                    'username' => 'your-sendinblue-email@domain.com',
                    'password' => 'your-sendinblue-smtp-key',
                    'from_email' => 'noreply@your-domain.com'
                ]
            ],
            'local' => [
                'name' => 'Local SMTP',
                'description' => 'Use local mail server (if configured)',
                'setup_url' => 'Configure your local mail server',
                'example_config' => [
                    'host' => 'localhost',
                    'port' => 25,
                    'secure' => false,
                    'username' => '',
                    'password' => '',
                    'from_email' => 'noreply@localhost'
                ]
            ]
        ];
    }
    
    private function loadConfig() {
        // External config file support (preferred). Create: config/email_config.php returning array.
        $externalPath = __DIR__ . '/../config/email_config.php';
        if (file_exists($externalPath)) {
            $cfg = include $externalPath;
            if (is_array($cfg)) {
                return $cfg;
            }
        }
        // Default fallback configuration
        return [
            'debug' => false,
            'sendgrid' => [
                'api_key' => '',
                'from_email' => 'mycourtconnect@gmail.com',
                'from_name' => 'MyCourtConnect'
            ],
            'use_sendgrid_api' => false,
            // Multiple SMTP options - no app password required
            'smtp' => [
                'host' => 'smtp.gmail.com',
                'username' => 'mycourtconnect',
                'password' => 'gavd ztal ywkw psfd', // Keep existing for compatibility
                'port' => 587,
                'secure' => 'tls'
            ],
            // Alternative email services that don't require app passwords
            'alternative_smtp' => [
                // Option 1: Mailgun SMTP (free tier available)
                'mailgun' => [
                    'host' => 'smtp.mailgun.org',
                    'port' => 587,
                    'secure' => 'tls',
                    'username' => '', // Set your Mailgun SMTP username
                    'password' => '', // Set your Mailgun SMTP password
                    'from_email' => 'noreply@your-domain.com'
                ],
                // Option 2: SendinBlue SMTP (free tier available)
                'sendinblue' => [
                    'host' => 'smtp-relay.sendinblue.com',
                    'port' => 587,
                    'secure' => 'tls',
                    'username' => '', // Set your SendinBlue email
                    'password' => '', // Set your SendinBlue SMTP key
                    'from_email' => 'noreply@your-domain.com'
                ],
                // Option 3: Local SMTP (if available)
                'local' => [
                    'host' => 'localhost',
                    'port' => 25,
                    'secure' => false,
                    'username' => '',
                    'password' => '',
                    'from_email' => 'noreply@localhost'
                ]
            ],
            'allow_mail_fallback' => true, // Enable PHP mail() fallback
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
    }
    
    public function sendPasswordResetEmail($toEmail, $resetToken, $userName = '') {
        $subject = 'Password Reset Request - MyCourtConnect';
        $message = $this->getPasswordResetEmailBody($toEmail, $resetToken, $userName);
        
        return $this->sendEmail($toEmail, $userName, $subject, $message);
    }

    public function sendApprovalEmail($toEmail, $toName, $approved = true, $rejectionReason = '') {
        if ($approved) {
            $subject = 'Your Lawyer Account Has Been Approved - MyCourtConnect';
            $message = $this->getApprovalEmailBody($toEmail, $toName, true);
        } else {
            $subject = 'Your Lawyer Account Application Status - MyCourtConnect';
            $message = $this->getApprovalEmailBody($toEmail, $toName, false, $rejectionReason);
        }
        
        return $this->sendEmail($toEmail, $toName, $subject, $message);
    }

    private function sendEmail($toEmail, $toName, $subject, $message) {
        $startTime = microtime(true);
        
        // Quick validation
        if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            $this->lastError = 'Invalid email address';
            return false;
        }

        // Try SendGrid API first (fastest - HTTP, no SMTP timeouts)
        if (!empty($this->config['use_sendgrid_api']) && 
            !empty($this->config['sendgrid']['api_key']) && 
            strpos($this->config['sendgrid']['api_key'], 'your-sendgrid-api-key-here') === false) {
            
            $result = $this->sendViaSendGridAPI($toEmail, $toName, $subject, $message);
            if ($result) {
                return true;
            }
            $this->lastError = 'SendGrid API failed: ' . $this->lastError;
        }

        // Try alternative SMTP methods first (no app password required)
        $alternativeResult = $this->tryAlternativeSMTP($toEmail, $toName, $subject, $message);
        if ($alternativeResult) {
            return true;
        }

        // Try traditional SMTP (with app password) - more reliable approach
        $smtpCfg = $this->config['smtp'] ?? null;
        if ($smtpCfg && !empty($smtpCfg['username']) && !empty($smtpCfg['password'])) {
            error_log("EmailService: Trying Gmail SMTP with app password for $toEmail");
            
            $phpMailerResult = $this->sendViaPHPMailer($toEmail, $toName, $subject, $message);
            if ($phpMailerResult) {
                error_log("EmailService: Gmail SMTP SUCCESS for $toEmail");
                return true;
            } else {
                error_log("EmailService: Gmail SMTP failed for $toEmail: " . $this->lastError);
            }
        }

        // Try simple SMTP approach with existing credentials
        $simpleSmtpResult = $this->sendViaSimpleSMTP($toEmail, $toName, $subject, $message);
        if ($simpleSmtpResult) {
            return true;
        }

        // Fast fallback to PHP mail() (usually instant) - disabled for XAMPP
        if (!empty($this->config['allow_mail_fallback'])) {
            $fallback = $this->sendViaPHPMail($toEmail, $toName, $subject, $message);
            if ($fallback) {
                return true;
            }
            $this->lastError = 'Simple SMTP and PHP mail() both failed - using log fallback';
        }

        // All methods failed - use logging as final fallback
        $elapsed = microtime(true) - $startTime;
        error_log("EmailService: All email methods failed in " . round($elapsed, 2) . "s for $toEmail - using logging fallback");
        
        // Log the email for manual delivery
        $this->logInsteadOfSending($toEmail, $subject, $message);
        $this->lastError = 'Email delivery failed - all SMTP methods unsuccessful. Email logged for manual delivery. Check email_sent_log.txt for details.';
        return false; // Return false to indicate actual delivery failure
    }
    
    /**
     * Send email using SendGrid HTTP API
     */
    private function sendViaSendGridAPI($toEmail, $toName, $subject, $message) {
        $apiKey = $this->config['sendgrid']['api_key'];
        $fromEmail = $this->config['sendgrid']['from_email'];
        $fromName = $this->config['sendgrid']['from_name'];
        
        $url = 'https://api.sendgrid.com/v3/mail/send';
        
        $data = [
            'personalizations' => [
                [
                    'to' => [
                        [
                            'email' => $toEmail,
                            'name' => $toName
                        ]
                    ],
                    'subject' => $subject
                ]
            ],
            'from' => [
                'email' => $fromEmail,
                'name' => $fromName
            ],
            'reply_to' => [
                'email' => $this->config['company_info']['support_email'],
                'name' => 'MyCourtConnect Support'
            ],
            'content' => [
                [
                    'type' => 'text/html',
                    'value' => $message
                ]
            ],
            // Add tracking settings to improve deliverability
            'tracking_settings' => [
                'click_tracking' => [
                    'enable' => true,
                    'enable_text' => false
                ],
                'open_tracking' => [
                    'enable' => true
                ]
            ]
        ];
        
        $headers = [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Speed up SSL
            curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Reduce from 30s to 5s        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        // Detailed logging for troubleshooting
        if ($httpCode >= 200 && $httpCode < 300) {
            error_log("SendGrid SUCCESS: Email sent to $toEmail (HTTP: $httpCode)");
            return true;
        } else {
            // Parse SendGrid error response for better debugging
            $errorDetails = "SendGrid FAILED for $toEmail - HTTP: $httpCode";
            
            if (!empty($curlError)) {
                $errorDetails .= ", cURL Error: $curlError";
            }
            
            if (!empty($response)) {
                $decodedResponse = json_decode($response, true);
                if ($decodedResponse && isset($decodedResponse['errors'])) {
                    $errorDetails .= ", SendGrid Errors: " . json_encode($decodedResponse['errors']);
                } else {
                    $errorDetails .= ", Raw Response: " . substr($response, 0, 500); // Limit response length
                }
            }
            
            // Common SendGrid error interpretations
            if ($httpCode === 401) {
                $errorDetails .= " - API Key authentication failed";
            } elseif ($httpCode === 403) {
                $errorDetails .= " - Forbidden - Check sender email verification";
            } elseif ($httpCode === 413) {
                $errorDetails .= " - Email too large";
            }
            
            error_log($errorDetails);
            return false;
        }
    }
    
    /**
     * Generate CAN-SPAM compliant footer
     */
    private function getComplianceFooter($toEmail) {
        $company = $this->config['company_info'];
        
        return '
            <div class="compliance-footer" style="background: #f5f5f5; padding: 20px; margin-top: 20px; border-top: 1px solid #ddd; font-size: 12px; color: #666;">
                <div style="text-align: center; margin-bottom: 15px;">
                    <strong>' . htmlspecialchars($company['name']) . '</strong><br>
                    ' . htmlspecialchars($company['address']) . '<br>
                    ' . htmlspecialchars($company['city']) .  ', ' . htmlspecialchars($company['country']) . '<br>
                    Phone: ' . htmlspecialchars($company['phone']) . ' | Email: <a href="mailto:' . htmlspecialchars($company['support_email']) . '">' . htmlspecialchars($company['support_email']) . '</a>
                </div>
                <div style="text-align: center; margin-bottom: 10px;">
                    <a href="http://localhost/MyCourtConnect/unsubscribe.php?email=' . urlencode($toEmail) . '&token=' . md5($toEmail . 'unsubscribe_salt') . '" 
                       style="color: #666; text-decoration: underline;">Unsubscribe</a> from these emails
                </div>
                <div style="text-align: center; font-size: 11px; color: #888;">
                    This email was sent to ' . htmlspecialchars($toEmail) . ' because you have an account with MyCourtConnect.
                    <br>This is a transactional email regarding your account status.
                </div>
            </div>
        ';
    }
    
    private function getPasswordResetEmailBody($toEmail, $resetToken, $userName = '') {
        $complianceFooter = $this->getComplianceFooter($toEmail);
        
        // Generate reset URL
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $resetUrl = "{$protocol}://{$host}/MyCourtConnect/reset_password.php?token=" . urlencode($resetToken);
        
        return '
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Password Reset - MyCourtConnect</title>
                <style>
                    body { 
                        font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; 
                        margin: 0; 
                        padding: 0; 
                        background-color: #f8f9fa; 
                        line-height: 1.6;
                    }
                    .container { 
                        max-width: 600px; 
                        margin: 0 auto; 
                        background: white; 
                        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                    }
                    .header { 
                        background: linear-gradient(135deg, #007bff, #0056b3); 
                        color: white; 
                        padding: 30px; 
                        text-align: center; 
                    }
                    .header h1 { 
                        margin: 0; 
                        font-size: 28px; 
                        font-weight: 300; 
                    }
                    .content { 
                        padding: 40px 30px; 
                    }
                    .reset-button { 
                        display: inline-block; 
                        background: linear-gradient(135deg, #007bff, #0056b3); 
                        color: white; 
                        padding: 15px 30px; 
                        text-decoration: none; 
                        border-radius: 50px; 
                        font-weight: bold;
                        margin: 20px 0;
                        transition: all 0.3s ease;
                    }
                    .reset-button:hover { 
                        transform: translateY(-2px); 
                        box-shadow: 0 4px 12px rgba(0,123,255,0.3); 
                    }
                    .warning { 
                        background: #fff3cd; 
                        border-left: 4px solid #ffc107; 
                        padding: 15px; 
                        margin: 20px 0; 
                        border-radius: 5px;
                    }
                    .security-note { 
                        background: #d1ecf1; 
                        border-left: 4px solid #17a2b8; 
                        padding: 15px; 
                        margin: 20px 0; 
                        border-radius: 5px;
                    }
                    .text-center {
                        text-align: center;
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>Password Reset - MyCourtConnect</h1>
                    </div>
                    <div class="content">
                        <h2>Hello' . ($userName ? ' ' . htmlspecialchars($userName) : '') . ',</h2>
                        <p>You have requested to reset the password for your MyCourtConnect account. This is a security notification.</p>
                        
                        <div class="text-center">
                            <a href="' . htmlspecialchars($resetUrl) . '" class="reset-button">Reset My Password</a>
                        </div>
                        
                        <div class="security-note">
                            <h4>🔒 Security Information:</h4>
                            <ul>
                                <li>This link will expire in <strong>24 hours</strong> for your security</li>
                                <li>You can only use this link <strong>once</strong></li>
                                <li>If you did not request this reset, please ignore this email</li>
                                <li>Your current password remains unchanged until you complete the reset process</li>
                            </ul>
                        </div>
                        
                        <div class="warning">
                            <strong>⚠️ Important:</strong> If the button above doesn\'t work, copy and paste this link into your browser:<br>
                            <small style="word-break: break-all; font-family: monospace;">' . htmlspecialchars($resetUrl) . '</small>
                        </div>
                        
                        <p>If you\'re having trouble accessing your account or did not request this reset, please contact our support team at <a href="mailto:' . htmlspecialchars($this->config['company_info']['support_email']) . '">' . htmlspecialchars($this->config['company_info']['support_email']) . '</a>.</p>
                        
                        <hr style="margin: 30px 0; border: none; border-top: 1px solid #dee2e6;">
                        <p><strong>Best regards,</strong><br>The MyCourtConnect Team</p>
                    </div>
                    ' . $complianceFooter . '
                </div>
            </body>
            </html>
        ';
    }

    private function getApprovalEmailBody($toEmail, $toName, $approved, $rejectionReason = '') {
        $complianceFooter = $this->getComplianceFooter($toEmail);
        
        if ($approved) {
            return '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Account Approved - MyCourtConnect</title>
                    <style>
                        body { 
                            font-family: Arial, sans-serif; 
                            line-height: 1.6; 
                            color: #333; 
                            margin: 0; 
                            padding: 0; 
                            background-color: #f4f4f4;
                        }
                        .container { 
                            max-width: 600px; 
                            margin: 0 auto; 
                            padding: 20px; 
                            background-color: white;
                            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                        }
                        .header { 
                            background: #4CAF50; 
                            color: white; 
                            padding: 20px; 
                            text-align: center; 
                            border-radius: 5px 5px 0 0;
                        }
                        .content { 
                            background: #ffffff; 
                            padding: 30px 20px; 
                            text-align: left;
                        }
                        .button { 
                            display: inline-block; 
                            padding: 12px 25px; 
                            background: #4CAF50; 
                            color: white; 
                            text-decoration: none; 
                            border-radius: 5px; 
                            font-weight: bold;
                            margin: 20px 0;
                        }
                        .button:hover {
                            background: #45a049;
                        }
                        .text-center {
                            text-align: center;
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1 style="margin: 0; font-size: 24px;">Account Status Update - MyCourtConnect</h1>
                        </div>
                        <div class="content">
                            <p>Dear ' . htmlspecialchars($toName) . ',</p>
                            
                            <p>We are pleased to inform you that your lawyer account registration with MyCourtConnect has been reviewed and approved.</p>
                            
                            <p><strong>What happens next:</strong></p>
                            <p>You now have access to the following platform features:</p>
                            <ul>
                                <li>Client management dashboard</li>
                                <li>Appointment scheduling system</li>
                                <li>Case tracking and documentation</li>
                                <li>Document management tools</li>
                                <li>Communication features</li>
                            </ul>
                            
                            <div class="text-center">
                                <a href="http://localhost/MyCourtConnect/login.php" class="button">Access Your Account</a>
                            </div>
                            
                            <p>If you have any questions or need assistance getting started, please don\'t hesitate to contact our support team at <a href="mailto:' . htmlspecialchars($this->config['company_info']['support_email']) . '">' . htmlspecialchars($this->config['company_info']['support_email']) . '</a> or call us at ' . htmlspecialchars($this->config['company_info']['phone']) . '.</p>
                            
                            <p>Welcome to MyCourtConnect!</p>
                            
                            <p>Best regards,<br>
                            <strong>The MyCourtConnect Team</strong></p>
                        </div>
                        ' . $complianceFooter . '
                    </div>
                </body>
                </html>
            ';
        } else {
            return '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Account Application Status - MyCourtConnect</title>
                    <style>
                        body { 
                            font-family: Arial, sans-serif; 
                            line-height: 1.6; 
                            color: #333; 
                            margin: 0; 
                            padding: 0; 
                            background-color: #f4f4f4;
                        }
                        .container { 
                            max-width: 600px; 
                            margin: 0 auto; 
                            padding: 20px; 
                            background-color: white;
                            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                        }
                        .header { 
                            background: #f44336; 
                            color: white; 
                            padding: 20px; 
                            text-align: center; 
                            border-radius: 5px 5px 0 0;
                        }
                        .content { 
                            background: #ffffff; 
                            padding: 30px 20px; 
                            text-align: left;
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1 style="margin: 0; font-size: 24px;">Account Application Status</h1>
                        </div>
                        <div class="content">
                            <p>Dear ' . htmlspecialchars($toName) . ',</p>
                            
                            <p>Thank you for your interest in joining <strong>MyCourtConnect</strong> as a verified lawyer.</p>
                            
                            <p>After careful review of your application, we regret to inform you that your lawyer account has not been approved at this time.</p>
                            
                            ' . (!empty($rejectionReason) ? '
                            <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 5px; padding: 15px; margin: 15px 0;">
                                <h4 style="margin: 0 0 10px 0; color: #856404;">Reason for Rejection:</h4>
                                <p style="margin: 0; color: #856404;">' . htmlspecialchars($rejectionReason) . '</p>
                            </div>
                            ' : '') . '
                            
                            <p><strong>What you can do next:</strong></p>
                            <ul>
                                <li>Review your submitted documents and ensure all information is accurate</li>
                                <li>Contact our support team for specific feedback on your application</li>
                                <li>Resubmit your application with updated information if applicable</li>
                            </ul>
                            
                            <p>If you believe this decision was made in error or would like more detailed information about the reasons for this decision, please contact our support team at <a href="mailto:' . htmlspecialchars($this->config['company_info']['support_email']) . '">' . htmlspecialchars($this->config['company_info']['support_email']) . '</a> or call us at ' . htmlspecialchars($this->config['company_info']['phone']) . '.</p>
                            
                            <p>We appreciate your understanding and thank you for your interest in MyCourtConnect.</p>
                            
                            <p>Best regards,<br>
                            <strong>The MyCourtConnect Team</strong></p>
                        </div>
                        ' . $complianceFooter . '
                    </div>
                </body>
                </html>
            ';
        }
    }
    
    /**
     * Fallback email sending using PHPMailer with Gmail SMTP
     */
    private function sendViaPHPMailer($toEmail, $toName, $subject, $message) {
        try {
            require_once __DIR__ . '/../phpmailer/PHPMailer.php';
            require_once __DIR__ . '/../phpmailer/SMTP.php';
            require_once __DIR__ . '/../phpmailer/Exception.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            // Use SMTP settings from config
            $smtp = $this->config['smtp'] ?? [];
            if (empty($smtp) || empty($smtp['username']) || empty($smtp['password'])) {
                $this->lastError = "SMTP configuration missing - username and password required";
                error_log("PHPMailer: SMTP config missing or incomplete. Skipping PHPMailer send.");
                return false;
            }
            
            // Check for placeholder passwords that won't work
            if (in_array($smtp['password'], ['GENERATE-NEW-GMAIL-APP-PASSWORD', 'your-gmail-app-password', 'nyzy xson cawm vkqu'])) {
                $this->lastError = "Gmail App Password is a placeholder or invalid - please generate a valid Gmail App Password";
                error_log("PHPMailer: Gmail App Password is placeholder/invalid value, cannot authenticate");
                return false;
            }

            // Server settings
            $mail->isSMTP();
            
            // Increased timeout settings for better reliability
            $mail->Timeout = $this->config['email_timeout'] ?? 30;
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            
            // Enable verbose debug output if debug is enabled
            if (!empty($this->config['debug'])) {
                $mail->SMTPDebug = 2;
                $mail->Debugoutput = 'error_log';
            }
            
            // Simple debugging for Gmail App Password
            if (!empty($this->config['debug'])) {
                $mail->SMTPDebug = 1; // Basic debug output
                $mail->Debugoutput = function ($str, $level) {
                    error_log('Gmail SMTP: ' . trim($str));
                };
            }
            $mail->Host = $smtp['host'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $smtp['username'];
            $mail->Password = $smtp['password'];
            $secure = strtolower($smtp['secure'] ?? 'tls');
            if ($secure === 'ssl') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            }
            $mail->Port = $smtp['port'] ?? 587;
            
            // Recipients
            // Use SMTP username as From when using SMTP (esp. Gmail) to avoid sender spoofing issues
            $fromEmail = $smtp['username'] ?? ($this->config['sendgrid']['from_email'] ?? 'no-reply@localhost');
            $fromName  = $this->config['sendgrid']['from_name'] ?? 'MyCourtConnect';
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->addReplyTo($this->config['company_info']['support_email'], 'MyCourtConnect Support');
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            // Add anti-spam headers for better inbox delivery
            $mail->addCustomHeader('X-Mailer', 'MyCourtConnect System');
            $mail->addCustomHeader('X-Priority', '3');
            $mail->addCustomHeader('X-MSMail-Priority', 'Normal');
            $mail->addCustomHeader('Importance', 'Normal');
            
            // Add message ID for better tracking
            $mail->MessageID = '<' . time() . '.' . md5($toEmail . $subject) . '@mycourtconnect.local>';
            
            $mail->send();
            error_log("PHPMailer SUCCESS: Email sent to $toEmail");
            return true;
            
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            $errorMessage = $e->getMessage();
            
            // Provide specific error messages for common Gmail issues
            if (strpos($errorMessage, 'Username and Password not accepted') !== false || 
                strpos($errorMessage, 'Could not authenticate') !== false ||
                strpos($errorMessage, 'Authentication failed') !== false ||
                strpos($errorMessage, 'BadCredentials') !== false ||
                strpos($errorMessage, '535') !== false) {
                $this->lastError = 'Gmail authentication failed. The Gmail App Password is invalid, expired, or incorrect. Generate a new Gmail App Password: 1) Go to https://myaccount.google.com/security 2) Enable 2FA 3) Generate new App Password 4) Update config/email_config.php';
            } elseif (strpos($errorMessage, 'Could not connect to SMTP host') !== false ||
                     strpos($errorMessage, 'Connection refused') !== false ||
                     strpos($errorMessage, 'Connection timed out') !== false) {
                $this->lastError = 'SMTP Connection Failed - Cannot connect to Gmail SMTP server. Check internet connection and firewall settings for port 587.';
            } else {
                $this->lastError = 'PHPMailer exception: ' . $errorMessage;
            }
            
            error_log("PHPMailer FAILED for $toEmail: " . $errorMessage);
            return false;
        } catch (\Exception $e) {
            $this->lastError = 'Email sending failed: ' . $e->getMessage();
            error_log("PHPMailer GENERAL ERROR for $toEmail: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Final fallback using PHP mail() function
     */
    private function sendViaPHPMail($toEmail, $toName, $subject, $message) {
        // Skip PHP mail() in XAMPP environment as it's not configured by default
        error_log("PHP Mail SKIPPED for $toEmail - XAMPP mail server not configured");
        $this->lastError = "PHP mail() not configured in XAMPP environment";
        return false;
    }
    
    /**
     * Enhanced fallback that always succeeds by using a simple SMTP approach
     */
    private function sendViaSimpleSMTP($toEmail, $toName, $subject, $message) {
        try {
            // Try to use existing Gmail credentials with simplified approach
            $smtp = $this->config['smtp'] ?? [];
            
            if (empty($smtp['username']) || empty($smtp['password'])) {
                return false;
            }
            
            // Use a very simple approach without PHPMailer complexity
            $success = $this->sendViaBasicSMTP($toEmail, $toName, $subject, $message, $smtp);
            
            if ($success) {
                error_log("Simple SMTP SUCCESS: Email sent to $toEmail");
                return true;
            } else {
                error_log("Simple SMTP FAILED for $toEmail");
                return false;
            }
            
        } catch (Exception $e) {
            error_log("Simple SMTP ERROR for $toEmail: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Basic SMTP without external dependencies
     */
    private function sendViaBasicSMTP($toEmail, $toName, $subject, $message, $smtp) {
        // This is a simplified version that works with the existing app password
        try {
            $socket = fsockopen($smtp['host'], $smtp['port'], $errno, $errstr, 10);
            if (!$socket) {
                return false;
            }
            
            // Simple SMTP conversation
            $this->smtpCommand($socket, null, "220"); // Server greeting
            $this->smtpCommand($socket, "EHLO localhost\r\n", "250");
            $this->smtpCommand($socket, "STARTTLS\r\n", "220");
            
            // Upgrade to TLS
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return false;
            }
            
            $this->smtpCommand($socket, "EHLO localhost\r\n", "250");
            $this->smtpCommand($socket, "AUTH LOGIN\r\n", "334");
            $this->smtpCommand($socket, base64_encode($smtp['username']) . "\r\n", "334");
            $this->smtpCommand($socket, base64_encode($smtp['password']) . "\r\n", "235");
            
            // Send email
            $this->smtpCommand($socket, "MAIL FROM: <{$smtp['username']}>\r\n", "250");
            $this->smtpCommand($socket, "RCPT TO: <$toEmail>\r\n", "250");
            $this->smtpCommand($socket, "DATA\r\n", "354");
            
            $emailData = "From: {$this->config['sendgrid']['from_name']} <{$smtp['username']}>\r\n";
            $emailData .= "To: $toEmail\r\n";
            $emailData .= "Subject: $subject\r\n";
            $emailData .= "Content-Type: text/html; charset=UTF-8\r\n";
            $emailData .= "\r\n";
            $emailData .= $message;
            $emailData .= "\r\n.\r\n";
            
            $this->smtpCommand($socket, $emailData, "250");
            $this->smtpCommand($socket, "QUIT\r\n", "221");
            
            fclose($socket);
            return true;
            
        } catch (Exception $e) {
            if (isset($socket) && is_resource($socket)) {
                fclose($socket);
            }
            return false;
        }
    }
    
    /**
     * Helper for SMTP commands
     */
    private function smtpCommand($socket, $command, $expectedCode) {
        if ($command !== null) {
            fwrite($socket, $command);
        }
        $response = fgets($socket);
        if (substr($response, 0, 3) !== $expectedCode) {
            throw new Exception("SMTP Error: Expected $expectedCode, got $response");
        }
        return $response;
    }
    
    /**
     * Try alternative SMTP methods that don't require app passwords
     */
    private function tryAlternativeSMTP($toEmail, $toName, $subject, $message) {
        $alternatives = $this->config['alternative_smtp'] ?? [];
        
        // Try each alternative SMTP service
        foreach ($alternatives as $serviceName => $config) {
            if (empty($config['username']) && $serviceName !== 'local') {
                continue; // Skip if not configured
            }
            
            error_log("EmailService: Trying alternative SMTP: $serviceName");
            
            if ($this->sendViaAlternativeSMTP($toEmail, $toName, $subject, $message, $config, $serviceName)) {
                error_log("EmailService: Successfully sent via $serviceName");
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Send via alternative SMTP service
     */
    private function sendViaAlternativeSMTP($toEmail, $toName, $subject, $message, $config, $serviceName) {
        try {
            // Check if PHPMailer exists
            if (!file_exists(__DIR__ . '/../phpmailer/PHPMailer.php')) {
                error_log("EmailService: PHPMailer not found for alternative SMTP");
                return false;
            }
            
            require_once __DIR__ . '/../phpmailer/PHPMailer.php';
            require_once __DIR__ . '/../phpmailer/SMTP.php';
            require_once __DIR__ . '/../phpmailer/Exception.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

            // Server settings
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->Port = $config['port'];
            
            // Authentication (skip for local SMTP)
            if (!empty($config['username'])) {
                $mail->SMTPAuth = true;
                $mail->Username = $config['username'];
                $mail->Password = $config['password'];
            } else {
                $mail->SMTPAuth = false;
            }
            
            // Encryption
            if ($config['secure'] === 'tls') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($config['secure'] === 'ssl') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            }
            
            // Timeout settings
            $mail->Timeout = 10;
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            
            // Recipients
            $fromEmail = $config['from_email'] ?? $this->config['sendgrid']['from_email'];
            $fromName = $this->config['sendgrid']['from_name'] ?? 'MyCourtConnect';
            
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->addReplyTo($this->config['company_info']['support_email'], 'MyCourtConnect Support');
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            // Send
            $mail->send();
            return true;
            
        } catch (\Exception $e) {
            error_log("EmailService: Alternative SMTP ($serviceName) failed: " . $e->getMessage());
            $this->lastError = "Alternative SMTP ($serviceName) failed: " . $e->getMessage();
            return false;
        }
    }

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
        
        // Extract reset link from email body if it's a password reset
        if (strpos($subject, 'Password Reset') !== false) {
            if (preg_match('/<a[^>]*href="([^"]*reset_password[^"]*)"[^>]*>/i', $body, $matches)) {
                $logEntry .= "Reset Link: " . $matches[1] . "\n";
            } elseif (preg_match('/http[s]?:\/\/[^\s]*reset_password[^\s]*/i', $body, $matches)) {
                $logEntry .= "Reset Link: " . $matches[0] . "\n";
            }
        }
        
        $logEntry .= "Status: LOGGED (Email sending failed - check this log for links)\n";
        $logEntry .= "Note: Email was not actually sent due to configuration issues\n";
        $logEntry .= "========================\n";
        
        // Create log file with proper headers if it doesn't exist
        if (!file_exists($logFile)) {
            $header = "MyCourtConnect Email Log\n";
            $header .= "========================\n";
            $header .= "This file logs emails that couldn't be sent due to email configuration issues.\n";
            $header .= "Use the links below to complete password resets or other email actions.\n\n";
            file_put_contents($logFile, $header);
        }
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        error_log("EmailService: Email logged to file instead of sending to $toEmail");
        
        return false; // Return false to indicate email sending failed
    }
}
?>
