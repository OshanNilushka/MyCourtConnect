<?php
// Enhanced notifications.php using NotificationManager
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    http_response_code(403);
    echo json_encode(['success'=>false,'msg'=>'Unauthorized','debug'=>'Session check failed','session_data'=>$_SESSION]);
    exit;
}

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/NotificationManager.php';

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

$db = new Database();
$conn = $db->getConnection();
$notificationManager = new NotificationManager($conn);

// POST: handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Mark all notifications as read (action=mark_read)
    if (isset($_POST['action']) && $_POST['action'] === 'mark_read') {
        if ($notificationManager->markAllAsRead($user_id, $role)) {
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'msg'=>'Failed to mark all as read']);
        }
        exit;
    }

    // Clear all notifications
    if (isset($_POST['clear_all']) && $_POST['clear_all'] == '1') {
        if ($notificationManager->markAllAsRead($user_id, $role)) {
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'msg'=>'Failed to mark all as read']);
        }
        exit;
    }

    // Mark single notification as read
    if (isset($_POST['notification_id'])) {
        $nid = (int)$_POST['notification_id'];
        if ($notificationManager->markAsRead($nid, $user_id, $role)) {
            echo json_encode(['success'=>true]);
        } else {
            echo json_encode(['success'=>false,'msg'=>'Failed to mark notification as read']);
        }
        exit;
    }

    echo json_encode(['success'=>false,'msg'=>'Invalid request']);
    exit;
}

// GET: fetch notifications with enhanced identification
$options = [
    'limit' => isset($_GET['limit']) ? (int)$_GET['limit'] : 30,
    'unread_only' => isset($_GET['unread_only']) && $_GET['unread_only'] == '1',
    'type' => isset($_GET['type']) ? $_GET['type'] : null
];

$notifications = $notificationManager->getNotifications($user_id, $role, $options);
$unread_count = $notificationManager->getUnreadCount($user_id, $role);

// Enhance notifications with reply functionality for messages
foreach ($notifications as &$notification) {
    if ($notification['type'] === 'message') {
        // Add reply functionality for all message notifications
        $sender_id = $notification['sender_id'];
        $sender_role = null;
        
        // Determine sender role from metadata or fetch from database
        if ($notification['metadata'] && isset($notification['metadata']['sender_role'])) {
            $sender_role = $notification['metadata']['sender_role'];
        } elseif ($sender_id) {
            // Fetch sender role from database
            $role_query = $conn->prepare("SELECT role FROM users WHERE id = ?");
            $role_query->bind_param("i", $sender_id);
            $role_query->execute();
            $role_result = $role_query->get_result();
            if ($role_row = $role_result->fetch_assoc()) {
                $sender_role = $role_row['role'];
            }
            $role_query->close();
        }
        
        if ($sender_id && $sender_role) {
            $notification['can_reply'] = true;
            $notification['reply_to_id'] = $sender_id;
            $notification['reply_to_role'] = $sender_role;
            $notification['actions'] = [
                [
                    'type' => 'reply',
                    'label' => 'Reply',
                    'icon' => 'fas fa-reply',
                    'url' => 'chat_page.php?receiver_id=' . $sender_id . '&receiver_role=' . $sender_role,
                    'class' => 'btn-sm btn-primary'
                ]
            ];
        }
    }
}

echo json_encode([
    'success' => true,
    'notifications' => $notifications,
    'unread_count' => $unread_count,
    'has_unread' => $unread_count > 0
]);
?>
