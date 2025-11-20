<?php
// fix_existing_messages.php - Update existing messages with proper receiver_id and receiver_role

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

echo "<h2>Fixing Existing Messages</h2>";

// Update messages where sender_role is 'lawyer'
// For lawyer senders, receiver should be the client
$sql1 = "UPDATE messages 
         SET receiver_id = client_id, 
             receiver_role = 'client' 
         WHERE sender_role = 'lawyer' AND receiver_id = 0";

echo "<p>Updating messages from lawyers to clients...</p>";
if ($conn->query($sql1)) {
    echo "<p style='color: green;'>✓ Updated " . $conn->affected_rows . " messages from lawyers</p>";
} else {
    echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
}

// Update messages where sender_role is 'client'
// For client senders, receiver should be the lawyer
$sql2 = "UPDATE messages 
         SET receiver_id = lawyer_id, 
             receiver_role = 'lawyer' 
         WHERE sender_role = 'client' AND receiver_id = 0";

echo "<p>Updating messages from clients to lawyers...</p>";
if ($conn->query($sql2)) {
    echo "<p style='color: green;'>✓ Updated " . $conn->affected_rows . " messages from clients</p>";
} else {
    echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
}

// Update messages where sender_role is 'student'
// For student senders, try to determine receiver based on context
$sql3 = "UPDATE messages 
         SET receiver_id = lawyer_id, 
             receiver_role = 'lawyer' 
         WHERE sender_role = 'student' AND receiver_id = 0 AND lawyer_id > 0";

echo "<p>Updating messages from students to lawyers...</p>";
if ($conn->query($sql3)) {
    echo "<p style='color: green;'>✓ Updated " . $conn->affected_rows . " messages from students</p>";
} else {
    echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
}

// Show updated messages
echo "<h3>Updated Messages Sample (Last 10):</h3>";
$result = $conn->query("SELECT id, sender_id, sender_role, receiver_id, receiver_role, 
                               SUBSTRING(message, 1, 50) as message_preview, created_at 
                        FROM messages 
                        ORDER BY created_at DESC 
                        LIMIT 10");

if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: white; width: 100%;'>";
    echo "<tr style='background: #6c5ce7; color: white;'>";
    echo "<th>ID</th><th>Sender ID</th><th>Sender Role</th><th>Receiver ID</th><th>Receiver Role</th><th>Message</th><th>Created</th>";
    echo "</tr>";
    
    while ($row = $result->fetch_assoc()) {
        $status = ($row['receiver_id'] > 0) ? "✓" : "✗";
        $rowColor = ($row['receiver_id'] > 0) ? "background: #d4edda;" : "background: #f8d7da;";
        
        echo "<tr style='$rowColor'>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['sender_id']}</td>";
        echo "<td>{$row['sender_role']}</td>";
        echo "<td>{$status} {$row['receiver_id']}</td>";
        echo "<td>{$row['receiver_role']}</td>";
        echo "<td>" . htmlspecialchars($row['message_preview']) . "...</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: orange;'>⚠ No messages found</p>";
}

// Check if there are still messages with receiver_id = 0
$result = $conn->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = 0");
$row = $result->fetch_assoc();
if ($row['count'] > 0) {
    echo "<p style='color: orange;'>⚠ Warning: There are still {$row['count']} messages with receiver_id = 0</p>";
    echo "<p>These messages may need manual review.</p>";
} else {
    echo "<p style='color: green;'>✓ All messages have been properly updated!</p>";
}

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Messages</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f4f4f4;
        }
        h2, h3 {
            color: #333;
        }
        table {
            margin: 10px 0;
        }
        th {
            text-align: left;
        }
    </style>
</head>
</html>
