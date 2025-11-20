<?php
/**
 * Enhanced Notification Display Component
 * Provides a unified notification UI with clear identification
 */

// Include required files
require_once __DIR__ . '/classes/NotificationManager.php';

function renderNotificationDropdown($user_id, $user_role, $unread_count = 0) {
    ?>
    <div class="dropdown">
        <button class="notification-btn btn btn-link position-relative" 
                type="button" 
                id="notificationDropdown" 
                data-bs-toggle="dropdown" 
                aria-expanded="false" 
                onclick="loadNotifications()">
            <i class="fas fa-bell"></i>
            <?php if ($unread_count > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                    <?= $unread_count ?>
                    <span class="visually-hidden">unread notifications</span>
                </span>
            <?php endif; ?>
        </button>
        
        <ul class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationDropdown">
            <li class="dropdown-header d-flex justify-content-between align-items-center">
                <span>Notifications</span>
                <button class="btn btn-sm btn-outline-secondary" onclick="markAllAsRead()" title="Mark all as read">
                    <i class="fas fa-check-double"></i>
                </button>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><div class="notification-content p-3 text-center text-muted">Loading notifications...</div></li>
        </ul>
    </div>
    
    <style>
    .notification-dropdown {
        width: 400px;
        max-height: 500px;
        overflow-y: auto;
    }
    
    .notification-item {
        padding: 12px 16px;
        border-bottom: 1px solid #eee;
        transition: background-color 0.2s;
    }
    
    .notification-item .notification-content {
        cursor: pointer;
        flex: 1;
    }
    
    .notification-item:hover {
        background-color: #f8f9fa;
    }
    
    .notification-actions {
        padding: 0 0 0 52px;
    }
    
    .notification-actions .btn {
        font-size: 12px;
        padding: 4px 12px;
    }
    
    .notification-item.unread {
        background-color: #e3f2fd;
        border-left: 4px solid #2196f3;
    }
    
    .notification-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        color: white;
        margin-right: 12px;
    }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-title {
        font-weight: 600;
        margin-bottom: 4px;
        font-size: 14px;
    }
    
    .notification-message {
        color: #666;
        font-size: 13px;
        line-height: 1.4;
        margin-bottom: 4px;
    }
    
    .notification-time {
        color: #999;
        font-size: 11px;
    }
    
    .notification-priority-high {
        border-left-color: #ff9800 !important;
    }
    
    .notification-priority-urgent {
        border-left-color: #f44336 !important;
        animation: pulse-urgent 2s infinite;
    }
    
    @keyframes pulse-urgent {
        0% { background-color: #ffebee; }
        50% { background-color: #ffcdd2; }
        100% { background-color: #ffebee; }
    }
    
    .notification-btn {
        border: none;
        background: transparent;
        font-size: 18px;
        color: #666;
        position: relative;
    }
    
    .notification-btn:hover {
        color: #333;
    }
    </style>
    
    <script>
    let notificationPolling = null;
    
    function loadNotifications() {
        fetch('notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayNotifications(data.notifications);
                    updateNotificationBadge(data.unread_count);
                }
            })
            .catch(error => {
                console.error('Error loading notifications:', error);
                document.querySelector('.notification-content').innerHTML = 
                    '<div class="text-center text-danger">Error loading notifications</div>';
            });
    }
    
    function displayNotifications(notifications) {
        const container = document.querySelector('.notification-content');
        
        if (notifications.length === 0) {
            container.innerHTML = '<div class="text-center text-muted">No notifications</div>';
            return;
        }
        
        let html = '';
        notifications.forEach(notification => {
            const isUnread = !notification.is_read;
            const priorityClass = notification.priority !== 'normal' ? `notification-priority-${notification.priority}` : '';
            
            // Check if notification has reply action
            const hasReply = notification.can_reply && notification.reply_to_id;
            const replyUrl = hasReply ? notification.actions[0].url : '';
            
            html += `
                <div class="notification-item ${isUnread ? 'unread' : ''} ${priorityClass}" 
                     data-notification-id="${notification.id}">
                    <div class="d-flex">
                        <div class="notification-icon bg-${notification.color}">
                            <i class="${notification.icon}"></i>
                        </div>
                        <div class="notification-content" onclick="handleNotificationClick(${notification.id}, '${notification.action_url}')">
                            <div class="notification-title">${getNotificationTitle(notification.type)}</div>
                            <div class="notification-message">${notification.message}</div>
                            <div class="notification-time">${notification.formatted_date}</div>
                        </div>
                        ${isUnread ? '<div class="notification-badge"><i class="fas fa-circle text-primary" style="font-size: 8px;"></i></div>' : ''}
                    </div>
                    ${hasReply ? `
                        <div class="notification-actions mt-2">
                            <button class="btn btn-sm btn-primary" onclick="handleReply(event, ${notification.id}, '${replyUrl}')">
                                <i class="fas fa-reply me-1"></i> Reply
                            </button>
                        </div>
                    ` : ''}
                </div>
            `;
        });
        
        container.innerHTML = html;
    }
    
    function getNotificationTitle(type) {
        const titles = {
            'appointment_request': 'New Appointment Request',
            'appointment_accepted': 'Appointment Accepted',
            'appointment_rejected': 'Appointment Rejected',
            'apprenticeship_request': 'Apprenticeship Request',
            'apprenticeship_approved': 'Apprenticeship Approved',
            'apprenticeship_rejected': 'Apprenticeship Declined',
            'apprenticeship_completed': 'Apprenticeship Completed',
            'work_assignment': 'New Work Assignment',
            'case_update': 'Case Update',
            'message': 'New Message',
            'feedback': 'New Feedback',
            'rating': 'New Rating'
        };
        return titles[type] || 'Notification';
    }
    
    function handleNotificationClick(notificationId, actionUrl) {
        // Mark as read
        markNotificationAsRead(notificationId);
        
        // Navigate to related content
        if (actionUrl && actionUrl !== '#') {
            window.location.href = actionUrl;
        }
    }
    
    function handleReply(event, notificationId, replyUrl) {
        // Prevent event bubbling to parent notification item
        event.stopPropagation();
        
        // Mark as read
        markNotificationAsRead(notificationId);
        
        // Open chat page to reply
        if (replyUrl) {
            window.location.href = replyUrl;
        }
    }
    
    function markNotificationAsRead(notificationId) {
        fetch('notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `notification_id=${notificationId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI
                const notificationElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
                if (notificationElement) {
                    notificationElement.classList.remove('unread');
                    const badge = notificationElement.querySelector('.notification-badge');
                    if (badge) badge.remove();
                }
                // Refresh notification count
                loadNotifications();
            }
        });
    }
    
    function markAllAsRead() {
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
                loadNotifications();
            }
        });
    }
    
    function updateNotificationBadge(count) {
        const badge = document.querySelector('.notification-btn .badge');
        if (count > 0) {
            if (badge) {
                badge.textContent = count;
            } else {
                const button = document.querySelector('.notification-btn');
                const newBadge = document.createElement('span');
                newBadge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger';
                newBadge.innerHTML = count + '<span class="visually-hidden">unread notifications</span>';
                button.appendChild(newBadge);
            }
        } else if (badge) {
            badge.remove();
        }
    }
    
    // Auto-refresh notifications every 30 seconds
    function startNotificationPolling() {
        notificationPolling = setInterval(loadNotifications, 30000);
    }
    
    function stopNotificationPolling() {
        if (notificationPolling) {
            clearInterval(notificationPolling);
            notificationPolling = null;
        }
    }
    
    // Start polling when page loads
    document.addEventListener('DOMContentLoaded', function() {
        startNotificationPolling();
    });
    
    // Stop polling when page is about to unload
    window.addEventListener('beforeunload', function() {
        stopNotificationPolling();
    });
    </script>
    <?php
}

// Helper function to get notification type display name
function getNotificationTypeDisplayName($type) {
    $names = [
        NotificationManager::TYPE_APPOINTMENT_REQUEST => 'Appointment Request',
        NotificationManager::TYPE_APPOINTMENT_ACCEPTED => 'Appointment Accepted',
        NotificationManager::TYPE_APPOINTMENT_REJECTED => 'Appointment Rejected',
        NotificationManager::TYPE_APPRENTICESHIP_REQUEST => 'Apprenticeship Request',
        NotificationManager::TYPE_APPRENTICESHIP_APPROVED => 'Apprenticeship Approved',
        NotificationManager::TYPE_APPRENTICESHIP_REJECTED => 'Apprenticeship Rejected',
        NotificationManager::TYPE_APPRENTICESHIP_COMPLETED => 'Apprenticeship Completed',
        NotificationManager::TYPE_WORK_ASSIGNMENT => 'Work Assignment',
        NotificationManager::TYPE_CASE_UPDATE => 'Case Update',
        NotificationManager::TYPE_MESSAGE => 'Message',
        NotificationManager::TYPE_FEEDBACK => 'Feedback',
        NotificationManager::TYPE_RATING => 'Rating',
        NotificationManager::TYPE_GENERAL => 'Notification'
    ];
    return $names[$type] ?? 'Notification';
}
?>