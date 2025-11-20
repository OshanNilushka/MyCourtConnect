<?php
// switch_to_lawyer.php - Helper to switch between student and lawyer accounts
session_start();

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

// Get all lawyers
$lawyers_query = "SELECT id, full_name, email, approved FROM lawyers WHERE approved = 1 LIMIT 10";
$lawyers_result = $conn->query($lawyers_query);

// Get current session info
$current_role = $_SESSION['role'] ?? 'none';
$current_user = $_SESSION['user_id'] ?? 'none';
$current_name = $_SESSION['full_name'] ?? 'Guest';

// Handle switch request
if (isset($_POST['switch_to_lawyer'])) {
    $lawyer_id = (int)$_POST['lawyer_id'];
    
    // Get lawyer details
    $stmt = $conn->prepare("SELECT id, full_name, email FROM lawyers WHERE id = ? AND approved = 1");
    $stmt->bind_param("i", $lawyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($lawyer = $result->fetch_assoc()) {
        // Clear existing session
        session_destroy();
        session_start();
        
        // Set lawyer session
        $_SESSION['user_id'] = $lawyer['id'];
        $_SESSION['role'] = 'lawyer';
        $_SESSION['full_name'] = $lawyer['full_name'];
        $_SESSION['email'] = $lawyer['email'];
        
        header("Location: lawyer_dashboard.php");
        exit;
    }
}

// Handle switch to student
if (isset($_POST['switch_to_student'])) {
    $student_id = (int)$_POST['student_id'];
    
    // Get student details
    $stmt = $conn->prepare("SELECT student_id, full_name, email FROM students WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($student = $result->fetch_assoc()) {
        // Clear existing session
        session_destroy();
        session_start();
        
        // Set student session
        $_SESSION['user_id'] = $student['student_id'];
        $_SESSION['role'] = 'student';
        $_SESSION['full_name'] = $student['full_name'];
        $_SESSION['email'] = $student['email'];
        
        header("Location: student_dashboard.php");
        exit;
    }
}

// Get students
$students_query = "SELECT student_id, full_name, email FROM students LIMIT 10";
$students_result = $conn->query($students_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Switch Account - MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            padding: 40px 0;
            color: #fff;
        }
        .container {
            max-width: 1200px;
        }
        .card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }
        .current-session {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .account-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .account-card:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-2px);
        }
        .btn-switch {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            transition: all 0.3s;
        }
        .btn-switch:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(99, 102, 241, 0.4);
        }
        h2 {
            color: #6366f1;
            margin-bottom: 20px;
        }
        .icon-lawyer {
            color: #f59e0b;
        }
        .icon-student {
            color: #10b981;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="text-center mb-4">
            <h1><i class="fas fa-exchange-alt me-2"></i>Switch Account</h1>
            <p class="text-muted">Easily switch between lawyer and student accounts for testing</p>
        </div>

        <!-- Current Session -->
        <div class="current-session">
            <h4><i class="fas fa-user-circle me-2"></i>Current Session</h4>
            <p class="mb-1"><strong>Role:</strong> <?= ucfirst($current_role) ?></p>
            <p class="mb-1"><strong>User ID:</strong> <?= $current_user ?></p>
            <p class="mb-0"><strong>Name:</strong> <?= htmlspecialchars($current_name) ?></p>
        </div>

        <div class="row">
            <!-- Lawyer Accounts -->
            <div class="col-md-6">
                <div class="card">
                    <h2><i class="fas fa-gavel icon-lawyer me-2"></i>Switch to Lawyer</h2>
                    <?php if ($lawyers_result && $lawyers_result->num_rows > 0): ?>
                        <?php while($lawyer = $lawyers_result->fetch_assoc()): ?>
                            <div class="account-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-1"><?= htmlspecialchars($lawyer['full_name']) ?></h5>
                                        <small class="text-muted"><?= htmlspecialchars($lawyer['email']) ?></small>
                                        <br>
                                        <small class="text-muted">ID: <?= $lawyer['id'] ?></small>
                                    </div>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="lawyer_id" value="<?= $lawyer['id'] ?>">
                                        <button type="submit" name="switch_to_lawyer" class="btn btn-switch">
                                            <i class="fas fa-sign-in-alt me-1"></i>Switch
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            No approved lawyer accounts found. Please create one through the registration page.
                        </div>
                        <a href="lawyer_register.php" class="btn btn-switch">
                            <i class="fas fa-user-plus me-1"></i>Register as Lawyer
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Student Accounts -->
            <div class="col-md-6">
                <div class="card">
                    <h2><i class="fas fa-user-graduate icon-student me-2"></i>Switch to Student</h2>
                    <?php if ($students_result && $students_result->num_rows > 0): ?>
                        <?php while($student = $students_result->fetch_assoc()): ?>
                            <div class="account-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-1"><?= htmlspecialchars($student['full_name']) ?></h5>
                                        <small class="text-muted"><?= htmlspecialchars($student['email']) ?></small>
                                        <br>
                                        <small class="text-muted">ID: <?= $student['student_id'] ?></small>
                                    </div>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="student_id" value="<?= $student['student_id'] ?>">
                                        <button type="submit" name="switch_to_student" class="btn btn-switch">
                                            <i class="fas fa-sign-in-alt me-1"></i>Switch
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            No student accounts found. Please create one through the registration page.
                        </div>
                        <a href="student_register.php" class="btn btn-switch">
                            <i class="fas fa-user-plus me-1"></i>Register as Student
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card text-center">
            <h4 class="mb-3">Quick Actions</h4>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="login.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-in-alt me-2"></i>Login Page
                </a>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
                <a href="lawyer_dashboard.php" class="btn btn-outline-warning">
                    <i class="fas fa-gavel me-2"></i>Lawyer Dashboard
                </a>
                <a href="student_dashboard.php" class="btn btn-outline-success">
                    <i class="fas fa-user-graduate me-2"></i>Student Dashboard
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>
