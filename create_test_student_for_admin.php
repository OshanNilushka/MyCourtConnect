<?php
require_once 'classes/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Insert test user
    $stmt = $conn->prepare('INSERT INTO users (full_name, email, phone, password, role, registration_date) VALUES (?, ?, ?, ?, ?, NOW())');
    $full_name = 'Test Student Admin';
    $email = 'test.student.admin@example.com';
    $phone = '1234567890';
    $password = password_hash('password123', PASSWORD_DEFAULT);
    $role = 'student';
    $stmt->bind_param('sssss', $full_name, $email, $phone, $password, $role);
    $stmt->execute();
    $user_id = $conn->insert_id;

    // Insert student details  
    $stmt2 = $conn->prepare('INSERT INTO students (user_id, degree_program, university, year_of_study, verification_status, active) VALUES (?, ?, ?, ?, ?, ?)');
    $degree_program = 'Computer Science';
    $university = 'Test University';
    $year_of_study = 3;
    $verification_status = 'verified';
    $active = 'active';
    $stmt2->bind_param('ississ', $user_id, $degree_program, $university, $year_of_study, $verification_status, $active);
    $stmt2->execute();

    echo "Test student created successfully with User ID: $user_id\n";
    echo "Email: $email\n";
    echo "Password: password123\n";
    echo "Status: $verification_status\n";
    echo "Account: $active\n";

} catch (Exception $e) {
    echo "Error creating test student: " . $e->getMessage() . "\n";
}
?>