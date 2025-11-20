<?php
// accept_appointment.php - Handle appointment acceptance
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

require_once "classes/Database.php";
require_once "classes/Appointment.php";
require_once "classes/NotificationManager.php";

$db = new Database();
$conn = $db->getConnection();
$appointmentObj = new Appointment($conn);
$notificationManager = new NotificationManager($conn);

$lawyer_id = $_SESSION['user_id'];

if (isset($_GET['id'])) {
    $appointment_id = (int)$_GET['id'];
    
    if ($appointmentObj->updateStatus($appointment_id, 'Accepted', $lawyer_id)) {
        // Get appointment details to notify the user
        $appointment_details = $appointmentObj->getAppointmentDetails($appointment_id);
        if ($appointment_details) {
            $user_id = $appointment_details['client_id'] ?? $appointment_details['student_id'];
            $user_role = $appointment_details['user_type'] === 'Client' ? 'client' : 'student';
            $message = "Great news! Your appointment request has been accepted by the lawyer. Please prepare for your meeting on " . date('F j, Y', strtotime($appointment_details['date'])) . " at " . $appointment_details['time'] . ".";
            
            // Use enhanced notification system
            $notificationManager->createNotification($user_id, $user_role, NotificationManager::TYPE_APPOINTMENT_ACCEPTED, $message, [
                'related_id' => $appointment_id,
                'related_type' => 'appointment',
                'sender_id' => $lawyer_id,
                'priority' => NotificationManager::PRIORITY_HIGH,
                'metadata' => [
                    'appointment_date' => $appointment_details['date'],
                    'appointment_time' => $appointment_details['time']
                ]
            ]);
        }
        
        $_SESSION['success_message'] = "Appointment has been accepted successfully.";
    } else {
        $_SESSION['error_message'] = "Failed to accept appointment.";
    }
} else {
    $_SESSION['error_message'] = "Invalid appointment ID.";
}

header("Location: lawyer_dashboard.php");
exit;
?>