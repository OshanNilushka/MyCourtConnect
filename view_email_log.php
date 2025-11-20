<?php
// view_email_log.php - View logged emails when sending fails
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Email Log - MyCourtConnect</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-10">
                
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h3 class="mb-0">
                            <i class="fas fa-file-alt me-2"></i>
                            Email Log (Fallback Solution)
                        </h3>
                        <small>Emails that couldn't be sent are logged here</small>
                    </div>
                    <div class="card-body">
                        
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle"></i> How This Works:</h5>
                            <p>When the email system can't send emails (due to SMTP/SendGrid issues), it logs the email details here instead.</p>
                            <p><strong>For Password Resets:</strong> Copy the reset link below and open it in your browser.</p>
                        </div>
                        
                        <?php
                        $logFile = __DIR__ . '/email_sent_log.txt';
                        
                        if (file_exists($logFile)) {
                            $logContent = file_get_contents($logFile);
                            
                            if (trim($logContent)) {
                                
                                // Parse log entries
                                $entries = explode('=== EMAIL LOG ENTRY ===', $logContent);
                                $entries = array_filter($entries, function($entry) {
                                    return trim($entry) && strpos($entry, 'Time:') !== false;
                                });
                                
                                if (count($entries) > 0) {
                                    
                                    echo "<h5>📧 Recent Email Attempts:</h5>";
                                    
                                    // Reverse to show newest first
                                    $entries = array_reverse($entries);
                                    
                                    foreach ($entries as $index => $entry) {
                                        if (trim($entry)) {
                                            
                                            // Parse entry details
                                            $lines = explode("\n", trim($entry));
                                            $details = [];
                                            
                                            foreach ($lines as $line) {
                                                if (strpos($line, ':') !== false) {
                                                    $parts = explode(':', $line, 2);
                                                    if (count($parts) == 2) {
                                                        $key = trim($parts[0]);
                                                        $value = trim($parts[1]);
                                                        $details[$key] = $value;
                                                    }
                                                }
                                            }
                                            
                                            if (isset($details['To']) && isset($details['Subject'])) {
                                                
                                                $isPasswordReset = strpos($details['Subject'], 'Password Reset') !== false;
                                                $cardClass = $isPasswordReset ? 'border-primary' : 'border-secondary';
                                                
                                                echo "<div class='card mb-3 $cardClass'>";
                                                echo "<div class='card-body'>";
                                                
                                                echo "<div class='row'>";
                                                
                                                // Left column - Details
                                                echo "<div class='col-md-6'>";
                                                echo "<h6 class='text-primary'>";
                                                echo "<i class='fas fa-envelope'></i> " . htmlspecialchars($details['To']);
                                                echo "</h6>";
                                                
                                                echo "<p class='mb-1'>";
                                                echo "<strong>Subject:</strong> " . htmlspecialchars($details['Subject']);
                                                echo "</p>";
                                                
                                                if (isset($details['Time'])) {
                                                    echo "<p class='text-muted mb-1'>";
                                                    echo "<i class='fas fa-clock'></i> " . htmlspecialchars($details['Time']);
                                                    echo "</p>";
                                                }
                                                
                                                echo "</div>";
                                                
                                                // Right column - Actions
                                                echo "<div class='col-md-6'>";
                                                
                                                if (isset($details['Reset Link'])) {
                                                    echo "<label class='form-label'><strong>Password Reset Link:</strong></label>";
                                                    echo "<div class='input-group'>";
                                                    echo "<input type='text' class='form-control form-control-sm' value='" . htmlspecialchars($details['Reset Link']) . "' readonly id='link_$index'>";
                                                    echo "<button class='btn btn-outline-primary btn-sm' type='button' onclick='copyLink($index)'>";
                                                    echo "<i class='fas fa-copy'></i>";
                                                    echo "</button>";
                                                    echo "</div>";
                                                    
                                                    echo "<div class='mt-2'>";
                                                    echo "<a href='" . htmlspecialchars($details['Reset Link']) . "' class='btn btn-primary btn-sm' target='_blank'>";
                                                    echo "<i class='fas fa-external-link-alt'></i> Open Reset Page";
                                                    echo "</a>";
                                                    echo "</div>";
                                                    
                                                } else {
                                                    echo "<div class='text-muted'>";
                                                    echo "<i class='fas fa-info-circle'></i> ";
                                                    echo "Email logged (not a password reset)";
                                                    echo "</div>";
                                                }
                                                
                                                echo "</div>";
                                                
                                                echo "</div>"; // row
                                                echo "</div>"; // card-body
                                                echo "</div>"; // card
                                            }
                                        }
                                    }
                                    
                                } else {
                                    echo "<div class='alert alert-info'>";
                                    echo "<i class='fas fa-info-circle'></i> No valid email entries found in log.";
                                    echo "</div>";
                                }
                                
                            } else {
                                echo "<div class='alert alert-info'>";
                                echo "<i class='fas fa-info-circle'></i> Email log is empty. No failed email attempts yet.";
                                echo "</div>";
                            }
                            
                        } else {
                            echo "<div class='alert alert-warning'>";
                            echo "<h5><i class='fas fa-exclamation-triangle'></i> No Email Log Found</h5>";
                            echo "<p>The email log file doesn't exist yet. This means:</p>";
                            echo "<ul>";
                            echo "<li>No email attempts have been made yet, OR</li>";
                            echo "<li>The logging fallback isn't activated yet</li>";
                            echo "</ul>";
                            echo "<p><a href='immediate_email_fix.php' class='btn btn-primary'>Fix Email Issues</a></p>";
                            echo "</div>";
                        }
                        
                        // Clear log option
                        if (isset($_GET['clear']) && $_GET['clear'] === 'log') {
                            if (file_exists($logFile)) {
                                unlink($logFile);
                                echo "<div class='alert alert-success'>";
                                echo "<i class='fas fa-check-circle'></i> Email log cleared successfully!";
                                echo "</div>";
                                echo "<script>setTimeout(() => window.location.href = 'view_email_log.php', 2000);</script>";
                            }
                        }
                        ?>
                        
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between">
                            <a href="admin_dashboard.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Admin Dashboard
                            </a>
                            
                            <div>
                                <a href="forgot_password.php" class="btn btn-primary me-2">
                                    <i class="fas fa-key"></i> Test Password Reset
                                </a>
                                
                                <?php if (file_exists($logFile)) { ?>
                                <a href="?clear=log" class="btn btn-outline-danger" onclick="return confirm('Clear all log entries?')">
                                    <i class="fas fa-trash"></i> Clear Log
                                </a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Status Card -->
                <div class="card mt-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-cog"></i> Email System Status</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Current Status:</h6>
                                <ul class="small">
                                    <li>📝 <strong>Logging Fallback:</strong> Active</li>
                                    <li>📧 Failed emails are logged here</li>
                                    <li>🔗 Password reset links work from log</li>
                                    <li>⚡ System stays responsive</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>For Production:</h6>
                                <ul class="small">
                                    <li><a href="immediate_email_fix.php">🚀 Set up SendGrid</a> for real emails</li>
                                    <li><a href="diagnose_email_issue.php">🔍 Diagnose SMTP issues</a></li>
                                    <li><a href="fix_xampp_mail.php">⚙️ Configure XAMPP mail</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
    
    <script>
    function copyLink(index) {
        const input = document.getElementById('link_' + index);
        input.select();
        input.setSelectionRange(0, 99999);
        document.execCommand('copy');
        
        // Show feedback
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<i class="fas fa-check"></i>';
        button.classList.remove('btn-outline-primary');
        button.classList.add('btn-success');
        
        setTimeout(() => {
            button.innerHTML = originalContent;
            button.classList.remove('btn-success');
            button.classList.add('btn-outline-primary');
        }, 2000);
    }
    
    // Auto-refresh every 60 seconds to show new entries
    setTimeout(() => {
        window.location.reload();
    }, 60000);
    </script>
</body>
</html>