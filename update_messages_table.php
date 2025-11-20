<?php
// update_messages_table.php - Update messages table to support all user types

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

echo "<h2>Updating Messages Table Structure</h2>";

// Check current table structure
$result = $conn->query("DESCRIBE messages");
$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[$row['Field']] = $row;
}

echo "<h3>Current Table Structure:</h3>";
echo "<pre>";
print_r($columns);
echo "</pre>";

// Add new columns if they don't exist
$updates = [];

if (!isset($columns['sender_role'])) {
    $updates[] = "ALTER TABLE messages ADD COLUMN sender_role VARCHAR(20) NOT NULL DEFAULT 'client' AFTER sender_id";
}

if (!isset($columns['receiver_id'])) {
    $updates[] = "ALTER TABLE messages ADD COLUMN receiver_id INT NOT NULL DEFAULT 0 AFTER sender_role";
}

if (!isset($columns['receiver_role'])) {
    $updates[] = "ALTER TABLE messages ADD COLUMN receiver_role VARCHAR(20) NOT NULL DEFAULT 'lawyer' AFTER receiver_id";
}

// Execute updates
if (count($updates) > 0) {
    echo "<h3>Applying Updates:</h3>";
    foreach ($updates as $sql) {
        echo "<p>Running: <code>$sql</code></p>";
        if ($conn->query($sql)) {
            echo "<p style='color: green;'>✓ Success</p>";
        } else {
            echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
        }
    }
} else {
    echo "<h3 style='color: green;'>✓ Table structure is up to date!</h3>";
}

// Show final structure
echo "<h3>Final Table Structure:</h3>";
$result = $conn->query("DESCRIBE messages");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "</tr>";
}
echo "</table>";

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Messages Table Update</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f4f4f4;
        }
        h2, h3 {
            color: #333;
        }
        pre {
            background: #fff;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow-x: auto;
        }
        code {
            background: #fff3cd;
            padding: 2px 6px;
            border-radius: 3px;
        }
        table {
            background: white;
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
        }
        th {
            background: #6c5ce7;
            color: white;
            padding: 10px;
        }
        td {
            padding: 8px;
        }
    </style>
</head>
</html>
