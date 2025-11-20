<?php
/**
 * NotificationManager Class - Enhanced notification system with clear identification
 * Provides methods to create, manage, and identify different types of notifications
 */
class NotificationManager {
    private $conn;
    
    // Notification types for better identification
    const TYPE_APPOINTMENT_REQUEST = 'appointment_request';
    const TYPE_APPOINTMENT_ACCEPTED = 'appointment_accepted';
    const TYPE_APPOINTMENT_REJECTED = 'appointment_rejected';
    const TYPE_APPRENTICESHIP_REQUEST = 'apprenticeship_request';
    const TYPE_APPRENTICESHIP_APPROVED = 'apprenticeship_approved';
    const TYPE_APPRENTICESHIP_REJECTED = 'apprenticeship_rejected';
    const TYPE_APPRENTICESHIP_COMPLETED = 'apprenticeship_completed';
    const TYPE_WORK_ASSIGNMENT = 'work_assignment';
    const TYPE_CASE_UPDATE = 'case_update';
    const TYPE_MESSAGE = 'message';
    const TYPE_FEEDBACK = 'feedback';
    const TYPE_RATING = 'rating';
    const TYPE_GENERAL = 'general';
    
    // Priority levels
    const PRIORITY_LOW = 'low';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';
    
    public function __construct($database_connection) {
        $this->conn = $database_connection;
    }
    
    /**
     * Create a notification with clear identification
     */
    public function createNotification($user_id, $user_role, $type, $message, $options = []) {
        $priority = $options['priority'] ?? self::PRIORITY_NORMAL;
        $related_id = $options['related_id'] ?? null;
        $related_type = $options['related_type'] ?? null;
        $sender_id = $options['sender_id'] ?? null;
        $metadata = isset($options['metadata']) ? json_encode($options['metadata']) : null;
        
        $stmt = $this->conn->prepare("
            INSERT INTO notifications (
                user_id, user_role, type, message, priority, related_id, related_type, 
                sender_id, metadata, is_read, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NOW())
        ");
        
        $stmt->bind_param("issssisss", 
            $user_id, $user_role, $type, $message, $priority, 
            $related_id, $related_type, $sender_id, $metadata
        );
        
        $success = $stmt->execute();
        $notification_id = $this->conn->insert_id;
        $stmt->close();
        
        return $success ? $notification_id : false;
    }
    
    /**
     * Get notifications with enhanced identification
     */
    public function getNotifications($user_id, $user_role, $options = []) {
        $limit = $options['limit'] ?? 30;
        $unread_only = $options['unread_only'] ?? false;
        $type_filter = $options['type'] ?? null;
        
        $where_conditions = ["user_id = ?", "user_role = ?"];
        $params = [$user_id, $user_role];
        $types = "is";
        
        if ($unread_only) {
            $where_conditions[] = "is_read = 0";
        }
        
        if ($type_filter) {
            $where_conditions[] = "type = ?";
            $params[] = $type_filter;
            $types .= "s";
        }
        
        $where_clause = implode(" AND ", $where_conditions);
        
        $stmt = $this->conn->prepare("
            SELECT 
                id, type, message, priority, related_id, related_type, 
                sender_id, metadata, is_read, created_at,
                CASE 
                    WHEN sender_id IS NOT NULL THEN (
                        SELECT full_name FROM users WHERE id = sender_id LIMIT 1
                    )
                    ELSE NULL
                END as sender_name
            FROM notifications 
            WHERE {$where_clause}
            ORDER BY created_at DESC, priority DESC
            LIMIT ?
        ");
        
        $types .= "i";
        $params[] = $limit;
        
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $this->enhanceNotificationData($row);
        }
        
        $stmt->close();
        return $notifications;
    }
    
    /**
     * Enhance notification data with better identification
     */
    private function enhanceNotificationData($row) {
        $notification = [
            'id' => (int)$row['id'],
            'type' => $row['type'],
            'message' => $row['message'],
            'priority' => $row['priority'],
            'related_id' => $row['related_id'],
            'related_type' => $row['related_type'],
            'sender_id' => $row['sender_id'],
            'sender_name' => $row['sender_name'],
            'metadata' => $row['metadata'] ? json_decode($row['metadata'], true) : null,
            'is_read' => (bool)$row['is_read'],
            'created_at' => $row['created_at'],
            'formatted_date' => $this->formatNotificationDate($row['created_at']),
            'icon' => $this->getNotificationIcon($row['type']),
            'color' => $this->getNotificationColor($row['type'], $row['priority']),
            'action_url' => $this->getActionUrl($row['type'], $row['related_id'], $row['related_type'])
        ];
        
        return $notification;
    }
    
    /**
     * Get appropriate icon for notification type
     */
    private function getNotificationIcon($type) {
        $icons = [
            self::TYPE_APPOINTMENT_REQUEST => 'fas fa-calendar-plus',
            self::TYPE_APPOINTMENT_ACCEPTED => 'fas fa-calendar-check',
            self::TYPE_APPOINTMENT_REJECTED => 'fas fa-calendar-times',
            self::TYPE_APPRENTICESHIP_REQUEST => 'fas fa-graduation-cap',
            self::TYPE_APPRENTICESHIP_APPROVED => 'fas fa-user-graduate',
            self::TYPE_APPRENTICESHIP_REJECTED => 'fas fa-user-times',
            self::TYPE_APPRENTICESHIP_COMPLETED => 'fas fa-trophy',
            self::TYPE_WORK_ASSIGNMENT => 'fas fa-tasks',
            self::TYPE_CASE_UPDATE => 'fas fa-gavel',
            self::TYPE_MESSAGE => 'fas fa-envelope',
            self::TYPE_FEEDBACK => 'fas fa-comment',
            self::TYPE_RATING => 'fas fa-star',
            self::TYPE_GENERAL => 'fas fa-info-circle'
        ];
        
        return $icons[$type] ?? $icons[self::TYPE_GENERAL];
    }
    
    /**
     * Get appropriate color for notification type and priority
     */
    private function getNotificationColor($type, $priority) {
        // Priority colors override type colors for urgent/high priority
        if ($priority === self::PRIORITY_URGENT) return 'danger';
        if ($priority === self::PRIORITY_HIGH) return 'warning';
        
        $colors = [
            self::TYPE_APPOINTMENT_REQUEST => 'info',
            self::TYPE_APPOINTMENT_ACCEPTED => 'success',
            self::TYPE_APPOINTMENT_REJECTED => 'secondary',
            self::TYPE_APPRENTICESHIP_REQUEST => 'primary',
            self::TYPE_APPRENTICESHIP_APPROVED => 'success',
            self::TYPE_APPRENTICESHIP_REJECTED => 'secondary',
            self::TYPE_APPRENTICESHIP_COMPLETED => 'success',
            self::TYPE_WORK_ASSIGNMENT => 'info',
            self::TYPE_CASE_UPDATE => 'primary',
            self::TYPE_MESSAGE => 'info',
            self::TYPE_FEEDBACK => 'light',
            self::TYPE_RATING => 'warning',
            self::TYPE_GENERAL => 'light'
        ];
        
        return $colors[$type] ?? 'light';
    }
    
    /**
     * Get action URL for notification
     */
    private function getActionUrl($type, $related_id, $related_type) {
        $urls = [
            self::TYPE_APPOINTMENT_REQUEST => "lawyer_dashboard.php#appointments",
            self::TYPE_APPOINTMENT_ACCEPTED => "client_dashboard.php#appointments",
            self::TYPE_APPOINTMENT_REJECTED => "client_dashboard.php#appointments",
            self::TYPE_APPRENTICESHIP_REQUEST => "lawyer_dashboard.php#apprenticeship",
            self::TYPE_APPRENTICESHIP_APPROVED => "student_dashboard.php#apprenticeship",
            self::TYPE_APPRENTICESHIP_REJECTED => "student_dashboard.php#apprenticeship",
            self::TYPE_APPRENTICESHIP_COMPLETED => "student_dashboard.php#apprenticeship",
            self::TYPE_WORK_ASSIGNMENT => "student_dashboard.php#assignments",
            self::TYPE_CASE_UPDATE => $related_id ? "case_details.php?id={$related_id}" : "dashboard.php#cases",
            self::TYPE_MESSAGE => $related_id ? "chat_page.php?to={$related_id}" : "chat_page.php",
        ];
        
        return $urls[$type] ?? "#";
    }
    
    /**
     * Format notification date for display
     */
    private function formatNotificationDate($datetime) {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
        if ($diff < 604800) return floor($diff / 86400) . ' days ago';
        
        return date('M j, Y', $time);
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notification_id, $user_id, $user_role) {
        $stmt = $this->conn->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = ? AND user_id = ? AND user_role = ?
        ");
        $stmt->bind_param("iis", $notification_id, $user_id, $user_role);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
    
    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead($user_id, $user_role) {
        $stmt = $this->conn->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? AND user_role = ? AND is_read = 0
        ");
        $stmt->bind_param("is", $user_id, $user_role);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
    
    /**
     * Get unread notification count
     */
    public function getUnreadCount($user_id, $user_role) {
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? AND user_role = ? AND is_read = 0
        ");
        $stmt->bind_param("is", $user_id, $user_role);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return (int)$row['count'];
    }
    
    /**
     * Delete old notifications (cleanup)
     */
    public function cleanupOldNotifications($days = 30) {
        $stmt = $this->conn->prepare("
            DELETE FROM notifications 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY) 
            AND is_read = 1
        ");
        $stmt->bind_param("i", $days);
        $success = $stmt->execute();
        $affected_rows = $stmt->affected_rows;
        $stmt->close();
        return ['success' => $success, 'deleted_count' => $affected_rows];
    }
    
    // Convenience methods for creating specific notification types
    
    public function notifyNewMessage($receiver_id, $receiver_role, $sender_id, $sender_role, $sender_name, $message_preview = '') {
        $message = "New message from " . ucfirst($sender_role) . ": {$sender_name}";
        if ($message_preview) {
            $message .= " - " . substr($message_preview, 0, 50) . (strlen($message_preview) > 50 ? '...' : '');
        }
        
        return $this->createNotification($receiver_id, $receiver_role, self::TYPE_MESSAGE, $message, [
            'sender_id' => $sender_id,
            'priority' => self::PRIORITY_NORMAL,
            'metadata' => [
                'sender_role' => $sender_role,
                'can_reply' => true,
                'message_preview' => $message_preview
            ]
        ]);
    }
    
    public function notifyAppointmentRequest($lawyer_id, $client_or_student_id, $appointment_id, $user_type = 'client') {
        $sender_name = $this->getUserName($client_or_student_id);
        $message = "New appointment request from {$user_type}: {$sender_name}";
        
        return $this->createNotification($lawyer_id, 'lawyer', self::TYPE_APPOINTMENT_REQUEST, $message, [
            'related_id' => $appointment_id,
            'related_type' => 'appointment',
            'sender_id' => $client_or_student_id,
            'priority' => self::PRIORITY_HIGH
        ]);
    }
    
    public function notifyApprenticeshipRequest($lawyer_id, $student_id, $request_id) {
        $student_name = $this->getUserName($student_id);
        $message = "New apprenticeship request from student: {$student_name}";
        
        return $this->createNotification($lawyer_id, 'lawyer', self::TYPE_APPRENTICESHIP_REQUEST, $message, [
            'related_id' => $request_id,
            'related_type' => 'apprenticeship_request',
            'sender_id' => $student_id,
            'priority' => self::PRIORITY_HIGH
        ]);
    }
    
    public function notifyWorkAssignment($student_id, $lawyer_id, $assignment_id, $title) {
        $lawyer_name = $this->getUserName($lawyer_id);
        $message = "New work assignment from {$lawyer_name}: {$title}";
        
        return $this->createNotification($student_id, 'student', self::TYPE_WORK_ASSIGNMENT, $message, [
            'related_id' => $assignment_id,
            'related_type' => 'work_assignment',
            'sender_id' => $lawyer_id,
            'priority' => self::PRIORITY_HIGH
        ]);
    }
    
    /**
     * Helper method to get user name
     */
    private function getUserName($user_id) {
        $stmt = $this->conn->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row ? $row['full_name'] : 'Unknown User';
    }
}
?>