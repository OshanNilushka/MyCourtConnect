<?php
// get_next_college_id.php
header('Content-Type: application/json');

require_once __DIR__ . "/classes/Database.php";

try {
    $db = new Database();
    $mysqli = $db->getConnection();
    
    $year = date('Y');
    $prefix = 'STU' . $year;
    
    // Find the highest existing number for this year
    $stmt = $mysqli->prepare("SELECT student_id FROM students WHERE student_id LIKE ? ORDER BY student_id DESC LIMIT 1");
    if ($stmt) {
        $searchPattern = $prefix . '%';
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $nextNumber = 1;
        if ($row = $result->fetch_assoc()) {
            // Extract the number part and increment
            $lastId = $row['student_id'];
            $lastNumber = intval(substr($lastId, strlen($prefix)));
            $nextNumber = $lastNumber + 1;
        }
        $stmt->close();
        
        // Format: STU2025001 (3 digits with leading zeros)
        $nextCollegeId = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        
        echo json_encode([
            'success' => true,
            'next_id' => $nextCollegeId
        ]);
    } else {
        throw new Exception("Database query failed");
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
