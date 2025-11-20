<?php
/**
 * Create encrypted documents table
 */

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "mycourtconnect";
$port = 3307;

try {
    $conn = new mysqli($servername, $username, $password, $dbname, $port);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $sql = "CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_role ENUM('client', 'lawyer', 'student', 'admin') NOT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        filename VARCHAR(255) NOT NULL,
        encrypted_content LONGBLOB NOT NULL,
        file_size INT NOT NULL,
        mime_type VARCHAR(100) NOT NULL DEFAULT 'application/pdf',
        category VARCHAR(100) DEFAULT 'general',
        tags TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        is_active BOOLEAN DEFAULT TRUE,
        
        INDEX idx_user_documents (user_id, user_role, is_active),
        INDEX idx_category (category),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql) === TRUE) {
        echo "Documents table created successfully!\n";
        
        // Add some indexes for better performance
        $indexes = [
            "CREATE INDEX IF NOT EXISTS idx_user_role_active ON documents (user_id, user_role, is_active)",
            "CREATE INDEX IF NOT EXISTS idx_filename ON documents (filename)",
            "CREATE INDEX IF NOT EXISTS idx_title ON documents (title)"
        ];
        
        foreach ($indexes as $index) {
            if ($conn->query($index) === TRUE) {
                echo "Index created successfully.\n";
            } else {
                echo "Index creation warning: " . $conn->error . "\n";
            }
        }
        
    } else {
        throw new Exception("Error creating table: " . $conn->error);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>