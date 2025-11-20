<?php
/**
 * Helper script to send message notifications
 * Include this file after sending a message to notify the receiver
 */

function sendMessageNotification($conn, $sender_id, $sender_role, $receiver_id, $receiver_role, $message_content) {
    // Check if NotificationManager exists
    $notificationManagerPath = __DIR__ . '/classes/NotificationManager.php';
    if (!file_exists($notificationManagerPath)) {
        error_log("NotificationManager not found at: " . $notificationManagerPath);
        return false;
    }
    
    require_once $notificationManagerPath;
    
    try {
        // Get sender name
        $stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->bind_param("i", $sender_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $sender_row = $result->fetch_assoc();
        $sender_name = $sender_row ? $sender_row['full_name'] : 'Someone';
        $stmt->close();
        
        // Create notification using NotificationManager
        $notificationManager = new NotificationManager($conn);
        
        // Create message preview (first 50 characters)
        $message_preview = strlen($message_content) > 50 ? substr($message_content, 0, 50) . '...' : $message_content;
        
        // Send notification
        $notification_id = $notificationManager->notifyNewMessage(
            $receiver_id, 
            $receiver_role, 
            $sender_id, 
            $sender_role, 
            $sender_name, 
            $message_preview
        );
        
        if ($notification_id) {
            return [
                'success' => true, 
                'notification_id' => $notification_id,
                'message' => 'Notification sent successfully'
            ];
        } else {
            return [
                'success' => false, 
                'message' => 'Failed to create notification'
            ];
        }
    } catch (Exception $e) {
        error_log("Error sending message notification: " . $e->getMessage());
        return [
            'success' => false, 
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

/**
 * Quick send notification (backwards compatible with old notification system)
 * Use this when you just want to send a notification without checking for NotificationManager
 */
function quickSendMessageNotification($conn, $sender_id, $sender_role, $receiver_id, $receiver_role, $sender_name) {
    try {
        // Try new system first
        if (file_exists(__DIR__ . '/classes/NotificationManager.php')) {
            require_once __DIR__ . '/classes/NotificationManager.php';
            $notificationManager = new NotificationManager($conn);
            return $notificationManager->notifyNewMessage(
                $receiver_id, 
                $receiver_role, 
                $sender_id, 
                $sender_role, 
                $sender_name
            );
        }
        
        // Fall back to old system
        $message = "New message from " . ucfirst($sender_role) . ": {$sender_name}";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, type, sender_id, is_read, created_at) VALUES (?, ?, ?, 'message', ?, 0, NOW())");
        $stmt->bind_param("issi", $receiver_id, $receiver_role, $message, $sender_id);
        $success = $stmt->execute();
        $notification_id = $conn->insert_id;
        $stmt->close();
        
        return $success ? $notification_id : false;
    } catch (Exception $e) {
        error_log("Error in quickSendMessageNotification: " . $e->getMessage());
        return false;
    }
}
?>
