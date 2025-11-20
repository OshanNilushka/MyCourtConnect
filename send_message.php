<?php
session_start();

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

header("Content-Type: application/json");

// check session
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    echo json_encode(["success" => false, "error" => "Unauthorized"]);
    exit;
}

$role = $_SESSION['role'];
$senderId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $receiver_role = trim($_POST['receiver_role'] ?? '');

    if ($message === "" || !$receiver_id || !$receiver_role) {
        echo json_encode(["success" => false, "error" => "Missing fields"]);
        exit;
    }

    // Insert message with sender and receiver roles
    $stmt = $conn->prepare("
        INSERT INTO messages (sender_id, sender_role, receiver_id, receiver_role, message, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    if (!$stmt) {
        $conn->close();
        echo json_encode(["success" => false, "error" => "Prepare failed: " . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("isiss", $senderId, $role, $receiver_id, $receiver_role, $message);
    
    if ($stmt->execute()) {
        // Create notification for receiver using enhanced notification system
        $sender_name = $_SESSION['full_name'] ?? 'Someone';
        
        // Try to use enhanced notification system with reply functionality
        try {
            require_once __DIR__ . '/classes/NotificationManager.php';
            $notificationManager = new NotificationManager($conn);
            
            // Create message preview (first 50 characters)
            $message_preview = strlen($message) > 50 ? substr($message, 0, 50) . '...' : $message;
            
            // Send notification with reply capability
            $notificationManager->notifyNewMessage(
                $receiver_id, 
                $receiver_role, 
                $senderId, 
                $role, 
                $sender_name, 
                $message_preview
            );
        } catch (Exception $e) {
            // Fallback to old notification system if enhanced system fails
            error_log("Failed to use enhanced notification: " . $e->getMessage());
            
            $notification_message = "New message from " . ucfirst($role) . ": {$sender_name}";
            $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, type, sender_id, is_read, created_at) VALUES (?, ?, ?, 'message', ?, 0, NOW())");
            $notify_stmt->bind_param("issi", $receiver_id, $receiver_role, $notification_message, $senderId);
            $notify_stmt->execute();
            $notify_stmt->close();
        }
        
        $stmt->close();
        $conn->close();
        echo json_encode(["success" => true]);
    } else {
        $error_msg = $stmt->error;
        $stmt->close();
        $conn->close();
        echo json_encode(["success" => false, "error" => "Failed to send message: " . $error_msg]);
    }
} else {
    $conn->close();
    echo json_encode(["success" => false, "error" => "Invalid request"]);
}
