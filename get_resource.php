<?php
// get_resource.php
session_start();
require_once __DIR__ . "/classes/Database.php";

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

$resource_id = intval($_GET['id'] ?? 0);

if ($resource_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid resource ID']);
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("
    SELECT lr.*, u.full_name as created_by_name 
    FROM legal_resources lr 
    JOIN users u ON lr.created_by = u.id 
    WHERE lr.id = ?
");

$stmt->bind_param("i", $resource_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Resource not found']);
    exit;
}

$resource = $result->fetch_assoc();
$stmt->close();

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'resource' => $resource
]);
?>