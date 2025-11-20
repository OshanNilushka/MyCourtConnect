<?php
// check_messages_table.php - Check and display messages table structure

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

echo "<h2>Messages Table Structure</h2>";

// Check if table exists
$result = $conn->query("SHOW TABLES LIKE 'messages'");
if ($result->num_rows === 0) {
    echo "<p style='color: red;'>❌ Messages table does not exist!</p>";
    echo "<h3>Creating messages table...</h3>";
    
    $create_sql = "CREATE TABLE messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        sender_role VARCHAR(20) NOT NULL,
        receiver_id INT NOT NULL,
        receiver_role VARCHAR(20) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_sender (sender_id, sender_role),
        INDEX idx_receiver (receiver_id, receiver_role),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($create_sql)) {
        echo "<p style='color: green;'>✓ Messages table created successfully!</p>";
    } else {
        echo "<p style='color: red;'>✗ Error creating table: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: green;'>✓ Messages table exists</p>";
}

// Show current structure
echo "<h3>Current Table Structure:</h3>";
$result = $conn->query("DESCRIBE messages");
$columns = [];

echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: white;'>";
echo "<tr style='background: #6c5ce7; color: white;'>";
echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th>";
echo "</tr>";

while ($row = $result->fetch_assoc()) {
    $columns[$row['Field']] = $row;
    echo "<tr>";
    echo "<td><strong>{$row['Field']}</strong></td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// Check for required columns
echo "<h3>Required Columns Check:</h3>";
$required_columns = ['sender_id', 'sender_role', 'receiver_id', 'receiver_role', 'message', 'created_at'];
$missing_columns = [];

foreach ($required_columns as $col) {
    if (isset($columns[$col])) {
        echo "<p style='color: green;'>✓ {$col} - EXISTS</p>";
    } else {
        echo "<p style='color: red;'>✗ {$col} - MISSING</p>";
        $missing_columns[] = $col;
    }
}

// Add missing columns
if (count($missing_columns) > 0) {
    echo "<h3>Adding Missing Columns:</h3>";
    
    $alterations = [];
    if (in_array('sender_role', $missing_columns)) {
        $alterations[] = "ADD COLUMN sender_role VARCHAR(20) NOT NULL DEFAULT 'client'";
    }
    if (in_array('receiver_id', $missing_columns)) {
        $alterations[] = "ADD COLUMN receiver_id INT NOT NULL DEFAULT 0";
    }
    if (in_array('receiver_role', $missing_columns)) {
        $alterations[] = "ADD COLUMN receiver_role VARCHAR(20) NOT NULL DEFAULT 'lawyer'";
    }
    
    foreach ($alterations as $alter) {
        $sql = "ALTER TABLE messages $alter";
        echo "<p>Running: <code>$sql</code></p>";
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✓ Success</p>";
        } else {
            echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
        }
    }
    
    echo "<h3>✓ Done! Refresh this page to see updated structure.</h3>";
}

// Show sample data
echo "<h3>Sample Messages (Last 5):</h3>";
$result = $conn->query("SELECT * FROM messages ORDER BY created_at DESC LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: white;'>";
    echo "<tr style='background: #6c5ce7; color: white;'>";
    echo "<th>ID</th><th>Sender ID</th><th>Sender Role</th><th>Receiver ID</th><th>Receiver Role</th><th>Message</th><th>Created At</th>";
    echo "</tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['sender_id']}</td>";
        echo "<td>" . ($row['sender_role'] ?? 'N/A') . "</td>";
        echo "<td>" . ($row['receiver_id'] ?? 'N/A') . "</td>";
        echo "<td>" . ($row['receiver_role'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars(substr($row['message'], 0, 50)) . "...</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠ No messages found</p>";
}

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Messages Table Check</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f4f4f4;
        }
        h2, h3 {
            color: #333;
        }
        code {
            background: #fff3cd;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
        table {
            margin: 10px 0;
            width: 100%;
        }
        th {
            text-align: left;
        }
    </style>
</head>
</html>
