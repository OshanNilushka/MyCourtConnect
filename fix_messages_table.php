<?php
// fix_messages_table.php - Automatically fix messages table structure

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

echo "<h2>Fixing Messages Table Structure</h2>";

// Check if table exists
$result = $conn->query("SHOW TABLES LIKE 'messages'");
if ($result->num_rows === 0) {
    echo "<h3>Creating new messages table...</h3>";
    
    $create_sql = "CREATE TABLE messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        sender_role VARCHAR(20) NOT NULL DEFAULT 'client',
        receiver_id INT NOT NULL,
        receiver_role VARCHAR(20) NOT NULL DEFAULT 'lawyer',
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sender (sender_id, sender_role),
        INDEX idx_receiver (receiver_id, receiver_role),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($create_sql)) {
        echo "<p style='color: green; font-size: 18px;'>✅ Messages table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>❌ Error creating table: " . $conn->error . "</p>";
    }
} else {
    // Table exists - check structure
    echo "<h3>Messages table exists - checking structure...</h3>";
    
    $result = $conn->query("DESCRIBE messages");
    $columns = [];
    while ($row = $result->fetch_assoc()) {
        $columns[$row['Field']] = $row;
    }
    
    // Check required columns
    $fixes = [];
    
    if (!isset($columns['sender_id'])) {
        $fixes[] = "ADD COLUMN sender_id INT NOT NULL DEFAULT 0 AFTER id";
    }
    
    if (!isset($columns['sender_role'])) {
        $fixes[] = "ADD COLUMN sender_role VARCHAR(20) NOT NULL DEFAULT 'client' AFTER sender_id";
    }
    
    if (!isset($columns['receiver_id'])) {
        $fixes[] = "ADD COLUMN receiver_id INT NOT NULL DEFAULT 0 AFTER sender_role";
    }
    
    if (!isset($columns['receiver_role'])) {
        $fixes[] = "ADD COLUMN receiver_role VARCHAR(20) NOT NULL DEFAULT 'lawyer' AFTER receiver_id";
    }
    
    if (!isset($columns['message'])) {
        $fixes[] = "ADD COLUMN message TEXT NOT NULL AFTER receiver_role";
    }
    
    if (!isset($columns['created_at'])) {
        $fixes[] = "ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
    }
    
    // Apply fixes
    if (count($fixes) > 0) {
        echo "<h3>Adding missing columns:</h3>";
        foreach ($fixes as $fix) {
            $sql = "ALTER TABLE messages $fix";
            echo "<p>Running: <code style='background: #fff3cd; padding: 3px 6px;'>$sql</code></p>";
            if ($conn->query($sql)) {
                echo "<p style='color: green;'>✅ Success</p>";
            } else {
                echo "<p style='color: red;'>❌ Error: " . $conn->error . "</p>";
            }
        }
    } else {
        echo "<p style='color: green; font-size: 16px;'>✅ All required columns exist!</p>";
    }
}

// Show final structure
echo "<h3>Final Table Structure:</h3>";
$result = $conn->query("DESCRIBE messages");
echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: white; width: 100%;'>";
echo "<tr style='background: #6366f1; color: white;'>";
echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th>";
echo "</tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td><strong>{$row['Field']}</strong></td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// Test insert
echo "<h3>Testing Message Insert:</h3>";
$test_sender_id = 31;
$test_sender_role = 'student';
$test_receiver_id = 23;
$test_receiver_role = 'lawyer';
$test_message = "Test message at " . date('Y-m-d H:i:s');

$stmt = $conn->prepare("INSERT INTO messages (sender_id, sender_role, receiver_id, receiver_role, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
if (!$stmt) {
    echo "<p style='color: red;'>❌ Prepare failed: " . $conn->error . "</p>";
} else {
    $stmt->bind_param("isiss", $test_sender_id, $test_sender_role, $test_receiver_id, $test_receiver_role, $test_message);
    if ($stmt->execute()) {
        echo "<p style='color: green; font-size: 16px;'>✅ Test message sent successfully!</p>";
        echo "<p>Inserted ID: " . $stmt->insert_id . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Insert failed: " . $stmt->error . "</p>";
    }
    $stmt->close();
}

echo "<hr>";
echo "<h3 style='color: green;'>✅ Done! Your messaging system should work now.</h3>";
echo "<p><a href='student_dashboard.php' style='padding: 10px 20px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px;'>Go to Student Dashboard</a></p>";

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Messages Table</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        h2, h3 {
            color: #333;
        }
        code {
            font-family: monospace;
            font-size: 14px;
        }
        table {
            margin: 10px 0;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        th {
            text-align: left;
        }
        body > * {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
    </style>
</head>
</html>
