<?php
// filepath: c:\xampp\htdocs\3\student_dashboard.php
if (session_status() === PHP_SESSION_NONE) session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/DatabasePDO.php';
require_once __DIR__ . '/classes/Student.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = (int)$_SESSION['user_id'];
error_log("Student dashboard loaded for user_id: $student_id");

try {
    $db = new Database();
    $conn = $db->getConnection();
    $dbPDO = new DatabasePDO();
    $student = new Student($dbPDO->getConnection(), $student_id);
    $profile = $student->getProfile();
    
    // If profile is empty, it might mean student record doesn't exist
    if (empty($profile['full_name'])) {
        throw new Exception("Student profile could not be loaded. Student record may not exist in students table.");
    }
    
} catch (Exception $e) {
    error_log("Student dashboard error: " . $e->getMessage());
    
    // Show user-friendly error page instead of white screen
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard Error - MyCourtConnect</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card border-danger">
                        <div class="card-header bg-danger text-white">
                            <h4><i class="fas fa-exclamation-triangle"></i> Dashboard Loading Error</h4>
                        </div>
                        <div class="card-body">
                            <p><strong>Error:</strong> <?= htmlspecialchars($e->getMessage()) ?></p>
                            <p>This usually happens when:</p>
                            <ul>
                                <li>Your student profile hasn't been fully set up</li>
                                <li>Database connection issues</li>
                                <li>Missing student record in the database</li>
                            </ul>
                            
                            <div class="mt-4">
                                <a href="debug_student.php" class="btn btn-info me-2">
                                    <i class="fas fa-bug"></i> Run Debug Check
                                </a>
                                <a href="login.php" class="btn btn-secondary me-2">
                                    <i class="fas fa-sign-out-alt"></i> Login Again
                                </a>
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'send_apprenticeship_request':
            $lawyer_id = (int)($_POST['lawyer_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            
            if ($lawyer_id > 0 && !empty($message)) {
                // Check if student already has an active or pending apprenticeship request
                $check_student_stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE student_id = ? AND (status = 'pending' OR status = 'approved')");
                $check_student_stmt->bind_param("i", $student_id);
                $check_student_stmt->execute();
                $result = $check_student_stmt->get_result();
                $student_existing_requests = $result->fetch_assoc()['count'];
                $check_student_stmt->close();
                
                if ($student_existing_requests > 0) {
                    $_SESSION['error_message'] = "You can only have one apprenticeship request at a time. Please wait for your current request to be processed or completed before requesting another apprenticeship.";
                } else {
                    // Check if the lawyer already has an active apprentice
                    $check_lawyer_stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE lawyer_id = ? AND (status = 'pending' OR status = 'approved')");
                    $check_lawyer_stmt->bind_param("i", $lawyer_id);
                    $check_lawyer_stmt->execute();
                    $result = $check_lawyer_stmt->get_result();
                    $lawyer_existing_requests = $result->fetch_assoc()['count'];
                    $check_lawyer_stmt->close();
                    
                    if ($lawyer_existing_requests > 0) {
                        $_SESSION['error_message'] = "This lawyer already has an active apprentice. Please choose a different lawyer or wait until their current apprenticeship is completed.";
                    } else {
                        // Set the constraint column for database-level enforcement
                        $stmt = $conn->prepare("INSERT INTO apprenticeship_requests (student_id, lawyer_id, message, status, active_lawyer_constraint, created_at) VALUES (?, ?, ?, 'pending', ?, NOW())");
                        $stmt->bind_param("iisi", $student_id, $lawyer_id, $message, $lawyer_id);
                        
                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = "Apprenticeship request sent successfully!";
                        } else {
                            $_SESSION['error_message'] = "Failed to send request. Please try again.";
                        }
                        $stmt->close();
                    }
                }
            } else {
                $_SESSION['error_message'] = "Please fill in all required fields.";
            }
            header("Location: student_dashboard.php#apprenticeship");
            exit;
            
        case 'book_appointment':
            $lawyer_id = (int)($_POST['lawyer_id'] ?? 0);
            $appointment_date = $_POST['appointment_date'] ?? '';
            $appointment_time = $_POST['appointment_time'] ?? '';
            $message = trim($_POST['appointment_message'] ?? '');
            
            if ($lawyer_id > 0 && !empty($appointment_date) && !empty($appointment_time)) {
                // Check if appointment slot is already taken
                $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE lawyer_id = ? AND date = ? AND time = ?");
                $check_stmt->bind_param("iss", $lawyer_id, $appointment_date, $appointment_time);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                $count = $result->fetch_assoc()['count'];
                $check_stmt->close();
                
                if ($count == 0) {
                    // Use student_id instead of client_id for student appointments
                    $stmt = $conn->prepare("INSERT INTO appointments (student_id, lawyer_id, date, time, message, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
                    $stmt->bind_param("iisss", $student_id, $lawyer_id, $appointment_date, $appointment_time, $message);
                    
                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = "Appointment request sent successfully!";
                        
                        // Notify lawyer
                        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                        $msg = "New appointment request from student: " . ($profile['full_name'] ?? 'Student');
                        $notify_stmt->bind_param("is", $lawyer_id, $msg);
                        $notify_stmt->execute();
                        $notify_stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to book appointment. Please try again.";
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error_message'] = "This time slot is already taken. Please choose another time.";
                }
            } else {
                $_SESSION['error_message'] = "Please fill in all required fields.";
            }
            header("Location: student_dashboard.php");
            exit;
            
        case 'cancel_appointment':
            $appointment_id = (int)($_POST['appointment_id'] ?? 0);
            
            if ($appointment_id > 0) {
                $verify_stmt = $conn->prepare("SELECT id, lawyer_id FROM appointments WHERE id = ? AND student_id = ? AND status = 'Pending'");
                $verify_stmt->bind_param("ii", $appointment_id, $student_id);
                $verify_stmt->execute();
                $result = $verify_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $appointment = $result->fetch_assoc();
                    $lawyer_id = $appointment['lawyer_id'];
                    
                    $delete_stmt = $conn->prepare("DELETE FROM appointments WHERE id = ?");
                    $delete_stmt->bind_param("i", $appointment_id);
                    
                    if ($delete_stmt->execute()) {
                        $_SESSION['success_message'] = "Appointment cancelled successfully!";
                        
                        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                        $msg = "Student cancelled an appointment: " . ($profile['full_name'] ?? 'Student');
                        $notify_stmt->bind_param("is", $lawyer_id, $msg);
                        $notify_stmt->execute();
                        $notify_stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to cancel appointment.";
                    }
                    $delete_stmt->close();
                } else {
                    $_SESSION['error_message'] = "Appointment not found or cannot be cancelled.";
                }
                $verify_stmt->close();
            }
            header("Location: student_dashboard.php#appointments");
            exit;
            
        case 'send_message':
            $receiver_id = (int)($_POST['receiver_id'] ?? 0);
            $message_content = trim($_POST['message'] ?? '');
            
            if ($receiver_id > 0 && !empty($message_content)) {
                // Students use sender_id; client_id is NULL since students aren't in clients table
                // The sender_id field properly identifies the student
                $stmt = $conn->prepare("INSERT INTO messages (lawyer_id, client_id, sender_id, sender_role, message, created_at) VALUES (?, NULL, ?, 'client', ?, NOW())");
                $stmt->bind_param("iis", $receiver_id, $student_id, $message_content);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Message sent successfully!";
                    
                    $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                    $msg = "New message from student: " . ($profile['full_name'] ?? 'Student');
                    $notify_stmt->bind_param("is", $receiver_id, $msg);
                    $notify_stmt->execute();
                    $notify_stmt->close();
                } else {
                    $_SESSION['error_message'] = "Failed to send message: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $_SESSION['error_message'] = "Please select a recipient and enter a message.";
            }
            header("Location: student_dashboard.php#messages");
            exit;
            
        case 'update_profile':
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $university = trim($_POST['university'] ?? '');
            $faculty = trim($_POST['faculty'] ?? '');
            $year_of_study = trim($_POST['year_of_study'] ?? '');
            $degree_program = trim($_POST['degree_program'] ?? '');
            $expected_graduation_year = trim($_POST['expected_graduation_year'] ?? '');
            $gpa = floatval($_POST['gpa'] ?? 0);
            $areas_of_interest = trim($_POST['areas_of_interest'] ?? '');
            $academic_achievements = trim($_POST['academic_achievements'] ?? '');
            
            // Phone validation
            if (!empty($phone) && !preg_match('/^\d{10}$/', $phone)) {
                $_SESSION['error_message'] = "Phone number must be exactly 10 digits.";
                header("Location: student_dashboard.php#profile");
                exit;
            }
            
            // Update users table
            $userStmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $userStmt->bind_param("ssi", $full_name, $email, $student_id);
            $userResult = $userStmt->execute();
            $userStmt->close();
            
            // Update students table
            $studentStmt = $conn->prepare("
                UPDATE students SET 
                phone = ?, address = ?, city = ?, university = ?, faculty = ?, 
                year_of_study = ?, degree_program = ?, expected_graduation_year = ?, 
                gpa = ?, areas_of_interest = ?, academic_achievements = ?
                WHERE id = ?
            ");
            $studentStmt->bind_param("sssssssiissi", 
                $phone, $address, $city, $university, $faculty, 
                $year_of_study, $degree_program, $expected_graduation_year, 
                $gpa, $areas_of_interest, $academic_achievements, $student_id
            );
            $studentResult = $studentStmt->execute();
            $studentStmt->close();
            
            if ($userResult && $studentResult) {
                $_SESSION['success_message'] = "Profile updated successfully!";
                $_SESSION['name'] = $full_name; // Update session
            } else {
                $_SESSION['error_message'] = "Failed to update profile. Please try again.";
            }
            
            header("Location: student_dashboard.php#profile");
            exit;
            
        case 'update_assignment_status':
            $assignment_id = (int)($_POST['assignment_id'] ?? 0);
            $new_status = $_POST['new_status'] ?? '';
            $feedback = trim($_POST['feedback'] ?? '');
            
            if ($assignment_id > 0 && in_array($new_status, ['In Progress', 'Completed'])) {
                // Update assignment status and add student feedback
                $update_fields = "status = ?";
                $params = [$new_status];
                $types = "s";
                
                if ($new_status === 'Completed') {
                    $update_fields .= ", completed_date = NOW()";
                }
                
                if (!empty($feedback)) {
                    $update_fields .= ", feedback = ?";
                    $params[] = $feedback;
                    $types .= "s";
                }
                
                $params[] = $assignment_id;
                $params[] = $student_id;
                $types .= "ii";
                
                $stmt = $conn->prepare("UPDATE work_assignments SET $update_fields WHERE id = ? AND student_id = ?");
                $stmt->bind_param($types, ...$params);
                
                if ($stmt->execute()) {
                    // Notify lawyer about status update
                    $notify_stmt = $conn->prepare("
                        SELECT wa.lawyer_id, wa.title, u.full_name as student_name 
                        FROM work_assignments wa 
                        JOIN users u ON wa.student_id = u.id 
                        WHERE wa.id = ?
                    ");
                    $notify_stmt->bind_param("i", $assignment_id);
                    $notify_stmt->execute();
                    $result = $notify_stmt->get_result();
                    
                    if ($notification_data = $result->fetch_assoc()) {
                        $message = "Assignment '{$notification_data['title']}' status updated to '$new_status' by {$notification_data['student_name']}";
                        $lawyer_notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                        $lawyer_notify_stmt->bind_param("is", $notification_data['lawyer_id'], $message);
                        $lawyer_notify_stmt->execute();
                        $lawyer_notify_stmt->close();
                    }
                    $notify_stmt->close();
                    
                    $_SESSION['success_message'] = "Assignment status updated successfully!";
                } else {
                    $_SESSION['error_message'] = "Failed to update assignment status.";
                }
                $stmt->close();
            }
            header("Location: student_dashboard.php#assignments");
            exit;
            
        case 'mark_task_complete':
            $task_id = (int)($_POST['task_id'] ?? 0);
            if ($task_id > 0) {
                // Update the work assignment status
                $stmt = $conn->prepare("UPDATE work_assignments SET status = 'completed', updated_at = NOW() WHERE id = ? AND student_id = ?");
                $stmt->bind_param("ii", $task_id, $student_id);
                $stmt->execute();
                
                // Get lawyer_id for notification
                $lawyer_stmt = $conn->prepare("SELECT lawyer_id, title FROM work_assignments WHERE id = ?");
                $lawyer_stmt->bind_param("i", $task_id);
                $lawyer_stmt->execute();
                $lawyer_result = $lawyer_stmt->get_result();
                
                if ($lawyer_row = $lawyer_result->fetch_assoc()) {
                    $lawyer_id = $lawyer_row['lawyer_id'];
                    $assignment_title = $lawyer_row['title'];
                    
                    // Send notification to lawyer
                    $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                    $notification_message = "Student has completed the assignment: " . $assignment_title;
                    $notify_stmt->bind_param("is", $lawyer_id, $notification_message);
                    $notify_stmt->execute();
                    $notify_stmt->close();
                }
                
                $lawyer_stmt->close();
                $stmt->close();
                $_SESSION['success_message'] = "Task marked as completed successfully!";
            }
            header("Location: student_dashboard.php#tasks");
            exit;
    }
}

// Get student statistics
function getStudentStats($conn, $student_id) {
    $stats = [
        'active_apprenticeships' => 0,
        'completed_tasks' => 0,
        'pending_requests' => 0,
        'total_tasks' => 0,
        'total_appointments' => 0,
        'upcoming_appointments' => 0
    ];
    
    // Active apprenticeships
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE student_id = ? AND status = 'approved'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['active_apprenticeships'] = $row['count'];
    }
    $stmt->close();
    
    // Pending requests
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE student_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['pending_requests'] = $row['count'];
    }
    $stmt->close();
    
    // Task statistics (from work_assignments)
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM work_assignments WHERE student_id = ? GROUP BY status");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        if ($row['status'] === 'completed') {
            $stats['completed_tasks'] = $row['count'];
        }
        $stats['total_tasks'] += $row['count'];
    }
    $stmt->close();
    
    // Appointment statistics
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['total_appointments'] = $row['count'];
    }
    $stmt->close();
    
    // Upcoming appointments (future dates with Accepted status)
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE student_id = ? AND status = 'Accepted' AND CONCAT(date, ' ', time) >= NOW()");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['upcoming_appointments'] = $row['count'];
    }
    $stmt->close();
    
    return $stats;
}

// Get available lawyers for apprenticeship
function getAvailableLawyers($conn) {
    $stmt = $conn->prepare("
        SELECT u.id, u.full_name, l.practice_type as practice_areas, l.admission_year as experience_years, l.primary_courts as city 
        FROM users u 
        JOIN lawyers l ON u.id = l.id 
        WHERE u.role = 'lawyer' AND l.approved = 'approved'
        ORDER BY u.full_name
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get student's apprenticeship requests
function getApprenticeshipRequests($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT ar.*, u.full_name as lawyer_name 
        FROM apprenticeship_requests ar
        JOIN users u ON ar.lawyer_id = u.id
        WHERE ar.student_id = ?
        ORDER BY ar.created_at DESC
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get student's tasks (work assignments from lawyers)
function getStudentTasks($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT wa.*, u.full_name as lawyer_name, l.practice_type
        FROM work_assignments wa
        JOIN users u ON wa.lawyer_id = u.id
        JOIN lawyers l ON wa.lawyer_id = l.id
        WHERE wa.student_id = ?
        ORDER BY wa.created_at DESC
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get announcements
function getAnnouncements($conn) {
    $stmt = $conn->prepare("SELECT * FROM announcements WHERE target_role IN ('all', 'student') AND is_active = 1 ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get work assignments for student
function getWorkAssignments($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT wa.*, u.full_name as lawyer_name, l.practice_type
        FROM work_assignments wa
        JOIN users u ON wa.lawyer_id = u.id
        JOIN lawyers l ON wa.lawyer_id = l.id
        WHERE wa.student_id = ?
        ORDER BY wa.created_at DESC
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Check if student has existing apprenticeship request
function hasExistingApprenticeshipRequest($conn, $student_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE student_id = ? AND (status = 'pending' OR status = 'approved')");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return $count > 0;
}

// Get student appointments
function getStudentAppointments($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT a.*, u.full_name as lawyer_name, l.practice_type, u.email as lawyer_email, l.phone as lawyer_phone
        FROM appointments a
        JOIN users u ON a.lawyer_id = u.id
        LEFT JOIN lawyers l ON a.lawyer_id = l.id
        WHERE a.student_id = ?
        ORDER BY a.date DESC, a.time DESC
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get student messages
function getStudentMessages($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT m.*, 
               u.full_name as lawyer_name,
               l.practice_type,
               l.phone as lawyer_phone,
               u.email as lawyer_email
        FROM messages m
        LEFT JOIN users u ON m.lawyer_id = u.id
        LEFT JOIN lawyers l ON m.lawyer_id = l.id
        WHERE (m.client_id = ? OR m.sender_id = ?)
        ORDER BY m.created_at DESC
    ");
    $stmt->bind_param("ii", $student_id, $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get lawyers for messaging (only those who approved student's apprenticeship request)
function getLawyersForMessaging($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT DISTINCT u.id, u.full_name, l.practice_type
        FROM users u
        JOIN lawyers l ON u.id = l.id
        JOIN apprenticeship_requests ar ON ar.lawyer_id = u.id
        WHERE u.role = 'lawyer' 
        AND l.approved = 'approved'
        AND ar.student_id = ?
        AND ar.status = 'approved'
        ORDER BY u.full_name
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$stats = getStudentStats($conn, $student_id);
$lawyers = getAvailableLawyers($conn);
$requests = getApprenticeshipRequests($conn, $student_id);
$tasks = getStudentTasks($conn, $student_id);
$work_assignments = getWorkAssignments($conn, $student_id);
$announcements = getAnnouncements($conn);
$appointments = getStudentAppointments($conn, $student_id);
$messages = getStudentMessages($conn, $student_id);
$lawyers_for_messaging = getLawyersForMessaging($conn, $student_id);
$hasExistingRequest = hasExistingApprenticeshipRequest($conn, $student_id);

// Get unread notifications count
$unread_notifications = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND user_role = 'student' AND is_read = 0");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && ($row = $res->fetch_assoc())) {
    $unread_notifications = (int)$row['count'];
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - MyCourtConnect</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    
    <style>
        :root {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-tertiary: #334155;
            --accent-primary: #6366f1;
            --accent-secondary: #818cf8;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --border-radius: 12px;
            --transition: all 0.3s ease;
            --card-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
        }

        /* Layout */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--bg-secondary);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.3);
            padding: 1.5rem 1rem;
            position: fixed;
            height: 100vh;
            z-index: 100;
            transition: var(--transition);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            overflow-y: auto;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h4 {
            color: var(--accent-primary);
            font-weight: 700;
            font-size: 1.3rem;
            margin: 0;
        }

        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-nav-item {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 8px;
            transition: var(--transition);
            font-weight: 500;
        }

        .sidebar-nav-link:hover {
            background: rgba(99, 102, 241, 0.1);
            color: var(--accent-primary);
        }

        .sidebar-nav-link.active {
            background: rgba(99, 102, 241, 0.2);
            color: var(--accent-primary);
        }

        .sidebar-nav-link i {
            width: 20px;
            margin-right: 12px;
            font-size: 1.1rem;
        }

        .sidebar-section {
            padding: 1rem 1.5rem 0.5rem;
            margin-top: 1.5rem;
            color: var(--text-muted);
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-section:first-child {
            margin-top: 0;
            border-top: none;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 2rem;
            min-height: 100vh;
        }

        /* Header */
        .dashboard-header {
            background: var(--bg-secondary);
            padding: 1.5rem 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--card-shadow);
        }

        .dashboard-header h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
        }

        /* Notification Button */
        .notification-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: var(--transition);
        }

        .notification-btn:hover {
            background: var(--bg-tertiary);
            color: var(--accent-primary);
        }

        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--danger);
            color: white;
            font-size: 0.7rem;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notification-item {
            padding: 12px 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
            background: transparent;
            cursor: pointer;
        }

        .notification-item:hover {
            background: rgba(99, 102, 241, 0.1);
        }

        .notification-item.unread {
            background: rgba(99, 102, 241, 0.15);
            border-left: 3px solid var(--accent-primary);
        }

        .notification-icon {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.1);
            margin-right: 12px;
        }

        .notification-content {
            font-size: 0.9rem;
            margin-bottom: 4px;
            color: var(--text-primary);
            line-height: 1.4;
        }

        .notification-time {
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* Cards */
        .dashboard-card {
            background: var(--bg-secondary);
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
        }

        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }

        .card-header {
            background: rgba(99, 102, 241, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
            color: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 30px rgba(99, 102, 241, 0.4);
        }

        .stat-card[onclick] {
            cursor: pointer;
        }

        .stat-card[onclick]:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 20px 40px rgba(99, 102, 241, 0.5);
        }

        .stat-card.secondary {
            background: linear-gradient(135deg, #10b981, #059669);
        }

        .stat-card.accent {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .stat-card.success {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.95rem;
            opacity: 0.9;
        }

        /* Buttons */
        .btn-primary {
            background: var(--accent-primary);
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-primary:hover {
            background: var(--accent-secondary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
        }

        .btn-success {
            background: var(--success);
            border: none;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-danger {
            background: var(--danger);
            border: none;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-outline-primary {
            color: var(--accent-primary);
            border-color: var(--accent-primary);
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: var(--accent-primary);
            color: white;
        }

        /* Badges */
        .badge {
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .status-approved, .status-completed, .badge-success {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
        }

        .status-pending, .badge-warning {
            background: rgba(245, 158, 11, 0.2);
            color: var(--warning);
        }

        .status-rejected, .status-inactive, .badge-danger {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }

        .status-in_progress, .badge-info {
            background: rgba(99, 102, 241, 0.2);
            color: var(--accent-primary);
        }

        /* Forms */
        .form-control, .form-select {
            background: var(--bg-tertiary);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border-radius: 8px;
            padding: 0.6rem 1rem;
        }

        .form-control:focus, .form-select:focus {
            background: var(--bg-tertiary);
            border-color: var(--accent-primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }

        .form-label {
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        /* Modal */
        .modal-content {
            background: var(--bg-secondary);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius);
        }

        .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(99, 102, 241, 0.1);
        }

        .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Dropdown Menu */
        .dropdown-menu {
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            border-radius: var(--border-radius);
            padding: 0.5rem;
            min-width: 300px;
            background: var(--bg-secondary);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .dropdown-header {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 600;
        }

        .dropdown-item {
            color: var(--text-primary);
            border-radius: 6px;
            transition: var(--transition);
            padding: 0.5rem 1rem;
        }

        .dropdown-item:hover {
            background: rgba(13, 110, 253, 0.1);
            color: var(--text-primary);
        }

        .dropdown-divider {
            border-color: rgba(255, 255, 255, 0.1);
        }

        /* Tables */
        .table {
            color: var(--text-primary);
        }

        .table thead th {
            background: var(--bg-tertiary);
            border-color: rgba(255, 255, 255, 0.1);
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            border-color: rgba(255, 255, 255, 0.1);
            vertical-align: middle;
        }

        .table-hover tbody tr:hover {
            background: rgba(99, 102, 241, 0.05);
        }

        /* Alerts */
        .alert {
            border-radius: var(--border-radius);
            border: none;
            padding: 1rem 1.5rem;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border-left: 4px solid var(--warning);
        }

        .alert-info {
            background: rgba(99, 102, 241, 0.1);
            color: var(--accent-primary);
            border-left: 4px solid var(--accent-primary);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 3rem;
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        /* Lawyer Cards */

        /* Messaging Section */
        .messaging-section {
            margin-bottom: 3rem;
        }

        .messaging-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .message-card {
            background: var(--bg-tertiary);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            transition: var(--transition);
            border-left: 4px solid #28a745;
            border: 1px solid rgba(40, 167, 69, 0.2);
        }

        .message-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.2);
            border-color: #28a745;
        }

        .message-card .user-info h5 {
            color: var(--text-primary);
            font-weight: 600;
        }

        .message-actions {
            margin-top: 1rem;
        }

        .message-actions .btn {
            transition: all 0.3s ease;
        }

        .message-actions .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .section-header {
            margin-bottom: 2rem;
        }

        .section-header h2 {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .section-header p {
            color: var(--text-muted);
            margin-bottom: 0;
        }

        .lawyer-card {
            transition: transform 0.3s ease;
        }

        .lawyer-card:hover {
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .btn-outline-success {
            color: var(--success);
            border-color: var(--success);
        }

        .btn-outline-success:hover {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        /* Additional color classes for lawyer details */
        .text-purple {
            color: #a855f7 !important;
        }

        .text-cyan {
            color: #06b6d4 !important;
        }

        /* Enhanced lawyer card styling */
        .lawyer-card .card {
            transition: all 0.3s ease;
            border: 1px solid var(--dark-border) !important;
        }

        .lawyer-card .card:hover {
            border-color: var(--primary) !important;
            box-shadow: 0 8px 25px rgba(124, 58, 237, 0.15);
        }

        /* Badge styling */
        .badge-sm {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        /* Enhanced button styles */
        .btn-outline-info {
            color: var(--info);
            border-color: var(--info);
        }

        .btn-outline-info:hover {
            background: var(--info);
            border-color: var(--info);
            color: white;
        }

        .form-control, .form-select {
            background-color: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .form-control:focus, .form-select:focus {
            background-color: var(--dark-card);
            border-color: var(--primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
        }

        .input-group-text {
            background-color: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-secondary);
        }

        .modal-content {
            background-color: var(--dark-card);
            color: var(--text-primary);
        }

        .modal-header {
            border-bottom: 1px solid var(--dark-border);
        }

        .modal-footer {
            border-top: 1px solid var(--dark-border);
        }

        .card-header {
            background-color: var(--dark-card);
            border-bottom: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .text-muted {
            color: var(--text-secondary) !important;
        }

        .alert {
            background-color: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .alert-info {
            background-color: rgba(14, 165, 233, 0.1);
            border-color: var(--info);
            color: var(--info);
        }

        .alert-warning {
            background-color: rgba(245, 158, 11, 0.1);
            border-color: var(--warning);
            color: var(--warning);
        }

        .alert-danger {
            background-color: rgba(239, 68, 68, 0.1);
            border-color: var(--danger);
            color: var(--danger);
        }
        
        .dashboard-card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            color: var(--text-primary);
        }
        
        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
        }
        
        .stat-card {
            background: var(--primary);
            color: white;
            text-align: center;
            padding: 2rem;
            border: none;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.4);
        }
        
        .stat-card.secondary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .stat-card.accent {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        }
        
        .stat-card.success {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .profile-header {
            background: var(--primary);
            color: white;
            padding: 2rem;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .nav-pills .nav-link {
            border-radius: 50px;
            margin: 0 0.2rem;
            transition: var(--transition);
            color: var(--text-secondary);
        }
        
        .nav-pills .nav-link.active {
            background: var(--primary);
            color: white;
        }
        
        .nav-pills .nav-link:hover {
            background: var(--dark-card);
            color: var(--text-primary);
        }
        
        .btn-gradient {
            background: var(--primary);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 0.7rem 1.5rem;
            transition: var(--transition);
        }
        
        .btn-gradient:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--box-shadow);
            color: white;
        }
        
        .task-item {
            border-left: 4px solid var(--primary);
            margin-bottom: 1rem;
            padding: 1rem;
            background: var(--dark-card);
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
            color: var(--text-primary);
        }
        
        .task-item.completed {
            border-left-color: var(--success);
            opacity: 0.8;
        }
        
        .verification-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .verification-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .verification-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .verification-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .navbar {
            background: linear-gradient(135deg, #1e40af, #3730a3) !important;
            box-shadow: 0 4px 20px rgba(30, 64, 175, 0.3);
            padding: 15px 0;
            border-bottom: 3px solid #3730a3;
            position: sticky;
            top: 0;
            z-index: 1000;
            margin-bottom: 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: #ffffff !important;
            font-size: 1.5rem;
        }
        
        .navbar-brand i {
            color: #fbbf24 !important;
        }
        
        .card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            color: var(--text-primary);
        }
        
        .card-header {
            background: var(--dark-card);
            border-bottom: 1px solid var(--dark-border);
            color: var(--text-primary);
        }
        
        .form-control {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
            border-radius: var(--border-radius);
        }
        
        .form-control:focus {
            background: var(--dark-card);
            border-color: var(--primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
        }
        
        .form-control::placeholder {
            color: var(--text-secondary);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
        }
        
        .text-muted {
            color: var(--text-secondary) !important;
        }
        
        .user-welcome {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .notification-bell {
            position: relative;
            color: var(--text-primary);
            font-size: 1.2rem;
            margin-right: 15px;
        }
        
        .notification-dot {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 12px;
            height: 12px;
            background: #ef4444;
            border-radius: 50%;
            border: 2px solid var(--dark-card);
        }
        
        .btn-back {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        
        .btn-back:hover {
            background: var(--primary);
            color: white;
        }

        /* Work Assignments Styling */
        .assignment-card {
            transition: all 0.3s ease;
            border: 1px solid var(--dark-border) !important;
        }

        .assignment-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.15);
        }

        .badge-sm {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
        }

        .assignment-card .border-top {
            border-color: var(--dark-border) !important;
        }

        #statusFilter, #priorityFilter, #assignmentSearch {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        #statusFilter:focus, #priorityFilter:focus, #assignmentSearch:focus {
            background: var(--dark-card);
            border-color: var(--primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
        }

        #statusFilter option, #priorityFilter option {
            background: var(--dark-card);
            color: var(--text-primary);
        }

        .assignment-card .text-light {
            color: #e5e5e5 !important;
        }

        .assignment-card .bg-dark {
            background: #1a1a1a !important;
        }

        /* Header Dropdown Styling */
        .dropdown-menu {
            background: var(--dark-card) !important;
            border: 1px solid var(--dark-border) !important;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            min-width: 200px;
        }

        .dropdown-item {
            color: var(--text-primary) !important;
            padding: 0.75rem 1rem;
            border-radius: 4px;
            margin: 0.25rem;
            transition: var(--transition);
        }

        .dropdown-item:hover {
            background: var(--primary) !important;
            color: white !important;
        }

        .dropdown-item:hover i {
            color: white !important;
        }

        .dropdown-divider {
            border-color: var(--dark-border) !important;
            margin: 0.5rem 0;
        }

        .dropdown-toggle::after {
            display: none;
        }

        .navbar .dropdown-toggle {
            border: none;
            background: none;
            color: white;
        }

        .navbar .dropdown-toggle:hover {
            opacity: 0.9;
        }

        /* Quick Actions Card Styling */
        .card-header h6 {
            color: var(--text-primary);
            font-weight: 600;
        }

        .btn-outline-primary {
            border-color: var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .btn-outline-success {
            border-color: var(--success);
            color: var(--success);
            background: transparent;
        }

        .btn-outline-success:hover {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        /* Badge styling in buttons */
        .btn .badge {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
        }

        /* Pulse animation for tab highlighting */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); box-shadow: 0 4px 20px rgba(124, 58, 237, 0.3); }
            100% { transform: scale(1); }
        }

        /* Quick Action Buttons Styling */
        .btn.py-3 {
            transition: all 0.3s ease;
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn.py-3::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn.py-3:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn.py-3:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }

        .btn.py-3 i {
            transition: transform 0.3s ease;
        }

        .btn.py-3:hover i {
            transform: scale(1.1);
        }

        .btn-primary.py-3 {
            background: linear-gradient(135deg, var(--accent-primary), #8b5cf6);
        }

        .btn-success.py-3 {
            background: linear-gradient(135deg, var(--success), #059669);
        }

        .btn-info.py-3 {
            background: linear-gradient(135deg, #3b82f6, #06b6d4);
        }

        /* Appointment & Message Mini Cards */
        .appointment-card-mini,
        .message-card-mini {
            transition: all 0.3s ease;
        }

        .appointment-card-mini:hover,
        .message-card-mini:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .appointment-card-mini .badge {
            font-size: 0.7rem;
            padding: 0.35rem 0.6rem;
        }

        .message-card-mini {
            cursor: pointer;
        }

        .message-card-mini:hover {
            background: var(--bg-tertiary) !important;
        }

        /* Lawyer Preview Cards */
        .lawyer-preview-card {
            background: var(--bg-tertiary);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--border-radius);
            transition: all 0.3s ease;
        }

        .lawyer-preview-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.2);
            border-color: var(--accent-primary);
        }

        .lawyer-preview-card .user-avatar {
            width: 50px;
            height: 50px;
            font-size: 1.2rem;
        }

        .lawyer-preview-card .btn-sm {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-gavel" style="font-size: 1.5rem; color: var(--accent-primary); margin-right: 0.5rem;"></i>
                <h4>MyCourtConnect</h4>
            </div>
            <ul class="sidebar-nav">
                <!-- Dashboard Section -->
                <div class="sidebar-section">Dashboard</div>
                <li class="sidebar-nav-item">
                    <a href="#overview" class="sidebar-nav-link active" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-home"></i>
                        Overview
                    </a>
                </li>

                <!-- Learning Section -->
                <div class="sidebar-section">Learning</div>
                <li class="sidebar-nav-item">
                    <a href="#apprenticeship" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-graduation-cap"></i>
                        Apprenticeships
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a href="#tasks" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-tasks"></i>
                        My Tasks
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a href="#work-assignments" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-briefcase"></i>
                        Work Assignments
                    </a>
                </li>

                <!-- Communication Section -->
                <div class="sidebar-section">Communication</div>
                <li class="sidebar-nav-item">
                    <a href="#appointments" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-calendar-alt"></i>
                        Appointments
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a href="#messages" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-envelope"></i>
                        Messages
                    </a>
                </li>

                <!-- Settings Section -->
                <div class="sidebar-section">Settings</div>
                <li class="sidebar-nav-item">
                    <a href="#profile" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-user"></i>
                        Profile
                    </a>
                </li>
                <li class="sidebar-nav-item">
                    <a href="#announcements" class="sidebar-nav-link" data-bs-toggle="tab" onclick="updateActiveLink(this)">
                        <i class="fas fa-bullhorn"></i>
                        Announcements
                    </a>
                </li>

                <li class="sidebar-nav-item" style="margin-top: auto; padding-top: 2rem;">
                    <a href="logout.php" class="sidebar-nav-link" style="color: var(--danger);">
                        <i class="fas fa-sign-out-alt"></i>
                        Logout
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <div>
                    <h2>Student Dashboard</h2>
                    <p class="text-muted mb-0">Welcome back, <?= htmlspecialchars($profile['full_name']) ?>!</p>
                </div>
                <div class="header-actions">
                    <!-- Notification Dropdown -->
                    <div class="dropdown">
                        <button class="notification-btn" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="markNotificationsAsRead()">
                            <i class="fas fa-bell"></i>
                            <?php if ($unread_notifications > 0): ?>
                                <span class="notification-badge" id="notificationBadge"><?= $unread_notifications ?></span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <div id="notificationList">
                                <li class="notification-item">
                                    <div class="notification-content">Loading notifications...</div>
                                </li>
                            </div>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center" href="#messages" onclick="navigateToMessages(); return false;">View all</a></li>
                        </ul>
                    </div>

                    <div class="user-info">
                        <div class="user-avatar">
                            <?= strtoupper(substr($profile['full_name'], 0, 2)) ?>
                        </div>
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($profile['full_name']) ?></div>
                            <small class="text-muted">Student</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= $stats['active_apprenticeships'] ?></div>
                    <div class="stat-label"><i class="fas fa-graduation-cap me-2"></i>Active Apprenticeships</div>
                </div>
                <div class="stat-card secondary">
                    <div class="stat-value"><?= $stats['pending_requests'] ?></div>
                    <div class="stat-label"><i class="fas fa-clock me-2"></i>Pending Requests</div>
                </div>
                <div class="stat-card accent" style="cursor: pointer;" onclick="navigateToAppointments()">
                    <div class="stat-value"><?= $stats['upcoming_appointments'] ?></div>
                    <div class="stat-label"><i class="fas fa-calendar-check me-2"></i>Upcoming Appointments</div>
                </div>
                <div class="stat-card accent">
                    <div class="stat-value"><?= $stats['total_tasks'] ?></div>
                    <div class="stat-label"><i class="fas fa-tasks me-2"></i>Total Tasks</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-value"><?= $stats['completed_tasks'] ?></div>
                    <div class="stat-label"><i class="fas fa-check-circle me-2"></i>Completed Tasks</div>
                </div>
            </div>

            <!-- Alerts and Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($_SESSION['error_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Welcome message for new students -->
                <?php if (empty($profile['university']) || empty($profile['phone'])): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <div class="d-flex">
                            <i class="fas fa-info-circle fa-2x me-3"></i>
                            <div>
                                <h5 class="alert-heading">Welcome to MyCourtConnect!</h5>
                                <p class="mb-2">Your student account has been created successfully. To get the most out of the platform, please complete your profile information.</p>
                                <button class="btn btn-primary btn-sm" onclick="document.querySelector('#profile-tab').click()">
                                    <i class="fas fa-user-edit me-1"></i>Complete Profile
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Verification status notice -->
                <?php if (isset($profile['verification_status']) && $profile['verification_status'] === 'pending'): ?>
                    <div class="alert alert-warning" role="alert">
                        <i class="fas fa-clock me-2"></i>
                        <strong>Account Verification Pending:</strong> Your student account is awaiting verification by an administrator. 
                        You can use all features, but some may be limited until verification is complete.
                    </div>
                <?php elseif (isset($profile['verification_status']) && $profile['verification_status'] === 'rejected'): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-times-circle me-2"></i>
                        <strong>Account Verification Rejected:</strong> Please contact the administrator for more information.
                    </div>
                <?php endif; ?>

                <div class="tab-content" id="dashboardTabsContent">
                    
                    <!-- Overview Tab -->
                    <div class="tab-pane fade show active" id="overview" role="tabpanel">
                        <!-- Quick Actions -->
                        <div class="dashboard-card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <button class="btn btn-primary w-100 py-3" onclick="navigateToAppointments()">
                                            <i class="fas fa-calendar-plus fa-2x d-block mb-2"></i>
                                            <span class="fw-bold">Book Appointment</span>
                                            <small class="d-block mt-1">Schedule a meeting with a lawyer</small>
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-success w-100 py-3" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                            <i class="fas fa-envelope fa-2x d-block mb-2"></i>
                                            <span class="fw-bold">Send Message</span>
                                            <small class="d-block mt-1">Start a conversation with a lawyer</small>
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <button class="btn btn-info w-100 py-3" onclick="navigateToMyTasks()">
                                            <i class="fas fa-tasks fa-2x d-block mb-2"></i>
                                            <span class="fw-bold">My Tasks</span>
                                            <small class="d-block mt-1">View and manage your assignments</small>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Upcoming Appointments -->
                        <div class="row mb-4">
                            <div class="col-lg-6 mb-4">
                                <div class="dashboard-card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Upcoming Appointments</h5>
                                        <a href="#appointments" data-bs-toggle="tab" onclick="updateActiveLink(this)" class="btn btn-sm btn-outline-primary">
                                            View All
                                        </a>
                                    </div>
                                    <div class="card-body">
                                        <?php 
                                        $upcomingAppointments = array_filter($appointments, function($apt) {
                                            return strtotime($apt['date'] . ' ' . $apt['time']) >= time() && $apt['status'] === 'Accepted';
                                        });
                                        $upcomingAppointments = array_slice($upcomingAppointments, 0, 3);
                                        ?>
                                        
                                        <?php if (empty($upcomingAppointments)): ?>
                                            <div class="text-center py-4 text-muted">
                                                <i class="fas fa-calendar-times fa-3x mb-3" style="opacity: 0.3;"></i>
                                                <p class="mb-2">No upcoming appointments</p>
                                                <button class="btn btn-sm btn-primary" onclick="navigateToAppointments()">
                                                    <i class="fas fa-plus me-1"></i>Book Appointment
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($upcomingAppointments as $apt): 
                                                $datetime = strtotime($apt['date'] . ' ' . $apt['time']);
                                                $daysUntil = floor(($datetime - time()) / 86400);
                                            ?>
                                                <div class="appointment-card-mini border-start border-4 border-success p-3 mb-3" style="background: var(--bg-secondary); border-radius: 8px;">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <h6 class="text-white mb-1">
                                                                <i class="fas fa-user-tie me-2 text-success"></i>
                                                                <?= htmlspecialchars($apt['lawyer_name']) ?>
                                                            </h6>
                                                            <?php if (!empty($apt['practice_type'])): ?>
                                                                <span class="badge bg-info" style="font-size: 0.75rem;">
                                                                    <?= htmlspecialchars($apt['practice_type']) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($daysUntil == 0): ?>
                                                            <span class="badge bg-warning text-dark">Today</span>
                                                        <?php elseif ($daysUntil == 1): ?>
                                                            <span class="badge bg-info">Tomorrow</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary"><?= $daysUntil ?> days</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="d-flex align-items-center text-muted small">
                                                        <i class="fas fa-calendar me-2"></i>
                                                        <span class="me-3"><?= date('M d, Y', $datetime) ?></span>
                                                        <i class="fas fa-clock me-2"></i>
                                                        <span><?= date('g:i A', $datetime) ?></span>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                            
                                            <?php if (count($appointments) > 3): ?>
                                                <div class="text-center mt-3">
                                                    <a href="#appointments" data-bs-toggle="tab" onclick="updateActiveLink(this)" class="btn btn-sm btn-outline-primary">
                                                        View All Appointments (<?= count($appointments) ?>)
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6 mb-4">
                                <div class="dashboard-card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0"><i class="fas fa-envelope me-2"></i>Recent Messages</h5>
                                        <a href="#messages" data-bs-toggle="tab" onclick="updateActiveLink(this)" class="btn btn-sm btn-outline-primary">
                                            View All
                                        </a>
                                    </div>
                                    <div class="card-body">
                                        <?php 
                                        $recentMessages = array_slice($messages, 0, 3);
                                        ?>
                                        
                                        <?php if (empty($recentMessages)): ?>
                                            <div class="text-center py-4 text-muted">
                                                <i class="fas fa-inbox fa-3x mb-3" style="opacity: 0.3;"></i>
                                                <p class="mb-2">No messages yet</p>
                                                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                                    <i class="fas fa-plus me-1"></i>Send Message
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($recentMessages as $msg): 
                                                $isSent = ($msg['sender_id'] == $student_id);
                                            ?>
                                                <div class="message-card-mini p-3 mb-3" 
                                                     style="background: var(--bg-secondary); border-radius: 8px; border-left: 3px solid <?= $isSent ? 'var(--accent-primary)' : 'var(--success)' ?>;"
                                                     onclick="navigateToMessages()">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <h6 class="text-white mb-0" style="font-size: 0.9rem;">
                                                                <i class="fas fa-<?= $isSent ? 'paper-plane' : 'reply' ?> me-2"></i>
                                                                <?= $isSent ? 'To: ' : 'From: ' ?><?= htmlspecialchars($msg['lawyer_name'] ?? 'Unknown') ?>
                                                            </h6>
                                                        </div>
                                                        <small class="text-muted"><?= date('M d', strtotime($msg['created_at'])) ?></small>
                                                    </div>
                                                    <p class="text-muted small mb-0" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                        <?= htmlspecialchars(substr($msg['message'], 0, 60)) ?><?= strlen($msg['message']) > 60 ? '...' : '' ?>
                                                    </p>
                                                </div>
                                            <?php endforeach; ?>
                                            
                                            <?php if (count($messages) > 3): ?>
                                                <div class="text-center mt-3">
                                                    <a href="#messages" data-bs-toggle="tab" onclick="updateActiveLink(this)" class="btn btn-sm btn-outline-primary">
                                                        View All Messages (<?= count($messages) ?>)
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Available Lawyers Preview -->
                        <div class="dashboard-card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-users me-2"></i>Available Lawyers for Apprenticeship</h5>
                                <a href="#apprenticeship" data-bs-toggle="tab" onclick="updateActiveLink(this)" class="btn btn-sm btn-outline-primary">
                                    View All (<?= count($lawyers) ?>)
                                </a>
                            </div>
                            <div class="card-body">
                                <!-- Search and Filter Section -->
                                <div class="row mb-4">
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                                            <input type="text" class="form-control" id="overviewLawyerSearch" placeholder="Search lawyers by name...">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" id="overviewPracticeFilter">
                                            <option value="">All Practice Areas</option>
                                            <option value="Criminal Law">Criminal Law</option>
                                            <option value="Civil Law">Civil Law</option>
                                            <option value="Family Law">Family Law</option>
                                            <option value="Corporate Law">Corporate Law</option>
                                            <option value="Property Law">Property Law</option>
                                            <option value="Labor Law">Labor Law</option>
                                            <option value="Constitutional Law">Constitutional Law</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select class="form-select" id="overviewExperienceFilter">
                                            <option value="">All Experience Levels</option>
                                            <option value="0-2">0-2 years</option>
                                            <option value="3-5">3-5 years</option>
                                            <option value="6-10">6-10 years</option>
                                            <option value="10+">10+ years</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Quick Filter Badges -->
                                <div class="mb-4 text-center">
                                    <p class="text-muted small mb-2">Quick Filters:</p>
                                    <button class="btn btn-primary btn-sm me-2 mb-2" onclick="quickFilterOverview('Criminal Law')">
                                        <i class="fas fa-gavel me-1"></i>Criminal Law
                                    </button>
                                    <button class="btn btn-success btn-sm me-2 mb-2" onclick="quickFilterOverview('Civil Law')">
                                        <i class="fas fa-balance-scale me-1"></i>Civil Law
                                    </button>
                                    <button class="btn btn-info btn-sm me-2 mb-2" onclick="quickFilterOverview('Family Law')">
                                        <i class="fas fa-users me-1"></i>Family Law
                                    </button>
                                    <button class="btn btn-warning btn-sm me-2 mb-2" onclick="quickFilterOverview('Corporate Law')">
                                        <i class="fas fa-building me-1"></i>Corporate Law
                                    </button>
                                    <button class="btn btn-danger btn-sm me-2 mb-2" onclick="quickFilterOverview('Constitutional Law')">
                                        <i class="fas fa-landmark me-1"></i>Constitutional Law
                                    </button>
                                </div>

                                <!-- Search Placeholder -->
                                <div id="overviewSearchPlaceholder" class="text-center py-5">
                                    <i class="fas fa-search fa-4x mb-3" style="opacity: 0.3;"></i>
                                    <h5 class="text-muted">Search for Lawyers</h5>
                                    <p class="text-muted">Use the search filters above to find lawyers by name, practice area, or experience level.<br>Start typing to see available lawyers.</p>
                                </div>

                                <!-- Lawyers Container -->
                                <div id="overviewLawyersContainer" style="display: none;">
                                    <!-- Lawyers will be rendered here by JavaScript -->
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($tasks)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No recent activity found. Start by applying for an apprenticeship!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach (array_slice($tasks, 0, 5) as $task): ?>
                                        <div class="task-item <?= $task['status'] === 'completed' ? 'completed' : '' ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($task['title']) ?></h6>
                                                    <p class="text-muted mb-1">From: <?= htmlspecialchars($task['lawyer_name']) ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?= date('M d, Y', strtotime($task['created_at'])) ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'in_progress' ? 'warning' : 'secondary') ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $task['status'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    </div>
                    <!-- End Overview Tab -->

                    <!-- Apprenticeship Tab -->
                    <div class="tab-pane fade" id="apprenticeship" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-8 mb-4">
                                <!-- Available Lawyers -->
                                <div class="dashboard-card" id="lawyers-section">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Available Lawyers for Apprenticeship</h5>
                                    </div>
                                    <div class="card-body">
                                        <!-- Search and Filter Section -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                    <input type="text" class="form-control" id="lawyerSearch" placeholder="Search lawyers by name...">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <select class="form-select" id="practiceFilter">
                                                    <option value="">All Practice Areas</option>
                                                    <option value="Criminal Law">Criminal Law</option>
                                                    <option value="Civil Law">Civil Law</option>
                                                    <option value="Family Law">Family Law</option>
                                                    <option value="Corporate Law">Corporate Law</option>
                                                    <option value="Property Law">Property Law</option>
                                                    <option value="Labor Law">Labor Law</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <select class="form-select" id="experienceFilter">
                                                    <option value="">All Experience Levels</option>
                                                    <option value="0-2">0-2 years</option>
                                                    <option value="3-5">3-5 years</option>
                                                    <option value="6-10">6-10 years</option>
                                                    <option value="10+">10+ years</option>
                                                </select>
                                            </div>
                                        </div>

                                        <?php if (empty($lawyers)): ?>
                                            <div class="text-center py-4 text-muted">
                                                <i class="fas fa-user-tie fa-3x mb-3"></i>
                                                <p>No lawyers are currently accepting apprentices.</p>
                                            </div>
                                        <?php else: ?>
                                            <!-- Search Placeholder -->
                                            <div id="searchPlaceholder" class="text-center py-5">
                                                <div class="mb-4">
                                                    <i class="fas fa-search fa-4x text-muted opacity-50"></i>
                                                </div>
                                                <h5 class="text-muted mb-3">Search for Lawyers</h5>
                                                <p class="text-muted mb-4">
                                                    Use the search filters above to find lawyers by name, practice area, or experience level.<br>
                                                    Start typing to see available lawyers.
                                                </p>
                                                <div class="d-flex justify-content-center gap-2 flex-wrap">
                                                    <span class="badge bg-primary">Criminal Law</span>
                                                    <span class="badge bg-success">Civil Law</span>
                                                    <span class="badge bg-info">Family Law</span>
                                                    <span class="badge bg-warning">Corporate Law</span>
                                                    <span class="badge bg-danger">Constitutional Law</span>
                                                </div>
                                            </div>
                                            
                                            <!-- Lawyers Container (Hidden by default) -->
                                            <div class="row" id="lawyersContainer" style="display: none;">
                                                <?php foreach ($lawyers as $lawyer): ?>
                                                    <div class="col-md-6 mb-3 lawyer-card" data-name="<?= strtolower($lawyer['full_name']) ?>" data-practice="<?= htmlspecialchars($lawyer['practice_areas']) ?>" data-experience="<?= $lawyer['experience_years'] ?>">
                                                        <div class="card h-100 border-0" style="background: var(--dark-card); border: 1px solid var(--dark-border) !important;">
                                                            <div class="card-body p-4">
                                                                <!-- Lawyer Header -->
                                                                <div class="d-flex align-items-center mb-3">
                                                                    <div class="me-3">
                                                                        <div class="lawyer-avatar">
                                                                            <?= strtoupper(substr($lawyer['full_name'], 0, 1)) ?>
                                                                        </div>
                                                                    </div>
                                                                    <div class="flex-grow-1">
                                                                        <h6 class="card-title mb-1 text-white"><?= htmlspecialchars($lawyer['full_name']) ?></h6>
                                                                        <div class="d-flex align-items-center">
                                                                            <small class="text-muted me-2">Licensed Lawyer</small>
                                                                            <?php if (isset($lawyer['verification_status']) && $lawyer['verification_status'] === 'verified'): ?>
                                                                                <span class="badge bg-success badge-sm">
                                                                                    <i class="fas fa-check-circle me-1"></i>Verified
                                                                                </span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <!-- Detailed Information -->
                                                                <div class="mb-3">
                                                                    <!-- Practice Areas -->
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-gavel me-2 text-primary mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Practice Areas</small>
                                                                            <span class="text-white small"><?= htmlspecialchars($lawyer['practice_areas']) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    
                                                                    <!-- Experience -->
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-clock me-2 text-success mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Experience</small>
                                                                            <span class="text-white small"><?= $lawyer['experience_years'] ?> years of legal practice</span>
                                                                        </div>
                                                                    </div>
                                                                    
                                                                    <!-- Location -->
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-map-marker-alt me-2 text-info mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Location</small>
                                                                            <span class="text-white small"><?= htmlspecialchars($lawyer['city']) ?></span>
                                                                        </div>
                                                                    </div>

                                                                    <!-- Contact Information -->
                                                                    <?php if (!empty($lawyer['phone'])): ?>
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-phone me-2 text-warning mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Phone</small>
                                                                            <span class="text-white small"><?= htmlspecialchars($lawyer['phone']) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <?php endif; ?>

                                                                    <!-- Email -->
                                                                    <?php if (!empty($lawyer['email'])): ?>
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-envelope me-2 text-secondary mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Email</small>
                                                                            <span class="text-white small"><?= htmlspecialchars($lawyer['email']) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <?php endif; ?>

                                                                    <!-- Practice Type -->
                                                                    <?php if (!empty($lawyer['practice_type'])): ?>
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-building me-2 text-purple mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Practice Type</small>
                                                                            <span class="text-white small"><?= htmlspecialchars($lawyer['practice_type']) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <?php endif; ?>

                                                                    <!-- Available Times -->
                                                                    <?php if (!empty($lawyer['available_times'])): ?>
                                                                    <div class="d-flex align-items-start mb-2">
                                                                        <i class="fas fa-calendar-check me-2 text-cyan mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Available Times</small>
                                                                            <span class="text-white small"><?= htmlspecialchars($lawyer['available_times']) ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <?php endif; ?>

                                                                    <!-- Registration Date -->
                                                                    <div class="d-flex align-items-start mb-3">
                                                                        <i class="fas fa-user-plus me-2 text-muted mt-1"></i>
                                                                        <div class="flex-grow-1">
                                                                            <small class="text-muted d-block">Member Since</small>
                                                                            <span class="text-white small">
                                                                                <?= isset($lawyer['created_at']) ? date('F Y', strtotime($lawyer['created_at'])) : 'N/A' ?>
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                
                                                                <!-- Action Buttons -->
                                                                <div class="d-grid gap-2">
                                                                    <?php if ($hasExistingRequest): ?>
                                                                        <button class="btn btn-secondary btn-sm" disabled title="You already have an active apprenticeship request">
                                                                            <i class="fas fa-clock me-1"></i>Request Pending
                                                                        </button>
                                                                    <?php else: ?>
                                                                        <button class="btn btn-gradient btn-sm" onclick="openRequestModal(<?= $lawyer['id'] ?>, '<?= htmlspecialchars($lawyer['full_name']) ?>')">
                                                                            <i class="fas fa-paper-plane me-1"></i>Request Apprenticeship
                                                                        </button>
                                                                    <?php endif; ?>
                                                                    <button class="btn btn-outline-primary btn-sm" onclick="openAppointmentModal(<?= $lawyer['id'] ?>, '<?= htmlspecialchars($lawyer['full_name']) ?>')">
                                                                        <i class="fas fa-calendar-plus me-1"></i>Book Appointment
                                                                    </button>
                                                                    <button class="btn btn-outline-info btn-sm" onclick="showLawyerDetails(<?= $lawyer['id'] ?>)">
                                                                        <i class="fas fa-info-circle me-1"></i>View Full Profile
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <!-- My Requests -->
                                <div class="dashboard-card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>My Requests</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($requests)): ?>
                                            <p class="text-muted text-center py-3">No requests sent yet.</p>
                                        <?php else: ?>
                                            <?php foreach ($requests as $request): ?>
                                                <div class="mb-3 p-3 border rounded">
                                                    <h6 class="mb-1"><?= htmlspecialchars($request['lawyer_name']) ?></h6>
                                                    <p class="small text-muted mb-2"><?= htmlspecialchars($request['message']) ?></p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="badge bg-<?= 
                                                            $request['status'] === 'approved' ? 'success' : 
                                                            ($request['status'] === 'rejected' ? 'danger' : 'warning') 
                                                        ?>">
                                                            <?= ucfirst($request['status']) ?>
                                                        </span>
                                                        <small class="text-muted"><?= date('M d', strtotime($request['created_at'])) ?></small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tasks Tab -->
                    <div class="tab-pane fade" id="tasks" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-tasks me-2"></i>My Tasks
                                    <small class="text-muted">- Assigned by Lawyers</small>
                                </h5>
                                <div class="text-muted small">
                                    Total: <span class="badge bg-primary"><?= count($tasks) ?></span>
                                </div>
                            </div>
                            <div class="card-body">
                                <?php if (empty($tasks)): ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-clipboard-list fa-3x mb-3" style="opacity: 0.3;"></i>
                                        <h5>No Tasks Assigned Yet</h5>
                                        <p>When lawyers assign tasks to you, they will appear here.</p>
                                        <small class="text-muted">Complete your apprenticeship applications to get started!</small>
                                    </div>
                                <?php else: ?>
                                    <!-- Task Statistics -->
                                    <div class="row mb-4">
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-secondary h5 mb-1">
                                                    <?= count(array_filter($tasks, function($t) { return $t['status'] === 'pending'; })) ?>
                                                </div>
                                                <small class="text-muted">Pending</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-warning h5 mb-1">
                                                    <?= count(array_filter($tasks, function($t) { return $t['status'] === 'in_progress'; })) ?>
                                                </div>
                                                <small class="text-muted">In Progress</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-success h5 mb-1">
                                                    <?= count(array_filter($tasks, function($t) { return $t['status'] === 'completed'; })) ?>
                                                </div>
                                                <small class="text-muted">Completed</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-info h5 mb-1">
                                                    <?= count(array_filter($tasks, function($t) { return $t['priority'] === 'high'; })) ?>
                                                </div>
                                                <small class="text-muted">High Priority</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tasks List -->
                                    <div class="row">
                                        <?php foreach ($tasks as $task): ?>
                                            <div class="col-12 mb-3">
                                                <div class="task-item border rounded p-3 <?= $task['status'] === 'completed' ? 'completed' : '' ?>" 
                                                     style="background: var(--dark-card); border: 1px solid var(--dark-border) !important;">
                                                    
                                                    <!-- Task Header -->
                                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                                        <div class="flex-grow-1">
                                                            <h6 class="text-white mb-1">
                                                                <?= htmlspecialchars($task['title']) ?>
                                                                <?php if ($task['priority'] === 'high'): ?>
                                                                    <span class="badge bg-danger badge-sm ms-2">
                                                                        <i class="fas fa-exclamation-triangle me-1"></i>High Priority
                                                                    </span>
                                                                <?php elseif ($task['priority'] === 'medium'): ?>
                                                                    <span class="badge bg-warning badge-sm ms-2">
                                                                        <i class="fas fa-flag me-1"></i>Medium
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-info badge-sm ms-2">
                                                                        <i class="fas fa-flag me-1"></i>Low
                                                                    </span>
                                                                <?php endif; ?>
                                                            </h6>
                                                            <div class="text-muted small mb-2">
                                                                <i class="fas fa-user-tie me-1"></i>
                                                                Assigned by: <?= htmlspecialchars($task['lawyer_name']) ?>
                                                                <?php if (isset($task['practice_type'])): ?>
                                                                    <span class="ms-2 text-primary">
                                                                        <i class="fas fa-gavel me-1"></i><?= htmlspecialchars($task['practice_type']) ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div class="text-end">
                                                            <span class="badge bg-<?= 
                                                                $task['status'] === 'completed' ? 'success' : 
                                                                ($task['status'] === 'in_progress' ? 'warning' : 'secondary') 
                                                            ?> mb-2">
                                                                <i class="fas fa-<?= 
                                                                    $task['status'] === 'completed' ? 'check-circle' : 
                                                                    ($task['status'] === 'in_progress' ? 'clock' : 'circle') 
                                                                ?> me-1"></i>
                                                                <?= ucfirst(str_replace('_', ' ', $task['status'])) ?>
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <!-- Task Description -->
                                                    <div class="mb-3">
                                                        <p class="text-light mb-2"><?= htmlspecialchars($task['description']) ?></p>
                                                    </div>

                                                    <!-- Task Details -->
                                                    <div class="row text-muted small mb-3">
                                                        <div class="col-md-4">
                                                            <i class="fas fa-calendar-plus me-1"></i>
                                                            Assigned: <?= date('M j, Y', strtotime($task['created_at'])) ?>
                                                        </div>
                                                        <?php if ($task['due_date']): ?>
                                                            <div class="col-md-4">
                                                                <i class="fas fa-calendar-alt me-1"></i>
                                                                Due: <?= date('M j, Y g:i A', strtotime($task['due_date'])) ?>
                                                                <?php
                                                                $dueTime = strtotime($task['due_date']);
                                                                $timeLeft = $dueTime - time();
                                                                if ($timeLeft > 0 && $task['status'] !== 'completed'):
                                                                    $days = floor($timeLeft / (24 * 3600));
                                                                    $hours = floor(($timeLeft % (24 * 3600)) / 3600);
                                                                    if ($days > 0): ?>
                                                                        <span class="badge bg-info ms-2"><?= $days ?> days left</span>
                                                                    <?php elseif ($hours > 0): ?>
                                                                        <span class="badge bg-warning ms-2"><?= $hours ?> hours left</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-danger ms-2">Due soon!</span>
                                                                    <?php endif; ?>
                                                                <?php elseif ($timeLeft < 0 && $task['status'] !== 'completed'): ?>
                                                                    <span class="badge bg-danger ms-2">Overdue</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($task['updated_at'] && $task['updated_at'] !== $task['created_at']): ?>
                                                            <div class="col-md-4">
                                                                <i class="fas fa-edit me-1"></i>
                                                                Updated: <?= date('M j, Y', strtotime($task['updated_at'])) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>

                                                    <!-- Student Feedback Display -->
                                                    <?php if ($task['feedback']): ?>
                                                        <div class="border-top pt-3 mb-3" style="border-color: var(--dark-border) !important;">
                                                            <h6 class="text-muted small mb-2">
                                                                <i class="fas fa-comment-dots me-1"></i>Your Feedback:
                                                            </h6>
                                                            <p class="text-light small bg-dark p-2 rounded"><?= htmlspecialchars($task['feedback']) ?></p>
                                                        </div>
                                                    <?php endif; ?>

                                                    <!-- Action Buttons -->
                                                    <div class="d-flex justify-content-end gap-2">
                                                        <?php if ($task['status'] !== 'completed'): ?>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="action" value="mark_task_complete">
                                                                <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                                                <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark this task as completed?')">
                                                                    <i class="fas fa-check me-1"></i>Mark Complete
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <span class="text-success small">
                                                                <i class="fas fa-check-circle me-1"></i>Task Completed
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Work Assignments Tab -->
                    <div class="tab-pane fade" id="work-assignments" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="fas fa-briefcase me-2"></i>Work Assignments
                                    <small class="text-muted">- Assigned by Lawyers</small>
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php 
                                $assignments = getWorkAssignments($conn, $student_id);
                                if (empty($assignments)): 
                                ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-briefcase fa-3x mb-3" style="opacity: 0.3;"></i>
                                        <h5>No Work Assignments Yet</h5>
                                        <p>When lawyers assign work to you, it will appear here.</p>
                                        <small class="text-muted">Complete your apprenticeship applications to get started!</small>
                                    </div>
                                <?php else: ?>
                                    <!-- Assignment Statistics -->
                                    <div class="row mb-4">
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-primary h4 mb-1">
                                                    <?= count(array_filter($assignments, function($a) { return $a['status'] === 'pending'; })) ?>
                                                </div>
                                                <small class="text-muted">Pending</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-warning h4 mb-1">
                                                    <?= count(array_filter($assignments, function($a) { return $a['status'] === 'in_progress'; })) ?>
                                                </div>
                                                <small class="text-muted">In Progress</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-success h4 mb-1">
                                                    <?= count(array_filter($assignments, function($a) { return $a['status'] === 'completed'; })) ?>
                                                </div>
                                                <small class="text-muted">Completed</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 col-sm-6 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--dark-card);">
                                                <div class="text-info h4 mb-1">
                                                    <?= count($assignments) ?>
                                                </div>
                                                <small class="text-muted">Total</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Filter Options -->
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <select class="form-select form-select-sm" id="statusFilter" onchange="filterAssignments()">
                                                <option value="">All Status</option>
                                                <option value="pending">Pending</option>
                                                <option value="in_progress">In Progress</option>
                                                <option value="completed">Completed</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <select class="form-select form-select-sm" id="priorityFilter" onchange="filterAssignments()">
                                                <option value="">All Priority</option>
                                                <option value="high">High Priority</option>
                                                <option value="medium">Medium Priority</option>
                                                <option value="low">Low Priority</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control form-control-sm" id="assignmentSearch" 
                                                   placeholder="Search assignments..." onkeyup="filterAssignments()">
                                        </div>
                                    </div>

                                    <!-- Assignments List -->
                                    <div id="assignmentsList">
                                        <?php foreach ($assignments as $assignment): ?>
                                            <div class="assignment-card mb-3 border rounded p-3" 
                                                 style="background: var(--dark-card); border: 1px solid var(--dark-border) !important;"
                                                 data-status="<?= $assignment['status'] ?>" 
                                                 data-priority="<?= $assignment['priority'] ?>"
                                                 data-search="<?= strtolower($assignment['title'] . ' ' . $assignment['description'] . ' ' . $assignment['lawyer_name']) ?>">
                                                
                                                <!-- Assignment Header -->
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <div class="flex-grow-1">
                                                        <h6 class="text-white mb-1"><?= htmlspecialchars($assignment['title']) ?></h6>
                                                        <div class="d-flex align-items-center text-muted small mb-2">
                                                            <i class="fas fa-user-tie me-2"></i>
                                                            <span>Assigned by: <?= htmlspecialchars($assignment['lawyer_name']) ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="text-end">
                                                        <!-- Status Badge -->
                                                        <span class="badge bg-<?= 
                                                            $assignment['status'] === 'completed' ? 'success' : 
                                                            ($assignment['status'] === 'in_progress' ? 'warning' : 'secondary') 
                                                        ?> mb-2">
                                                            <i class="fas fa-<?= 
                                                                $assignment['status'] === 'completed' ? 'check-circle' : 
                                                                ($assignment['status'] === 'in_progress' ? 'clock' : 'circle') 
                                                            ?> me-1"></i>
                                                            <?= ucfirst(str_replace('_', ' ', $assignment['status'])) ?>
                                                        </span><br>
                                                        
                                                        <!-- Priority Badge -->
                                                        <span class="badge bg-<?= 
                                                            $assignment['priority'] === 'high' ? 'danger' : 
                                                            ($assignment['priority'] === 'medium' ? 'warning' : 'info') 
                                                        ?> badge-sm">
                                                            <i class="fas fa-flag me-1"></i>
                                                            <?= ucfirst($assignment['priority']) ?> Priority
                                                        </span>
                                                    </div>
                                                </div>

                                                <!-- Assignment Content -->
                                                <div class="mb-3">
                                                    <p class="text-light mb-2"><?= htmlspecialchars($assignment['description']) ?></p>
                                                    
                                                    <!-- Due Date -->
                                                    <?php if ($assignment['due_date']): ?>
                                                        <div class="text-muted small mb-2">
                                                            <i class="fas fa-calendar-alt me-2"></i>
                                                            Due: <?= date('F j, Y \a\t g:i A', strtotime($assignment['due_date'])) ?>
                                                            <?php
                                                            $dueTime = strtotime($assignment['due_date']);
                                                            $timeLeft = $dueTime - time();
                                                            if ($timeLeft > 0 && $assignment['status'] !== 'completed'):
                                                                $days = floor($timeLeft / (24 * 3600));
                                                                $hours = floor(($timeLeft % (24 * 3600)) / 3600);
                                                                if ($days > 0): ?>
                                                                    <span class="badge bg-info ms-2"><?= $days ?> days left</span>
                                                                <?php elseif ($hours > 0): ?>
                                                                    <span class="badge bg-warning ms-2"><?= $hours ?> hours left</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-danger ms-2">Due soon!</span>
                                                                <?php endif; ?>
                                                            <?php elseif ($timeLeft < 0 && $assignment['status'] !== 'completed'): ?>
                                                                <span class="badge bg-danger ms-2">Overdue</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>

                                                    <!-- Assignment Details -->
                                                    <div class="row text-muted small">
                                                        <div class="col-md-6">
                                                            <i class="fas fa-calendar-plus me-1"></i>
                                                            Assigned: <?= date('M j, Y', strtotime($assignment['created_at'])) ?>
                                                        </div>
                                                        <?php if ($assignment['updated_at'] && $assignment['updated_at'] !== $assignment['created_at']): ?>
                                                            <div class="col-md-6 text-end">
                                                                <i class="fas fa-edit me-1"></i>
                                                                Updated: <?= date('M j, Y', strtotime($assignment['updated_at'])) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <!-- Feedback Display -->
                                                <?php if ($assignment['feedback']): ?>
                                                    <div class="border-top pt-3 mb-3" style="border-color: var(--dark-border) !important;">
                                                        <h6 class="text-muted small mb-2">
                                                            <i class="fas fa-comment-dots me-1"></i>Your Feedback:
                                                        </h6>
                                                        <p class="text-light small bg-dark p-2 rounded"><?= htmlspecialchars($assignment['feedback']) ?></p>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Action Buttons -->
                                                <div class="d-flex justify-content-end gap-2">
                                                    <?php if ($assignment['status'] === 'pending'): ?>
                                                        <button class="btn btn-warning btn-sm" onclick="updateAssignmentStatus(<?= $assignment['id'] ?>, 'in_progress')">
                                                            <i class="fas fa-play me-1"></i>Start Work
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['status'] === 'in_progress'): ?>
                                                        <button class="btn btn-success btn-sm" onclick="completeAssignment(<?= $assignment['id'] ?>)">
                                                            <i class="fas fa-check-circle me-1"></i>Mark Complete
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['status'] !== 'completed'): ?>
                                                        <button class="btn btn-primary btn-sm" onclick="addFeedback(<?= $assignment['id'] ?>)">
                                                            <i class="fas fa-comment me-1"></i>Add Feedback
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Tab -->
                    <div class="tab-pane fade" id="profile" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Update Profile</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="full_name" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                                   value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">Phone</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" pattern="[0-9]{10}"
                                                   title="Phone number must be exactly 10 digits"
                                                   value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="city" class="form-label">City</label>
                                            <input type="text" class="form-control" id="city" name="city" 
                                                   value="<?= htmlspecialchars($profile['city'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="2"><?= htmlspecialchars($profile['address'] ?? '') ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="university" class="form-label">University</label>
                                            <input type="text" class="form-control" id="university" name="university" 
                                                   value="<?= htmlspecialchars($profile['university'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="faculty" class="form-label">Faculty</label>
                                            <input type="text" class="form-control" id="faculty" name="faculty" 
                                                   value="<?= htmlspecialchars($profile['faculty'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="year_of_study" class="form-label">Year of Study</label>
                                            <select class="form-control" id="year_of_study" name="year_of_study">
                                                <option value="">Select Year</option>
                                                <option value="1" <?= ($profile['year_of_study'] ?? '') === '1' ? 'selected' : '' ?>>1st Year</option>
                                                <option value="2" <?= ($profile['year_of_study'] ?? '') === '2' ? 'selected' : '' ?>>2nd Year</option>
                                                <option value="3" <?= ($profile['year_of_study'] ?? '') === '3' ? 'selected' : '' ?>>3rd Year</option>
                                                <option value="4" <?= ($profile['year_of_study'] ?? '') === '4' ? 'selected' : '' ?>>4th Year</option>
                                                <option value="5" <?= ($profile['year_of_study'] ?? '') === '5' ? 'selected' : '' ?>>5th Year</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="degree_program" class="form-label">Degree Program</label>
                                            <input type="text" class="form-control" id="degree_program" name="degree_program" 
                                                   value="<?= htmlspecialchars($profile['degree_program'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="expected_graduation_year" class="form-label">Expected Graduation</label>
                                            <input type="number" class="form-control" id="expected_graduation_year" name="expected_graduation_year" 
                                                   value="<?= htmlspecialchars($profile['expected_graduation_year'] ?? '') ?>" min="2024" max="2030">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="gpa" class="form-label">GPA</label>
                                            <input type="number" class="form-control" id="gpa" name="gpa" 
                                                   value="<?= $profile['gpa'] ?? '' ?>" step="0.01" min="0" max="4">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="areas_of_interest" class="form-label">Areas of Interest</label>
                                            <input type="text" class="form-control" id="areas_of_interest" name="areas_of_interest" 
                                                   value="<?= htmlspecialchars($profile['areas_of_interest'] ?? '') ?>"
                                                   placeholder="e.g., Corporate Law, Criminal Law, Family Law">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="academic_achievements" class="form-label">Academic Achievements</label>
                                        <textarea class="form-control" id="academic_achievements" name="academic_achievements" rows="3" 
                                                  placeholder="List your academic achievements, awards, honors, etc."><?= htmlspecialchars($profile['academic_achievements'] ?? '') ?></textarea>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-gradient">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Appointments Tab -->
                    <div class="tab-pane fade" id="appointments" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-calendar-alt me-2"></i>My Appointments
                                </h5>
                                <span class="badge bg-primary"><?= count($appointments) ?></span>
                            </div>
                            <div class="card-body">
                                <?php if (empty($appointments)): ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-calendar-times fa-3x mb-3" style="opacity: 0.3;"></i>
                                        <h5>No Appointments Scheduled</h5>
                                        <p>Book appointments with lawyers from the Apprenticeships tab.</p>
                                    </div>
                                <?php else: ?>
                                    <!-- Statistics -->
                                    <div class="row mb-4">
                                        <div class="col-md-3 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--bg-secondary);">
                                                <div class="text-warning h5 mb-1">
                                                    <?= count(array_filter($appointments, fn($a) => $a['status'] === 'Pending')) ?>
                                                </div>
                                                <small class="text-muted">Pending</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--bg-secondary);">
                                                <div class="text-success h5 mb-1">
                                                    <?= count(array_filter($appointments, fn($a) => $a['status'] === 'Accepted')) ?>
                                                </div>
                                                <small class="text-muted">Accepted</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--bg-secondary);">
                                                <div class="text-danger h5 mb-1">
                                                    <?= count(array_filter($appointments, fn($a) => $a['status'] === 'Rejected')) ?>
                                                </div>
                                                <small class="text-muted">Rejected</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3 mb-2">
                                            <div class="text-center p-3 border rounded" style="background: var(--bg-secondary);">
                                                <div class="text-info h5 mb-1">
                                                    <?= count(array_filter($appointments, fn($a) => 
                                                        strtotime($a['date'] . ' ' . $a['time']) >= time() && $a['status'] === 'Accepted'
                                                    )) ?>
                                                </div>
                                                <small class="text-muted">Upcoming</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Appointments List -->
                                    <?php foreach ($appointments as $appointment): 
                                        $datetime = strtotime($appointment['date'] . ' ' . $appointment['time']);
                                        $isPast = $datetime < time();
                                    ?>
                                        <div class="border rounded p-3 mb-3 <?= $isPast ? 'opacity-75' : '' ?>" 
                                             style="background: var(--bg-secondary);">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h6 class="text-white mb-1">
                                                        <i class="fas fa-user-tie me-2 text-primary"></i>
                                                        <?= htmlspecialchars($appointment['lawyer_name']) ?>
                                                    </h6>
                                                    <?php if (!empty($appointment['practice_type'])): ?>
                                                        <small class="text-muted">
                                                            <i class="fas fa-gavel me-1"></i>
                                                            <?= htmlspecialchars($appointment['practice_type']) ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                                <span class="badge bg-<?= 
                                                    $appointment['status'] === 'Accepted' ? 'success' : 
                                                    ($appointment['status'] === 'Rejected' ? 'danger' : 'warning') 
                                                ?>">
                                                    <?= htmlspecialchars($appointment['status']) ?>
                                                </span>
                                            </div>
                                            
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <div class="mb-2">
                                                        <i class="fas fa-calendar text-primary me-2"></i>
                                                        <span class="text-light"><?= date('l, F j, Y', $datetime) ?></span>
                                                    </div>
                                                    <div class="mb-2">
                                                        <i class="fas fa-clock text-success me-2"></i>
                                                        <span class="text-light"><?= date('g:i A', $datetime) ?></span>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <?php if (!empty($appointment['lawyer_email'])): ?>
                                                        <div class="mb-2">
                                                            <i class="fas fa-envelope text-info me-2"></i>
                                                            <a href="mailto:<?= $appointment['lawyer_email'] ?>" 
                                                               class="text-light text-decoration-none">
                                                                <?= htmlspecialchars($appointment['lawyer_email']) ?>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($appointment['lawyer_phone'])): ?>
                                                        <div class="mb-2">
                                                            <i class="fas fa-phone text-warning me-2"></i>
                                                            <span class="text-light"><?= htmlspecialchars($appointment['lawyer_phone']) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <?php if (!empty($appointment['reason'])): ?>
                                                <div class="mb-3">
                                                    <strong class="text-light">Reason:</strong>
                                                    <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($appointment['reason'])) ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    Booked on <?= date('M d, Y', strtotime($appointment['created_at'] ?? $appointment['date'])) ?>
                                                </small>
                                                <?php if ($appointment['status'] === 'Pending' && !$isPast): ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Cancel this appointment?');">
                                                        <input type="hidden" name="action" value="cancel_appointment">
                                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            <i class="fas fa-times me-1"></i>Cancel
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Messages Tab -->
                    <div class="tab-pane fade" id="messages" role="tabpanel">
                        <!-- Messaging Section -->
                        <section class="messaging-section">
                            <div class="section-header">
                                <h2><i class="fas fa-comments me-2"></i>Messages</h2>
                                <p>Start a conversation with your lawyers</p>
                            </div>
                            
                            <?php if (!empty($lawyers_for_messaging)): ?>
                                <div class="messaging-grid">
                                    <?php foreach($lawyers_for_messaging as $lawyer): ?>
                                        <div class="message-card">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div class="user-info">
                                                    <h5 class="mb-1"><?= htmlspecialchars($lawyer['full_name']) ?></h5>
                                                    <small class="text-muted">Lawyer</small>
                                                </div>
                                                <span class="badge bg-primary">
                                                    Lawyer
                                                </span>
                                            </div>
                                            
                                            <?php if (!empty($lawyer['practice_type'])): ?>
                                                <div class="mb-3">
                                                    <small class="text-muted">
                                                        <i class="fas fa-gavel me-1"></i><?= htmlspecialchars($lawyer['practice_type']) ?>
                                                    </small>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="message-actions">
                                                <a href="chat_page.php?to=<?= (int)$lawyer['id'] ?>" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-comment me-1"></i>Start Chat
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                    <h4>No Approved Lawyers Yet</h4>
                                    <p class="text-muted">You can message lawyers once they approve your apprenticeship requests. Send a request from the Apprenticeship tab!</p>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- Announcements Tab -->
                    <div class="tab-pane fade" id="announcements" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>System Announcements</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($announcements)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-bullhorn fa-3x mb-3"></i>
                                        <p>No announcements at this time.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($announcements as $announcement): ?>
                                        <div class="alert alert-info" role="alert">
                                            <div class="d-flex">
                                                <i class="fas fa-info-circle fa-lg me-3 mt-1"></i>
                                                <div class="flex-grow-1">
                                                    <h6 class="alert-heading"><?= htmlspecialchars($announcement['title']) ?></h6>
                                                    <p class="mb-1"><?= htmlspecialchars($announcement['content']) ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" pattern="[0-9]{10}"
                                       title="Phone number must be exactly 10 digits"
                                       value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control" id="city" name="city" 
                                       value="<?= htmlspecialchars($profile['city'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="university" class="form-label">University</label>
                                <input type="text" class="form-control" id="university" name="university" 
                                       value="<?= htmlspecialchars($profile['university'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="year_of_study" class="form-label">Year of Study</label>
                                <select class="form-select" id="year_of_study" name="year_of_study">
                                    <option value="">Select Year</option>
                                    <option value="1st Year" <?= ($profile['year_of_study'] ?? '') == '1st Year' ? 'selected' : '' ?>>1st Year</option>
                                    <option value="2nd Year" <?= ($profile['year_of_study'] ?? '') == '2nd Year' ? 'selected' : '' ?>>2nd Year</option>
                                    <option value="3rd Year" <?= ($profile['year_of_study'] ?? '') == '3rd Year' ? 'selected' : '' ?>>3rd Year</option>
                                    <option value="4th Year" <?= ($profile['year_of_study'] ?? '') == '4th Year' ? 'selected' : '' ?>>4th Year</option>
                                    <option value="5th Year" <?= ($profile['year_of_study'] ?? '') == '5th Year' ? 'selected' : '' ?>>5th Year</option>
                                    <option value="Graduate" <?= ($profile['year_of_study'] ?? '') == 'Graduate' ? 'selected' : '' ?>>Graduate</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="degree_program" class="form-label">Degree Program</label>
                                <input type="text" class="form-control" id="degree_program" name="degree_program" 
                                       value="<?= htmlspecialchars($profile['degree_program'] ?? '') ?>" 
                                       placeholder="e.g., Bachelor of Laws (LLB)">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="gpa" class="form-label">GPA</label>
                                <input type="number" class="form-control" id="gpa" name="gpa" 
                                       value="<?= htmlspecialchars($profile['gpa'] ?? '') ?>" 
                                       step="0.01" min="0" max="4">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="areas_of_interest" class="form-label">Areas of Interest</label>
                            <textarea class="form-control" id="areas_of_interest" name="areas_of_interest" rows="3"
                                      placeholder="Describe your legal areas of interest..."><?= htmlspecialchars($profile['areas_of_interest'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
            </div>
        </div>
    </div>

    <!-- Apprenticeship Request Modal -->
    <div class="modal fade" id="requestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Apprenticeship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="send_apprenticeship_request">
                        <input type="hidden" name="lawyer_id" id="modal_lawyer_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Lawyer</label>
                            <input type="text" class="form-control" id="modal_lawyer_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required
                                      placeholder="Introduce yourself and explain why you're interested in an apprenticeship with this lawyer..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient">
                            <i class="fas fa-paper-plane me-2"></i>Send Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="send_message">
                        
                        <div class="mb-3">
                            <label for="receiver_id" class="form-label">Select Lawyer</label>
                            <select class="form-select" id="receiver_id" name="receiver_id" required>
                                <option value="">Choose a lawyer...</option>
                                <?php foreach ($lawyers_for_messaging as $lawyer): ?>
                                    <option value="<?= $lawyer['id'] ?>">
                                        <?= htmlspecialchars($lawyer['full_name']) ?>
                                        <?php if (!empty($lawyer['practice_type'])): ?>
                                            - <?= htmlspecialchars($lawyer['practice_type']) ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" 
                                      placeholder="Type your message here..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i>Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Appointment Booking Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Book Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="book_appointment">
                        <input type="hidden" name="lawyer_id" id="appointment_lawyer_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Lawyer</label>
                            <input type="text" class="form-control" id="appointment_lawyer_name" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_date" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                           min="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_time" class="form-label">Time</label>
                                    <select class="form-control" id="appointment_time" name="appointment_time" required>
                                        <option value="">Select time</option>
                                        <option value="09:00">09:00 AM</option>
                                        <option value="09:30">09:30 AM</option>
                                        <option value="10:00">10:00 AM</option>
                                        <option value="10:30">10:30 AM</option>
                                        <option value="11:00">11:00 AM</option>
                                        <option value="11:30">11:30 AM</option>
                                        <option value="14:00">02:00 PM</option>
                                        <option value="14:30">02:30 PM</option>
                                        <option value="15:00">03:00 PM</option>
                                        <option value="15:30">03:30 PM</option>
                                        <option value="16:00">04:00 PM</option>
                                        <option value="16:30">04:30 PM</option>
                                        <option value="17:00">05:00 PM</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="appointment_message" class="form-label">Message (Optional)</label>
                            <textarea class="form-control" id="appointment_message" name="appointment_message" rows="3"
                                      placeholder="Describe the purpose of your appointment..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="main.js"></script>
    
    <script>
        // Initialize lawyers container with all lawyers
        document.addEventListener('DOMContentLoaded', function() {
            loadLawyers();
            
            // Add search functionality for Apprenticeship tab
            document.getElementById('lawyerSearch').addEventListener('input', filterLawyers);
            document.getElementById('practiceFilter').addEventListener('change', filterLawyers);
            document.getElementById('experienceFilter').addEventListener('change', filterLawyers);

            // Add search functionality for Overview tab
            document.getElementById('overviewLawyerSearch').addEventListener('input', filterOverviewLawyers);
            document.getElementById('overviewPracticeFilter').addEventListener('change', filterOverviewLawyers);
            document.getElementById('overviewExperienceFilter').addEventListener('change', filterOverviewLawyers);
        });

        // Load all lawyers into the container
        function loadLawyers() {
            const lawyers = <?= json_encode($lawyers) ?>;
            const hasExistingRequest = <?= $hasExistingRequest ? 'true' : 'false' ?>;
            renderLawyers(lawyers);
        }

        // Render lawyers in the container
        function renderLawyers(lawyers) {
            const hasExistingRequest = <?= $hasExistingRequest ? 'true' : 'false' ?>;
            const container = document.getElementById('lawyersContainer');
            container.innerHTML = '';
            
            if (lawyers.length === 0) {
                container.innerHTML = `
                    <div class="col-12">
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-search fa-3x mb-3"></i>
                            <p>No lawyers match your search criteria.</p>
                            <small>Try adjusting your search filters or search terms.</small>
                        </div>
                    </div>
                `;
                return;
            }
            
            lawyers.forEach(lawyer => {
                const verifiedBadge = lawyer.verification_status === 'verified' ? 
                    `<span class="badge bg-success badge-sm ms-2">
                        <i class="fas fa-check-circle me-1"></i>Verified
                    </span>` : '';
                
                container.innerHTML += `
                    <div class="col-md-6 mb-3 lawyer-card">
                        <div class="card h-100 border-0" style="background: var(--dark-card); border: 1px solid var(--dark-border) !important;">
                            <div class="card-body p-4">
                                <!-- Lawyer Header -->
                                <div class="d-flex align-items-center mb-3">
                                    <div class="me-3">
                                        <div class="lawyer-avatar">
                                            ${lawyer.full_name.charAt(0).toUpperCase()}
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h6 class="card-title mb-1 text-white">${lawyer.full_name}</h6>
                                        <div class="d-flex align-items-center">
                                            <small class="text-muted me-2">Licensed Lawyer</small>
                                            ${verifiedBadge}
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Detailed Information -->
                                <div class="mb-3">
                                    <!-- Practice Areas -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-gavel me-2 text-primary mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Practice Areas</small>
                                            <span class="text-white small">${lawyer.practice_areas || 'Not specified'}</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Experience -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-clock me-2 text-success mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Experience</small>
                                            <span class="text-white small">${lawyer.experience_years || '0'} years of legal practice</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Location -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-map-marker-alt me-2 text-info mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Location</small>
                                            <span class="text-white small">${lawyer.city || 'Not specified'}</span>
                                        </div>
                                    </div>

                                    ${lawyer.phone && lawyer.phone.trim() ? `
                                    <!-- Phone -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-phone me-2 text-warning mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Phone</small>
                                            <span class="text-white small">${lawyer.phone}</span>
                                        </div>
                                    </div>` : ''}

                                    ${lawyer.email && lawyer.email.trim() ? `
                                    <!-- Email -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-envelope me-2 text-secondary mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Email</small>
                                            <span class="text-white small">${lawyer.email}</span>
                                        </div>
                                    </div>` : ''}

                                    ${lawyer.practice_type && lawyer.practice_type.trim() ? `
                                    <!-- Practice Type -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-building me-2 text-purple mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Practice Type</small>
                                            <span class="text-white small">${lawyer.practice_type}</span>
                                        </div>
                                    </div>` : ''}

                                    ${lawyer.available_times && lawyer.available_times.trim() ? `
                                    <!-- Available Times -->
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-calendar-check me-2 text-cyan mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Available Times</small>
                                            <span class="text-white small">${lawyer.available_times}</span>
                                        </div>
                                    </div>` : ''}

                                    <!-- Member Since -->
                                    <div class="d-flex align-items-start mb-3">
                                        <i class="fas fa-user-plus me-2 text-muted mt-1"></i>
                                        <div class="flex-grow-1">
                                            <small class="text-muted d-block">Member Since</small>
                                            <span class="text-white small">
                                                ${lawyer.created_at ? new Date(lawyer.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long' }) : 'N/A'}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="d-grid gap-2">
                                    ${hasExistingRequest ? `
                                        <button class="btn btn-secondary btn-sm" disabled title="You already have an active apprenticeship request">
                                            <i class="fas fa-clock me-1"></i>Request Pending
                                        </button>
                                    ` : `
                                        <button class="btn btn-gradient btn-sm" onclick="openRequestModal(${lawyer.id}, '${lawyer.full_name}')">
                                            <i class="fas fa-paper-plane me-1"></i>Request Apprenticeship
                                        </button>
                                    `}
                                    <button class="btn btn-outline-primary btn-sm" onclick="openAppointmentModal(${lawyer.id}, '${lawyer.full_name}')">
                                        <i class="fas fa-calendar-plus me-1"></i>Book Appointment
                                    </button>
                                    <button class="btn btn-outline-info btn-sm" onclick="showLawyerDetails(${lawyer.id})">
                                        <i class="fas fa-info-circle me-1"></i>View Full Profile
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
        }

        // Filter lawyers based on search criteria
        function filterLawyers() {
            const searchTerm = document.getElementById('lawyerSearch').value.toLowerCase();
            const practiceFilter = document.getElementById('practiceFilter').value;
            const experienceFilter = document.getElementById('experienceFilter').value;
            
            const placeholder = document.getElementById('searchPlaceholder');
            const container = document.getElementById('lawyersContainer');
            
            // Check if any search criteria is applied
            const hasSearchCriteria = searchTerm.length > 0 || practiceFilter || experienceFilter;
            
            if (!hasSearchCriteria) {
                // No search criteria - show placeholder, hide results
                placeholder.style.display = 'block';
                container.style.display = 'none';
                return;
            }
            
            // Has search criteria - hide placeholder, show results container
            placeholder.style.display = 'none';
            container.style.display = 'block';
            
            const lawyers = <?= json_encode($lawyers) ?>;
            const hasExistingRequest = <?= $hasExistingRequest ? 'true' : 'false' ?>;
            
            const filteredLawyers = lawyers.filter(lawyer => {
                const nameMatch = lawyer.full_name.toLowerCase().includes(searchTerm);
                const practiceMatch = !practiceFilter || lawyer.practice_areas === practiceFilter;
                
                let experienceMatch = true;
                if (experienceFilter) {
                    const years = parseInt(lawyer.experience_years);
                    switch(experienceFilter) {
                        case '0-2':
                            experienceMatch = years >= 0 && years <= 2;
                            break;
                        case '3-5':
                            experienceMatch = years >= 3 && years <= 5;
                            break;
                        case '6-10':
                            experienceMatch = years >= 6 && years <= 10;
                            break;
                        case '10+':
                            experienceMatch = years > 10;
                            break;
                    }
                }
                
                return nameMatch && practiceMatch && experienceMatch;
            });
            
            renderLawyers(filteredLawyers);
        }

        // Quick filter function for Overview section
        function quickFilterOverview(practiceArea) {
            document.getElementById('overviewPracticeFilter').value = practiceArea;
            document.getElementById('overviewLawyerSearch').value = '';
            document.getElementById('overviewExperienceFilter').value = '';
            filterOverviewLawyers();
        }

        // Filter lawyers for Overview section
        function filterOverviewLawyers() {
            const searchTerm = document.getElementById('overviewLawyerSearch').value.toLowerCase();
            const practiceFilter = document.getElementById('overviewPracticeFilter').value;
            const experienceFilter = document.getElementById('overviewExperienceFilter').value;
            
            const placeholder = document.getElementById('overviewSearchPlaceholder');
            const container = document.getElementById('overviewLawyersContainer');
            
            // Check if any search criteria is applied
            const hasSearchCriteria = searchTerm.length > 0 || practiceFilter || experienceFilter;
            
            if (!hasSearchCriteria) {
                // No search criteria - show placeholder
                placeholder.style.display = 'block';
                container.style.display = 'none';
                return;
            }
            
            // Has search criteria - hide placeholder, show results container
            placeholder.style.display = 'none';
            container.style.display = 'block';
            
            const lawyers = <?= json_encode($lawyers) ?>;
            const hasExistingRequest = <?= $hasExistingRequest ? 'true' : 'false' ?>;
            
            const filteredLawyers = lawyers.filter(lawyer => {
                // Name filter
                const nameMatch = !searchTerm || lawyer.full_name.toLowerCase().includes(searchTerm);
                
                // Practice area filter
                const practiceMatch = !practiceFilter || (lawyer.practice_areas && lawyer.practice_areas.includes(practiceFilter));
                
                // Experience filter
                let experienceMatch = true;
                if (experienceFilter) {
                    const currentYear = new Date().getFullYear();
                    const experience = currentYear - parseInt(lawyer.experience_years || currentYear);
                    
                    switch(experienceFilter) {
                        case '0-2':
                            experienceMatch = experience >= 0 && experience <= 2;
                            break;
                        case '3-5':
                            experienceMatch = experience >= 3 && experience <= 5;
                            break;
                        case '6-10':
                            experienceMatch = experience >= 6 && experience <= 10;
                            break;
                        case '10+':
                            experienceMatch = experience > 10;
                            break;
                    }
                }
                
                return nameMatch && practiceMatch && experienceMatch;
            });
            
            renderOverviewLawyers(filteredLawyers);
        }

        // Render lawyers in Overview section
        function renderOverviewLawyers(lawyers) {
            const hasExistingRequest = <?= $hasExistingRequest ? 'true' : 'false' ?>;
            const container = document.getElementById('overviewLawyersContainer');
            container.innerHTML = '';
            
            if (lawyers.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-search fa-3x mb-3 text-muted" style="opacity: 0.3;"></i>
                        <h5 class="text-muted">No lawyers found</h5>
                        <p class="text-muted">Try adjusting your search filters to find more lawyers.</p>
                    </div>
                `;
                return;
            }
            
            const row = document.createElement('div');
            row.className = 'row g-3';
            
            lawyers.forEach(lawyer => {
                const currentYear = new Date().getFullYear();
                const experience = currentYear - parseInt(lawyer.experience_years || currentYear);
                const experienceText = experience > 0 ? experience + ' years experience' : 'New lawyer';
                const initials = lawyer.full_name.substring(0, 2).toUpperCase();
                
                const col = document.createElement('div');
                col.className = 'col-md-4 mb-3';
                col.innerHTML = `
                    <div class="card h-100 border lawyer-preview-card" style="background: var(--bg-tertiary); border-color: rgba(255,255,255,0.1) !important;">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center mb-3">
                                <div class="user-avatar" style="width: 50px; height: 50px; font-size: 1.2rem;">
                                    ${initials}
                                </div>
                                <div class="ms-3 flex-grow-1">
                                    <h6 class="mb-0 fw-bold">${lawyer.full_name}</h6>
                                    <small class="text-muted">
                                        <i class="fas fa-balance-scale me-1"></i>
                                        ${lawyer.practice_areas || 'General Practice'}
                                    </small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <small class="text-muted d-block mb-1">
                                    <i class="fas fa-briefcase me-1"></i>
                                    ${experienceText}
                                </small>
                                <small class="text-muted d-block">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    ${lawyer.city || 'Not specified'}
                                </small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button class="btn btn-sm btn-primary" 
                                        onclick="openRequestModal(${lawyer.id}, '${lawyer.full_name.replace(/'/g, "\\'")}')"
                                        ${hasExistingRequest ? 'disabled title="You already have an active request"' : ''}>
                                    <i class="fas fa-graduation-cap me-1"></i>
                                    Request Apprenticeship
                                </button>
                                <button class="btn btn-sm btn-outline-primary" 
                                        onclick="openAppointmentModal(${lawyer.id}, '${lawyer.full_name.replace(/'/g, "\\'")}')">
                                    <i class="fas fa-calendar-alt me-1"></i>
                                    Book Appointment
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                row.appendChild(col);
            });
            
            container.appendChild(row);
        }

        function showApprenticeshipModal() {
            new bootstrap.Modal(document.getElementById('requestModal')).show();
        }

        function openRequestModal(lawyerId, lawyerName) {
            document.getElementById('modal_lawyer_id').value = lawyerId;
            document.getElementById('modal_lawyer_name').value = lawyerName;
            document.getElementById('message').value = '';
            new bootstrap.Modal(document.getElementById('requestModal')).show();
        }

        function openAppointmentModal(lawyerId, lawyerName) {
            document.getElementById('appointment_lawyer_id').value = lawyerId;
            document.getElementById('appointment_lawyer_name').value = lawyerName;
            document.getElementById('appointment_date').value = '';
            document.getElementById('appointment_time').value = '';
            document.getElementById('appointment_message').value = '';
            new bootstrap.Modal(document.getElementById('appointmentModal')).show();
        }

        // Show full lawyer profile details
        function showLawyerDetails(lawyerId) {
            // For now, we'll use an alert. You can enhance this to show a modal or navigate to a detailed page
            alert('Full profile for lawyer ID: ' + lawyerId + ' will be shown. This feature can be enhanced with a detailed modal or separate page.');
            
            // You could also implement:
            // 1. A detailed modal with more lawyer information
            // 2. Navigate to a lawyer profile page
            // 3. Expand the current card to show more details
            
            // Example: Navigate to lawyer profile (uncomment to use)
            // window.location.href = 'lawyer_profile.php?id=' + lawyerId;
            
            // Example: Show detailed modal (you would need to create the modal first)
            // showDetailedLawyerModal(lawyerId);
        }

        // Smooth scrolling for anchor links
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href^="#"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });

        function markTaskComplete(taskId) {
            if (confirm('Mark this task as completed?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="mark_task_complete">
                    <input type="hidden" name="task_id" value="${taskId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Handle URL hash navigation
        window.addEventListener('load', function() {
            const hash = window.location.hash;
            if (hash) {
                const tabButton = document.querySelector(`button[data-bs-target="${hash}"]`);
                if (tabButton) {
                    new bootstrap.Tab(tabButton).show();
                }
            }
        });

        // Add some smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Handle hash navigation on page load
            const hash = window.location.hash;
            if (hash) {
                const targetTab = document.querySelector(`.sidebar-nav-link[href="${hash}"]`);
                if (targetTab) {
                    // Remove active from all tabs
                    document.querySelectorAll('.tab-pane').forEach(pane => {
                        pane.classList.remove('show', 'active');
                    });
                    document.querySelectorAll('.sidebar-nav-link').forEach(link => {
                        link.classList.remove('active');
                    });
                    
                    // Activate the target tab
                    const targetPane = document.querySelector(hash);
                    if (targetPane) {
                        targetPane.classList.add('show', 'active');
                        targetTab.classList.add('active');
                    }
                } else {
                    // If no matching tab, show overview
                    const overviewTab = document.getElementById('overview');
                    if (overviewTab) {
                        overviewTab.classList.add('show', 'active');
                    }
                }
            } else {
                // No hash - ensure overview is active
                const overviewTab = document.getElementById('overview');
                const overviewLink = document.querySelector('.sidebar-nav-link[href="#overview"]');
                if (overviewTab) {
                    overviewTab.classList.add('show', 'active');
                }
                if (overviewLink) {
                    overviewLink.classList.add('active');
                }
            }
            
            // Fade in cards
            const cards = document.querySelectorAll('.dashboard-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'all 0.5s ease';
                    
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 100);
            });
        });

        // Work Assignments JavaScript Functions
        function updateAssignmentStatus(assignmentId, status) {
            if (confirm(`Are you sure you want to ${status === 'in_progress' ? 'start working on' : 'update'} this assignment?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_assignment_status">
                    <input type="hidden" name="assignment_id" value="${assignmentId}">
                    <input type="hidden" name="status" value="${status}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function completeAssignment(assignmentId) {
            const feedback = prompt("Please provide feedback on this assignment (optional):");
            if (feedback !== null) { // User didn't cancel
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_assignment_status">
                    <input type="hidden" name="assignment_id" value="${assignmentId}">
                    <input type="hidden" name="status" value="completed">
                    <input type="hidden" name="feedback" value="${feedback || ''}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function addFeedback(assignmentId) {
            const feedback = prompt("Add your feedback or notes for this assignment:");
            if (feedback && feedback.trim()) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_assignment_status">
                    <input type="hidden" name="assignment_id" value="${assignmentId}">
                    <input type="hidden" name="feedback" value="${feedback}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Filter Assignments Function
        function filterAssignments() {
            const statusFilter = document.getElementById('statusFilter').value;
            const priorityFilter = document.getElementById('priorityFilter').value;
            const searchText = document.getElementById('assignmentSearch').value.toLowerCase();
            
            const assignmentCards = document.querySelectorAll('.assignment-card');
            
            assignmentCards.forEach(card => {
                const cardStatus = card.getAttribute('data-status');
                const cardPriority = card.getAttribute('data-priority');
                const cardSearch = card.getAttribute('data-search');
                
                let showCard = true;
                
                // Status filter
                if (statusFilter && cardStatus !== statusFilter) {
                    showCard = false;
                }
                
                // Priority filter
                if (priorityFilter && cardPriority !== priorityFilter) {
                    showCard = false;
                }
                
                // Search filter
                if (searchText && !cardSearch.includes(searchText)) {
                    showCard = false;
                }
                
                if (showCard) {
                    card.style.display = 'block';
                    card.style.animation = 'fadeIn 0.3s ease';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        // Add CSS for fade animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
        `;
        document.head.appendChild(style);

        // Header dropdown functions
        function openMyProfile() {
            // Open the edit profile modal
            const profileModal = new bootstrap.Modal(document.getElementById('editProfileModal'));
            profileModal.show();
        }

        // Quick Actions Navigation Functions
        function navigateToTasks() {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the tasks tab
            const tasksTab = document.getElementById('tasks');
            if (tasksTab) {
                tasksTab.classList.add('show', 'active');
                tasksTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Add a subtle highlight effect
                tasksTab.style.animation = 'pulse 1s ease-in-out';
                setTimeout(() => {
                    tasksTab.style.animation = '';
                }, 1000);
            }
        }

        function navigateToAssignments() {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the work assignments tab
            const assignmentsTab = document.getElementById('work-assignments');
            if (assignmentsTab) {
                assignmentsTab.classList.add('show', 'active');
                assignmentsTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Add a subtle highlight effect
                assignmentsTab.style.animation = 'pulse 1s ease-in-out';
                setTimeout(() => {
                    assignmentsTab.style.animation = '';
                }, 1000);
            }
        }

        function navigateToApprenticeships() {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the apprenticeship tab
            const apprenticeshipTab = document.getElementById('apprenticeship');
            if (apprenticeshipTab) {
                apprenticeshipTab.classList.add('show', 'active');
                apprenticeshipTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Add a subtle highlight effect
                apprenticeshipTab.style.animation = 'pulse 1s ease-in-out';
                setTimeout(() => {
                    apprenticeshipTab.style.animation = '';
                }, 1000);
            }
        }

        function navigateToAppointments() {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the appointments tab
            const appointmentsTab = document.getElementById('appointments');
            if (appointmentsTab) {
                appointmentsTab.classList.add('show', 'active');
                appointmentsTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Update sidebar active link
                document.querySelectorAll('.sidebar-nav-link').forEach(link => {
                    link.classList.remove('active');
                });
                const appointmentsLink = document.querySelector('a[href="#appointments"]');
                if (appointmentsLink) {
                    appointmentsLink.classList.add('active');
                }
                
                // Add a subtle highlight effect
                appointmentsTab.style.animation = 'pulse 1s ease-in-out';
                setTimeout(() => {
                    appointmentsTab.style.animation = '';
                }, 1000);
            }
        }

        function navigateToMyTasks() {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the tasks tab
            const tasksTab = document.getElementById('tasks');
            if (tasksTab) {
                tasksTab.classList.add('show', 'active');
                tasksTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Update sidebar active link
                document.querySelectorAll('.sidebar-nav-link').forEach(link => {
                    link.classList.remove('active');
                });
                const tasksLink = document.querySelector('a[href="#tasks"]');
                if (tasksLink) {
                    tasksLink.classList.add('active');
                }
                
                // Add a subtle highlight effect
                tasksTab.style.animation = 'pulse 1s ease-in-out';
                setTimeout(() => {
                    tasksTab.style.animation = '';
                }, 1000);
            }
        }

        function navigateToMessages() {
            // Hide all tab panes
            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(pane => {
                pane.classList.remove('show', 'active');
            });
            
            // Show the messages tab
            const messagesTab = document.getElementById('messages');
            if (messagesTab) {
                messagesTab.classList.add('show', 'active');
                messagesTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Update sidebar active link
                document.querySelectorAll('.sidebar-nav-link').forEach(link => {
                    link.classList.remove('active');
                });
                const messagesLink = document.querySelector('a[href="#messages"]');
                if (messagesLink) {
                    messagesLink.classList.add('active');
                }
                
                // Add a subtle highlight effect
                messagesTab.style.animation = 'pulse 1s ease-in-out';
                setTimeout(() => {
                    messagesTab.style.animation = '';
                }, 1000);
            }
        }

        function updateActiveLink(element) {
            // Remove active class from all sidebar links
            document.querySelectorAll('.sidebar-nav-link').forEach(link => {
                link.classList.remove('active');
            });
            // Add active class to clicked link
            element.classList.add('active');
            
            // Get the target tab ID from the href
            const targetTab = element.getAttribute('href');
            if (targetTab && targetTab.startsWith('#')) {
                const tabId = targetTab.substring(1);
                
                // Hide all tab panes
                document.querySelectorAll('.tab-pane').forEach(pane => {
                    pane.classList.remove('show', 'active');
                });
                
                // Show the target tab pane
                const targetPane = document.getElementById(tabId);
                if (targetPane) {
                    targetPane.classList.add('show', 'active');
                }
                
                // Update URL hash without scrolling
                history.pushState(null, null, targetTab);
            }
        }

        // Mark notifications as read when clicking the notification icon
        function markNotificationsAsRead() {
            fetch('notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'clear_all=1'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove the notification badge
                    const badge = document.getElementById('notificationBadge');
                    if (badge) {
                        badge.style.display = 'none';
                    }
                    
                    // Load the updated notifications
                    loadNotifications();
                }
            })
            .catch(error => {
                console.error('Error marking notifications as read:', error);
            });
        }

        // Load notifications
        function loadNotifications() {
            console.log('Loading notifications...');
            fetch('notifications.php')
                .then(res => {
                    console.log('Response status:', res.status);
                    return res.json();
                })
                .then(data => {
                    console.log('Notification data:', data);
                    if (data.success) {
                        const notificationList = document.getElementById('notificationList');
                        if (!notificationList) return;
                        
                        let html = '';
                        
                        if (data.notifications && data.notifications.length > 0) {
                            data.notifications.forEach(n => {
                                const isUnread = !n.is_read;
                                const iconClass = n.icon || 'fas fa-bell';
                                const colorClass = n.color || 'primary';
                                
                                // Format time
                                const timeAgo = n.formatted_date || formatTimeAgo(n.created_at);
                                
                                // Check if this is a message notification
                                const isMessage = n.type === 'message' && n.sender_id;
                                const replyUrl = isMessage ? `chat_page.php?receiver_id=${n.sender_id}&receiver_role=${n.metadata?.sender_role || 'lawyer'}` : '';
                                
                                html += `
                                    <li class="notification-item ${isUnread ? 'unread' : ''}" style="padding: 12px 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                                        <div class="d-flex align-items-start">
                                            <div class="notification-icon me-3">
                                                <i class="${iconClass} text-${colorClass}"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="notification-content mb-1" style="color: var(--text-primary); font-size: 0.9rem;">
                                                    ${n.message}
                                                </div>
                                                <div class="notification-time text-secondary" style="font-size: 0.75rem;">
                                                    ${timeAgo}
                                                </div>
                                                ${isMessage ? `
                                                <div class="mt-2">
                                                    <button class="btn btn-sm btn-primary" onclick="openReplyChat('${replyUrl}'); event.stopPropagation();" style="font-size: 0.75rem; padding: 4px 12px;">
                                                        <i class="fas fa-reply me-1"></i> Reply
                                                    </button>
                                                </div>
                                                ` : ''}
                                            </div>
                                            ${isUnread ? '<div class="notification-badge bg-primary rounded-circle" style="width: 8px; height: 8px; margin-top: 4px;"></div>' : ''}
                                        </div>
                                    </li>
                                `;
                            });
                        } else {
                            html += '<li class="notification-item" style="padding: 20px; text-align: center;"><div class="notification-content text-secondary">No notifications</div></li>';
                        }
                        
                        notificationList.innerHTML = html;
                        
                        // Update badge count
                        const badge = document.getElementById('notificationBadge');
                        if (badge) {
                            if (data.unread_count > 0) {
                                badge.textContent = data.unread_count;
                                badge.style.display = 'inline-block';
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                });
        }

        // Format time ago helper function
        function formatTimeAgo(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const seconds = Math.floor((now - date) / 1000);
            
            if (seconds < 60) return 'Just now';
            if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
            if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
            if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
            
            return date.toLocaleDateString();
        }

        // Handle notification click to navigate to messages
        function handleNotificationClick() {
            // Close the dropdown
            const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('notificationDropdown'));
            if (dropdown) {
                dropdown.hide();
            }
            
            // Navigate to messages tab
            navigateToMessages();
        }

        // Open chat page for reply
        function openReplyChat(url) {
            if (url) {
                window.location.href = url;
            }
        }

        // Load notifications when page loads
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications();
            
            // Refresh notifications every 30 seconds
            setInterval(loadNotifications, 30000);

            // Initialize Theme Sync
            new DashboardThemeSync();
        });

        // Theme Sync for Dashboard (reads theme from home page)
        class DashboardThemeSync {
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
          }
        }
    </script>
        </main>
    </div>
</body>
</html>