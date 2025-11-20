<?php
session_start();
require_once __DIR__ . "/classes/PasswordReset.php";

$passwordReset = new PasswordReset();
$token = $_GET['token'] ?? '';
$email = '';
$tokenValid = false;
$message = "";
$messageType = "";

// Verify token on page load
if (!empty($token)) {
    $email = $passwordReset->verifyToken($token);
    $tokenValid = ($email !== false);
    
    if (!$tokenValid) {
        $message = "Invalid or expired reset link. Please request a new password reset.";
        $messageType = "error";
    }
} else {
    $message = "No reset token provided. Please use the link from your email.";
    $messageType = "error";
}

// Handle password reset form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && $tokenValid) {
    $newPassword = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $message = "Please fill in both password fields.";
        $messageType = "error";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "Passwords do not match.";
        $messageType = "error";
    } else {
        $result = $passwordReset->resetPassword($token, $newPassword);
        if ($result) {
            $message = $passwordReset->success;
            $messageType = "success";
            $tokenValid = false; // Prevent further submissions
        } else {
            $message = $passwordReset->error;
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | MyCourtConnect</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        /* Theme-aware CSS variables */
        :root {
            --reset-bg-light: url('https://i.pinimg.com/736x/83/4c/66/834c66cd6b7b7b0b7213073ffa5681c2.jpg');
            --reset-bg-dark: url('https://images.unsplash.com/photo-1519389950473-47ba0277781c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            --reset-card-bg: rgba(0, 0, 0, 0.8);
            --reset-text-color: #fff;
            --reset-input-bg: #1f1f1f;
        }

        /* Dark theme variables */
        body[data-theme="dark"] {
            --reset-card-bg: rgba(15, 15, 25, 0.95);
            --reset-text-color: #e0e0e0;
            --reset-input-bg: #2a2a3a;
        }

        body {
            background-image: var(--reset-bg-light);
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
            transition: background-image 0.5s ease;
        }

        /* Dark theme background */
        body[data-theme="dark"] {
            background-image: var(--reset-bg-dark);
        }

        .reset-card {
            background: var(--reset-card-bg);
            color: var(--reset-text-color);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.6);
            width: 100%;
            max-width: 480px;
            animation: fadeIn 0.9s ease-in-out;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-control {
            border-radius: 12px;
            background-color: var(--reset-input-bg);
            border: none;
            color: var(--reset-text-color);
            transition: all 0.3s ease;
            padding: 12px 15px;
        }

        .form-control::placeholder { 
            color: #aaa; 
        }

        .form-control:focus {
            background-color: var(--reset-input-bg);
            color: var(--reset-text-color);
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
            border-color: #28a745;
        }

        .form-label {
            color: var(--reset-text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }

        .btn-reset {
            background: linear-gradient(to right, #28a745, #20c997);
            border: none;
            color: #fff;
            border-radius: 50px;
            padding: 12px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-reset:hover {
            background: linear-gradient(to right, #20c997, #28a745);
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-reset:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        .link-blue { 
            color: #66b3ff; 
            font-weight: 600;
            text-decoration: none; 
            transition: color 0.3s ease;
        }

        .link-blue:hover {
            color: #4da6ff;
            text-decoration: underline;
        }

        .alert {
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            border: none;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        .password-requirements {
            background: rgba(23, 162, 184, 0.1);
            border: 1px solid rgba(23, 162, 184, 0.3);
            border-radius: 12px;
            padding: 15px;
            margin-top: 10px;
            font-size: 14px;
        }

        .password-requirements h6 {
            color: #17a2b8;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .password-requirements ul {
            margin-bottom: 0;
            padding-left: 20px;
        }

        .password-requirements li {
            margin-bottom: 3px;
            color: var(--reset-text-color);
        }

        .icon-large {
            font-size: 2.5rem;
            color: #28a745;
            margin-bottom: 20px;
        }

        .position-relative .toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #aaa;
            transition: color 0.3s ease;
        }

        .position-relative .toggle-password:hover {
            color: #007bff;
        }

        .password-strength {
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .password-strength.show {
            opacity: 1;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .password-strength.weak .password-strength-bar {
            width: 33%;
            background: #dc3545;
        }

        .password-strength.medium .password-strength-bar {
            width: 66%;
            background: #ffc107;
        }

        .password-strength.strong .password-strength-bar {
            width: 100%;
            background: #28a745;
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="text-center mb-4">
            <?php if ($messageType === 'success'): ?>
                <i class="fas fa-check-circle icon-large" style="color: #28a745;"></i>
                <h3>Password Reset Complete!</h3>
            <?php elseif (!$tokenValid): ?>
                <i class="fas fa-exclamation-triangle icon-large" style="color: #dc3545;"></i>
                <h3>Reset Link Invalid</h3>
            <?php else: ?>
                <i class="fas fa-shield-alt icon-large"></i>
                <h3>Create New Password</h3>
                <p class="mb-0">Enter your new password for <strong><?= htmlspecialchars($email) ?></strong></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($tokenValid && $messageType !== 'success'): ?>
            <form method="POST" data-validate="true">
                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock me-2"></i>New Password
                    </label>
                    <div class="position-relative">
                        <input type="password" 
                               name="password" 
                               class="form-control" 
                               id="password" 
                               placeholder="Enter your new password"
                               data-validate="required|password" 
                               data-strength="true"
                               required>
                        <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('password')"></i>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock me-2"></i>Confirm New Password
                    </label>
                    <div class="position-relative">
                        <input type="password" 
                               name="confirm_password" 
                               class="form-control" 
                               id="confirm_password" 
                               placeholder="Confirm your new password"
                               data-validate="required|match:password" 
                               required>
                        <i class="fas fa-eye toggle-password" onclick="togglePasswordVisibility('confirm_password')"></i>
                    </div>
                </div>

                <div class="password-requirements">
                    <h6><i class="fas fa-info-circle me-2"></i>Password Requirements</h6>
                    <ul>
                        <li>At least 8 characters long</li>
                        <li>At least one uppercase letter (A-Z)</li>
                        <li>At least one lowercase letter (a-z)</li>
                        <li>At least one number (0-9)</li>
                    </ul>
                </div>

                <button type="submit" class="btn btn-reset w-100 mt-3">
                    <i class="fas fa-shield-alt me-2"></i>Update Password
                </button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-4">
            <?php if ($messageType === 'success' || !$tokenValid): ?>
                <p class="mb-2">
                    <a href="login.php" class="link-blue">
                        <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                    </a>
                </p>
            <?php endif; ?>
            
            <?php if (!$tokenValid): ?>
                <p class="mb-0">
                    <a href="forgot_password.php" class="link-blue">
                        <i class="fas fa-redo me-2"></i>Request New Reset Link
                    </a>
                </p>
            <?php endif; ?>
        </div>

        <hr style="border-color: rgba(255,255,255,0.2); margin: 30px 0;">
        <div class="text-center">
            <small class="text-muted">
                <a href="index.php" class="link-blue" style="font-size: 0.9rem;">
                    <i class="fas fa-home me-1"></i>Back to Home
                </a>
            </small>
        </div>
    </div>

    <script src="js/form-validation.js"></script>
    <script>
        function togglePasswordVisibility(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling;
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Theme Sync
        class ResetPasswordThemeSync {
            constructor() {
                this.body = document.body;
                this.init();
            }
            
            init() {
                const savedTheme = localStorage.getItem('mycourtconnect-theme') || 'light';
                this.applyTheme(savedTheme);
                
                window.addEventListener('storage', (e) => {
                    if (e.key === 'mycourtconnect-theme') {
                        this.applyTheme(e.newValue || 'light');
                    }
                });
            }
            
            applyTheme(theme) {
                this.body.setAttribute('data-theme', theme);
                this.body.style.transition = 'background-image 0.5s ease';
                setTimeout(() => {
                    this.body.style.transition = '';
                }, 500);
            }
        }

        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', () => {
            new ResetPasswordThemeSync();
            
            // Auto-focus first input
            const firstInput = document.querySelector('input[type="password"]');
            if (firstInput) {
                firstInput.focus();
            }
        });

        // Real-time password match validation
        document.addEventListener('DOMContentLoaded', () => {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            
            if (password && confirmPassword) {
                confirmPassword.addEventListener('input', () => {
                    if (confirmPassword.value && password.value !== confirmPassword.value) {
                        confirmPassword.style.borderColor = '#dc3545';
                    } else {
                        confirmPassword.style.borderColor = '';
                    }
                });
            }
        });
    </script>
</body>
</html>
