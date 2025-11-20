<?php
session_start();
require_once __DIR__ . "/classes/PasswordReset.php";

$passwordReset = new PasswordReset();
$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"] ?? "");
    
    if (empty($email)) {
        $message = "Please enter your email address.";
        $messageType = "error";
    } else {
        $result = $passwordReset->requestReset($email);
        if ($result) {
            $message = $passwordReset->success;
            $messageType = "success";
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
    <title>Forgot Password | MyCourtConnect</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        /* Theme-aware CSS variables */
        :root {
            --forgot-bg-light: url('https://i.pinimg.com/736x/83/4c/66/834c66cd6b7b7b0b7213073ffa5681c2.jpg');
            --forgot-bg-dark: url('https://images.unsplash.com/photo-1519389950473-47ba0277781c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            --forgot-card-bg: rgba(0, 0, 0, 0.8);
            --forgot-text-color: #fff;
            --forgot-input-bg: #1f1f1f;
        }

        /* Dark theme variables */
        body[data-theme="dark"] {
            --forgot-card-bg: rgba(15, 15, 25, 0.95);
            --forgot-text-color: #e0e0e0;
            --forgot-input-bg: #2a2a3a;
        }

        body {
            background-image: var(--forgot-bg-light);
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
            background-image: var(--forgot-bg-dark);
        }

        .forgot-card {
            background: var(--forgot-card-bg);
            color: var(--forgot-text-color);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.6);
            width: 100%;
            max-width: 450px;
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
            background-color: var(--forgot-input-bg);
            border: none;
            color: var(--forgot-text-color);
            transition: all 0.3s ease;
            padding: 12px 15px;
        }

        .form-control::placeholder { 
            color: #aaa; 
        }

        .form-control:focus {
            background-color: var(--forgot-input-bg);
            color: var(--forgot-text-color);
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            border-color: #007bff;
        }

        .form-label {
            color: var(--forgot-text-color);
            font-weight: 500;
            margin-bottom: 8px;
        }

        .btn-reset {
            background: linear-gradient(to right, #007bff, #0056b3);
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
            background: linear-gradient(to right, #0056b3, #007bff);
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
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

        .info-box {
            background: rgba(23, 162, 184, 0.1);
            border: 1px solid rgba(23, 162, 184, 0.3);
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }

        .info-box h6 {
            color: #17a2b8;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .info-box ul {
            margin-bottom: 0;
            padding-left: 20px;
        }

        .info-box li {
            margin-bottom: 5px;
            color: var(--forgot-text-color);
            font-size: 14px;
        }

        .icon-large {
            font-size: 2.5rem;
            color: #007bff;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="forgot-card">
        <div class="text-center mb-4">
            <i class="fas fa-key icon-large"></i>
            <h3>Forgot Your Password?</h3>
            <p class="mb-0">Enter your email address and we'll send you a secure link to reset your password.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" data-validate="true">
            <div class="mb-3">
                <label for="email" class="form-label">
                    <i class="fas fa-envelope me-2"></i>Email Address
                </label>
                <input type="email" 
                       name="email" 
                       class="form-control" 
                       id="email" 
                       placeholder="Enter your registered email address"
                       data-validate="required|email" 
                       data-realtime="true"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required>
            </div>

            <button type="submit" class="btn btn-reset w-100 mb-3">
                <i class="fas fa-paper-plane me-2"></i>Send Reset Link
            </button>
        </form>

        <div class="info-box">
            <h6><i class="fas fa-info-circle me-2"></i>What happens next?</h6>
            <ul>
                <li>We'll send a secure reset link to your email</li>
                <li>The link expires in 24 hours for security</li>
                <li>Click the link to create your new password</li>
                <li>If you don't see the email, check your spam folder</li>
            </ul>
        </div>

        <div class="text-center mt-4">
            <p class="mb-2">
                <a href="login.php" class="link-blue">
                    <i class="fas fa-arrow-left me-2"></i>Back to Login
                </a>
            </p>
            <p class="mb-0">
                Don't have an account? 
                <a href="register.php" class="link-blue">Register here</a>
            </p>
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
        // Theme Sync (reads theme from localStorage set by home page theme toggle)
        class ForgotPasswordThemeSync {
            constructor() {
                this.body = document.body;
                this.init();
            }
            
            init() {
                // Read theme from localStorage
                const savedTheme = localStorage.getItem('mycourtconnect-theme') || 'light';
                this.applyTheme(savedTheme);
                
                // Listen for theme changes from other pages/tabs
                window.addEventListener('storage', (e) => {
                    if (e.key === 'mycourtconnect-theme') {
                        this.applyTheme(e.newValue || 'light');
                    }
                });
            }
            
            applyTheme(theme) {
                this.body.setAttribute('data-theme', theme);
                
                // Smooth transition for background change
                this.body.style.transition = 'background-image 0.5s ease';
                setTimeout(() => {
                    this.body.style.transition = '';
                }, 500);
            }
        }

        // Initialize Theme Sync when DOM is loaded
        document.addEventListener('DOMContentLoaded', () => {
            new ForgotPasswordThemeSync();
        });

        // Auto-focus email input
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('email').focus();
        });
    </script>
</body>
</html>