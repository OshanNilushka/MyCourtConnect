<?php
// view_reset_log.php - View password reset requests when email fails
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Reset Log - MyCourtConnect</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h3 class="mb-0">
                            <i class="fas fa-clipboard-list me-2"></i>
                            Password Reset Log
                        </h3>
                        <small>View reset requests when email sending fails</small>
                    </div>
                    <div class="card-body">
                        
                        <?php
                        $logFile = __DIR__ . '/password_reset_log.txt';
                        
                        if (file_exists($logFile)) {
                            $logContent = file_get_contents($logFile);
                            
                            if (trim($logContent)) {
                                
                                echo "<div class='alert alert-info'>";
                                echo "<h5><i class='fas fa-info-circle'></i> How to Use:</h5>";
                                echo "<ol>";
                                echo "<li>Find your email in the log below</li>";
                                echo "<li>Copy the <strong>Reset Link</strong></li>";
                                echo "<li>Open the link in your browser</li>";
                                echo "<li>Set your new password</li>";
                                echo "</ol>";
                                echo "</div>";
                                
                                // Parse log entries
                                $entries = explode('--- Password Reset Request ---', $logContent);
                                $entries = array_filter($entries); // Remove empty entries
                                
                                if (count($entries) > 0) {
                                    
                                    echo "<h5>Recent Reset Requests:</h5>";
                                    
                                    // Reverse to show newest first
                                    $entries = array_reverse($entries);
                                    
                                    foreach ($entries as $index => $entry) {
                                        if (trim($entry)) {
                                            
                                            // Parse entry details
                                            $lines = explode("\n", trim($entry));
                                            $details = [];
                                            
                                            foreach ($lines as $line) {
                                                if (strpos($line, ':') !== false) {
                                                    list($key, $value) = explode(':', $line, 2);
                                                    $details[trim($key)] = trim($value);
                                                }
                                            }
                                            
                                            if (isset($details['Email']) && isset($details['Reset Link'])) {
                                                
                                                $cardClass = ($index < 3) ? 'border-primary' : 'border-secondary';
                                                
                                                echo "<div class='card mb-3 $cardClass'>";
                                                echo "<div class='card-body'>";
                                                
                                                echo "<div class='row'>";
                                                
                                                // Left column - Details
                                                echo "<div class='col-md-6'>";
                                                echo "<h6 class='text-primary'><i class='fas fa-envelope'></i> " . htmlspecialchars($details['Email']) . "</h6>";
                                                
                                                if (isset($details['Time'])) {
                                                    echo "<p class='text-muted mb-1'>";
                                                    echo "<i class='fas fa-clock'></i> " . htmlspecialchars($details['Time']);
                                                    echo "</p>";
                                                }
                                                
                                                if (isset($details['Token'])) {
                                                    echo "<p class='text-muted mb-1'>";
                                                    echo "<i class='fas fa-key'></i> Token: <code class='small'>" . substr(htmlspecialchars($details['Token']), 0, 20) . "...</code>";
                                                    echo "</p>";
                                                }
                                                
                                                echo "</div>";
                                                
                                                // Right column - Reset Link
                                                echo "<div class='col-md-6'>";
                                                echo "<label class='form-label'><strong>Reset Link:</strong></label>";
                                                echo "<div class='input-group'>";
                                                echo "<input type='text' class='form-control' value='" . htmlspecialchars($details['Reset Link']) . "' readonly id='link_$index'>";
                                                echo "<button class='btn btn-outline-primary' type='button' onclick='copyLink($index)'>";
                                                echo "<i class='fas fa-copy'></i>";
                                                echo "</button>";
                                                echo "</div>";
                                                
                                                echo "<div class='mt-2'>";
                                                echo "<a href='" . htmlspecialchars($details['Reset Link']) . "' class='btn btn-primary btn-sm' target='_blank'>";
                                                echo "<i class='fas fa-external-link-alt'></i> Open Reset Page";
                                                echo "</a>";
                                                echo "</div>";
                                                
                                                echo "</div>";
                                                
                                                echo "</div>"; // row
                                                echo "</div>"; // card-body
                                                echo "</div>"; // card
                                            }
                                        }
                                    }
                                    
                                } else {
                                    echo "<div class='alert alert-info'>";
                                    echo "<i class='fas fa-info-circle'></i> No password reset requests found in log.";
                                    echo "</div>";
                                }
                                
                            } else {
                                echo "<div class='alert alert-info'>";
                                echo "<i class='fas fa-info-circle'></i> Log file is empty. No password reset requests have been logged yet.";
                                echo "</div>";
                            }
                            
                        } else {
                            echo "<div class='alert alert-warning'>";
                            echo "<h5><i class='fas fa-exclamation-triangle'></i> Log File Not Found</h5>";
                            echo "<p>The password reset log file doesn't exist yet. This means:</p>";
                            echo "<ul>";
                            echo "<li>No password reset requests have been made, OR</li>";
                            echo "<li>The logging workaround hasn't been implemented yet</li>";
                            echo "</ul>";
                            echo "<p><a href='email_workaround.php' class='btn btn-primary'>Set Up Logging Solution</a></p>";
                            echo "</div>";
                        }
                        
                        // Clear log option
                        if (isset($_GET['clear']) && $_GET['clear'] === 'log') {
                            if (file_exists($logFile)) {
                                file_put_contents($logFile, "Password Reset Log - MyCourtConnect\n=====================================\n");
                                echo "<div class='alert alert-success'>";
                                echo "<i class='fas fa-check-circle'></i> Log file cleared successfully!";
                                echo "</div>";
                                echo "<script>setTimeout(() => window.location.href = 'view_reset_log.php', 2000);</script>";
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
                
                <!-- Instructions Card -->
                <div class="card mt-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-lightbulb"></i> Quick Instructions</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Testing Password Reset:</h6>
                                <ol class="small">
                                    <li>Go to <a href="forgot_password.php">Forgot Password</a></li>
                                    <li>Enter email address</li>
                                    <li>Submit form</li>
                                    <li>Come back here to see reset link</li>
                                </ol>
                            </div>
                            <div class="col-md-6">
                                <h6>Using Reset Link:</h6>
                                <ol class="small">
                                    <li>Copy reset link from log</li>
                                    <li>Open link in new tab</li>
                                    <li>Enter new password</li>
                                    <li>Confirm password change</li>
                                </ol>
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
        input.setSelectionRange(0, 99999); // For mobile devices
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
    
    // Auto-refresh every 30 seconds to show new entries
    setTimeout(() => {
        window.location.reload();
    }, 30000);
    </script>
</body>
</html>