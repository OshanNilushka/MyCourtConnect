<?php
// accept_appointment.php
session_start();

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Appointment.php';

// Ensure logged in as lawyer
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

$lawyer_id = $_SESSION['user_id'] ?? null;
if (!$lawyer_id) {
    die("Invalid session. Please log in again.");
}

// Get appointment ID from query string
$appointment_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
if (!$appointment_id) {
    die("Invalid appointment ID.");
}

// Initialize DB and Appointment class
$db = new Database();
$conn = $db->getConnection();
$appointment = new Appointment($conn);

// Attempt to accept the appointment
try {
    $updated = $appointment->accept($appointment_id, $lawyer_id);
    if ($updated) {
        $_SESSION['success'] = "Appointment accepted successfully!";
    } else {
        $_SESSION['error'] = "Failed to accept appointment. Either it does not exist or it is not assigned to you.";
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error: " . $e->getMessage();
}

// Redirect back to manage bookings
header("Location: manage_bookings.php");
exit;
