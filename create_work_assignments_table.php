<?php
// Create work_assignments table migration
require_once __DIR__ . '/classes/Database.php';

echo "<h2>Database Migration - Create work_assignments Table</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if work_assignments table exists
    $result = $conn->query("SHOW TABLES LIKE 'work_assignments'");
    if ($result->num_rows > 0) {
        echo "<p style='color: blue;'>✓ work_assignments table already exists</p>";
        exit;
    }
    
    // Create work_assignments table
    $create_table_sql = "
        CREATE TABLE work_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lawyer_id INT NOT NULL,
            student_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            priority ENUM('Low', 'Medium', 'High') DEFAULT 'Medium',
            due_date DATE NOT NULL,
            status ENUM('Assigned', 'In Progress', 'Completed', 'Overdue', 'Cancelled') DEFAULT 'Assigned',
            feedback TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (lawyer_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_lawyer_id (lawyer_id),
            INDEX idx_student_id (student_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($create_table_sql)) {
        echo "<p style='color: green;'>✓ Successfully created work_assignments table</p>";
        
        // Display table structure
        echo "<h3>Table Structure:</h3>";
        $result = $conn->query("DESCRIBE work_assignments");
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
    } else {
        echo "<p style='color: red;'>✗ Error creating work_assignments table: " . $conn->error . "</p>";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<h3>Next Steps:</h3>";
echo "<p>1. The work_assignments table has been created with the following features:</p>";
echo "<ul>";
echo "<li>Auto-incrementing ID primary key</li>";
echo "<li>Foreign key relationships to users table for both lawyer and student</li>";
echo "<li>Support for assignment priorities (Low, Medium, High)</li>";
echo "<li>Status tracking (Assigned, In Progress, Completed, Overdue, Cancelled)</li>";
echo "<li>Feedback system for completed assignments</li>";
echo "<li>Automatic timestamps for creation and updates</li>";
echo "<li>Proper indexing for performance</li>";
echo "</ul>";
echo "<p>2. You can now refresh your lawyer dashboard - the error should be resolved!</p>";
?>