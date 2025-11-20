<?php
session_start();

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die(json_encode([]));

header("Content-Type: application/json");

// check session
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    echo json_encode([]);
    exit;
}

$sender_id = intval($_GET['sender_id'] ?? 0);
$receiver_id = intval($_GET['receiver_id'] ?? 0);
$sender_role = $_GET['sender_role'] ?? '';
$receiver_role = $_GET['receiver_role'] ?? '';

if (!$sender_id || !$receiver_id || !$sender_role || !$receiver_role) {
    echo json_encode([]);
    exit;
}

// Get messages between these two users (bidirectional)
$stmt = $conn->prepare("
    SELECT sender_role, sender_id, receiver_role, receiver_id, message, created_at
    FROM messages
    WHERE (sender_id = ? AND sender_role = ? AND receiver_id = ? AND receiver_role = ?)
       OR (sender_id = ? AND sender_role = ? AND receiver_id = ? AND receiver_role = ?)
    ORDER BY created_at ASC
");
$stmt->bind_param("ississis", 
    $sender_id, $sender_role, $receiver_id, $receiver_role,
    $receiver_id, $receiver_role, $sender_id, $sender_role
);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode($messages);
