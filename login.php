<?php
session_start();
require_once __DIR__ . "/classes/Database.php";
require_once "auth.php";

$db = new Database();
$auth = new Auth($db);

$login_error = "";
$login_success = "";

// Check for registration success message
if (isset($_SESSION['registration_success'])) {
    $login_success = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']); // Clear the message after displaying
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    error_log("Login attempt for email: $email");
    
    if (empty($email) || empty($password)) {
        $login_error = "Please enter both email and password.";
        error_log("Login failed: Empty email or password");
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $login_error = "Please enter a valid email address.";
        error_log("Login failed: Invalid email format");
    } else {
        // First check if this is a lawyer and if they are approved before attempting login
        $stmt = $db->getConnection()->prepare("SELECT u.role, u.id FROM users u WHERE LOWER(u.email) = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user_result = $stmt->get_result();
            $user = $user_result->fetch_assoc();
            $stmt->close();
            
            if ($user && $user['role'] === 'lawyer') {
                // Check lawyer approval status
                $lawyer_stmt = $db->getConnection()->prepare("SELECT approved FROM lawyers WHERE id = ?");
                $lawyer_stmt->bind_param("i", $user['id']);
                $lawyer_stmt->execute();
                $lawyer_result = $lawyer_stmt->get_result();
                $lawyer = $lawyer_result->fetch_assoc();
                $lawyer_stmt->close();
                
                error_log("Checking lawyer approval for email: $email, user_id: {$user['id']}, approved value: " . ($lawyer ? $lawyer['approved'] : 'not found'));
                
                if ($lawyer && ($lawyer['approved'] == 0 || $lawyer['approved'] === 'pending' || $lawyer['approved'] !== 'approved')) {
                    $login_error = "Your lawyer account is pending approval. Please wait for administrator verification. You will be notified once approved.";
                    error_log("Login blocked: Lawyer account not approved for email: $email, status: " . ($lawyer['approved'] ?? 'null'));
                } else {
                    // Proceed with normal authentication
                    error_log("Attempting authentication for approved lawyer: $email");
                    $result = $auth->login($email, $password);
                    if (!$result) {
                        $login_error = $auth->error;
                        error_log("Login failed: " . $auth->error);
                    } else {
                        error_log("Login successful, should redirect");
                    }
                }
            } else {
                // Not a lawyer, proceed with normal authentication
                error_log("Attempting authentication for non-lawyer: $email");
                $result = $auth->login($email, $password);
                if (!$result) {
                    $login_error = $auth->error;
                    error_log("Login failed: " . $auth->error);
                } else {
                    error_log("Login successful, should redirect");
                }
            }
        } else {
            // If we can't check user role, proceed with normal authentication
            error_log("Attempting authentication (fallback): $email");
            $result = $auth->login($email, $password);
            if (!$result) {
                $login_error = $auth->error;
                error_log("Login failed: " . $auth->error);
            } else {
                error_log("Login successful, should redirect");
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | MyCourtConnect</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    /* Theme-aware CSS variables for login page */
    :root {
      --login-bg-light: url('https://i.pinimg.com/736x/83/4c/66/834c66cd6b7b7b0b7213073ffa5681c2.jpg');
      --login-bg-dark: url('https://images.unsplash.com/photo-1519389950473-47ba0277781c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
      --login-card-bg: rgba(0, 0, 0, 0.8);
      --login-text-color: #fff;
      --login-input-bg: #1f1f1f;
    }

    /* Dark theme variables */
    body[data-theme="dark"] {
      --login-card-bg: rgba(15, 15, 25, 0.95);
      --login-text-color: #e0e0e0;
      --login-input-bg: #2a2a3a;
    }
    
    body {
      background-image: var(--login-bg-light);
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
      background-image: var(--login-bg-dark);
    }
    .form-label{
           color: white;
    } 
    .login-card {
      background: var(--login-card-bg);
      color: var(--login-text-color);
      padding: 40px;
      border-radius: 20px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.6);
      width: 100%;
      max-width: 420px;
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
      background-color: var(--login-input-bg);
      border: none;
      color: var(--login-text-color);
      transition: all 0.3s ease;
    }
    
    .form-control::placeholder { 
      color: #aaa; 
    }
    .btn-dark-blue {
      background: linear-gradient(to right, #007bff, #0056b3);
      border: none;
      color: #fff;
      border-radius: 50px;
      padding: 10px;
      font-weight: bold;
      transition: 0.3s;
    }
    .btn-dark-blue:hover {
      background: linear-gradient(to right, #0056b3, #007bff);
    }
    .link-blue { color: #0d6efd; font-weight: 600;text-decoration: none; }
    
    .error-message {
      color: #dc3545; /* Bootstrap red */
      font-weight: 600;
      margin-top: 15px;
      text-align: center;
      background: rgba(255, 77, 77, 0.1);
      padding: 10px;
      border-radius: 8px;
      border-left: 4px solid #ff4d4d;
    }
    .success-message {
      color: #28a745;
      font-weight: 600;
      margin-top: 15px;
      text-align: center;
      background: rgba(40, 167, 69, 0.1);
      padding: 10px;
      border-radius: 8px;
      border-left: 4px solid #28a745;
    }
    .position-relative .fa-eye {
      position: absolute;
      top: 38px;
      right: 16px;
      cursor: pointer;
      color: #ccc;
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h3 class="text-center mb-4">🔐 Login to MyCourtConnect</h3>
    
    <?php if (!empty($login_error)): ?>
      <?php if (strpos($login_error, 'pending approval') !== false): ?>
        <div class="alert alert-info mb-3" style="color: #28a745; background: rgba(40,167,69,0.15); border: 2px solid #28a745; border-radius: 10px; padding: 15px; text-align: center; font-weight: 600; box-shadow: 0 4px 8px rgba(40,167,69,0.2);">
          <i class="fa fa-hourglass-half me-2"></i>
          <?= htmlspecialchars($login_error) ?>
        </div>
      <?php else: ?>
        <div class="error-message mb-3" style="color: #dc3545; background: rgba(255,77,77,0.1); border-left: 4px solid #ff4d4d; padding: 15px; border-radius: 8px; text-align: center;">
          <i class="fa fa-exclamation-triangle me-2"></i>
          <?= htmlspecialchars($login_error) ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
    
    <?php if (!empty($login_success)): ?>
      <div class="success-message mb-3"><?= htmlspecialchars($login_success) ?></div>
    <?php endif; ?>
    
    <form method="POST" data-validate="true">
      <div class="mb-3">
        <div class="form-group">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" id="email" 
                 data-validate="required|email" data-realtime="true"
                 placeholder="you@example.com" required 
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
      </div>
      <div class="mb-3 position-relative">
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" id="password" 
                 data-validate="required|password" placeholder="Enter your password" required>
          <i class="fa fa-eye" id="togglePassword" onclick="togglePasswordVisibility()"></i>
        </div>
      </div>
      <button type="submit" class="btn btn-dark-blue w-100">Login</button>
    </form>

    <div id="clientError" class="error-message mt-3" style="display: none;"></div>

    <div class="text-center mt-3">
      <p><a href="forgot_password.php" class="link-blue">Forgot your password?</a></p>
      <p>Don't have an account? <a href="register.php" class="link-blue"> Register here</a></p>
      <p><a href="index.php" class="link-blue">Back to Home</a></p>
    </div>
  </div>

  <script src="js/form-validation.js"></script>
  <script>
    function togglePasswordVisibility() {
      const pw = document.getElementById("password");
      const icon = document.getElementById("togglePassword");
      const type = pw.type === "password" ? "text" : "password";
      pw.type = type;
      icon.classList.toggle("fa-eye");
      icon.classList.toggle("fa-eye-slash");
    }

    // Theme Sync for Login Page (reads theme from home page)
    class LoginThemeSync {
      constructor() {
        this.body = document.body;
        this.init();
      }
      
      init() {
        // Read theme from localStorage (set by home page theme toggle)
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
      new LoginThemeSync();
    });
  </script>
</body>
</html>