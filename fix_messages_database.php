<?php
// fix_messages_database.php - Complete database fix for messages table

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Messages Database</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            max-width: 1200px;
            margin: 0 auto;
        }
        h2 { color: #333; border-bottom: 3px solid #6366f1; padding-bottom: 10px; }
        h3 { color: #555; margin-top: 30px; }
        .success { color: #10b981; font-weight: bold; font-size: 18px; }
        .error { color: #ef4444; font-weight: bold; }
        .info { background: #f0f9ff; padding: 15px; border-left: 4px solid #0ea5e9; margin: 15px 0; }
        .step { background: #f9fafb; padding: 15px; margin: 10px 0; border-left: 4px solid #6366f1; }
        table { border-collapse: collapse; width: 100%; margin: 15px 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        th { background: #6366f1; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9fafb; }
        .badge { padding: 4px 10px; border-radius: 4px; font-weight: bold; color: white; display: inline-block; }
        .badge-lawyer { background: #f59e0b; }
        .badge-student { background: #6366f1; }
        .badge-client { background: #10b981; }
    </style>
</head>
<body>
<div class='container'>";

echo "<h2>🔧 Fix Messages Database - Complete Migration</h2>";

// STEP 1: Check current table structure
echo "<div class='step'>";
echo "<h3>Step 1: Check Current Table Structure</h3>";
$result = $conn->query("DESCRIBE messages");
$columns = [];
while ($row = $result->fetch_assoc()) {
    $columns[] = $row['Field'];
}
echo "<p><strong>Existing columns:</strong> " . implode(', ', $columns) . "</p>";
echo "</div>";

// STEP 2: Add missing columns if needed
echo "<div class='step'>";
echo "<h3>Step 2: Add Missing Columns</h3>";

$columns_to_add = [];
if (!in_array('sender_role', $columns)) {
    $columns_to_add[] = "ADD COLUMN sender_role VARCHAR(20) NULL AFTER sender_id";
}
if (!in_array('receiver_id', $columns)) {
    $columns_to_add[] = "ADD COLUMN receiver_id INT NULL AFTER sender_role";
}
if (!in_array('receiver_role', $columns)) {
    $columns_to_add[] = "ADD COLUMN receiver_role VARCHAR(20) NULL AFTER receiver_id";
}

if (!empty($columns_to_add)) {
    $alter_sql = "ALTER TABLE messages " . implode(', ', $columns_to_add);
    if ($conn->query($alter_sql)) {
        echo "<p class='success'>✓ Added missing columns: " . implode(', ', ['sender_role', 'receiver_id', 'receiver_role']) . "</p>";
    } else {
        echo "<p class='error'>✗ Error adding columns: " . $conn->error . "</p>";
    }
} else {
    echo "<p class='success'>✓ All required columns already exist</p>";
}
echo "</div>";

// STEP 3: Count messages before update
echo "<div class='step'>";
echo "<h3>Step 3: Current Message Count</h3>";
$total = $conn->query("SELECT COUNT(*) as c FROM messages")->fetch_assoc()['c'];
$empty_roles = $conn->query("SELECT COUNT(*) as c FROM messages WHERE sender_role IS NULL OR sender_role = ''")->fetch_assoc()['c'];
echo "<p>Total messages: <strong>{$total}</strong></p>";
echo "<p>Messages needing update: <strong>{$empty_roles}</strong></p>";
echo "</div>";

// STEP 4: Update all messages with proper roles
echo "<div class='step'>";
echo "<h3>Step 4: Update Messages with Proper Roles</h3>";

$update_sql = "
UPDATE messages m
LEFT JOIN users u ON m.sender_id = u.id
SET 
    m.sender_role = CASE
        WHEN u.role IS NOT NULL THEN u.role
        WHEN m.sender_id = m.lawyer_id THEN 'lawyer'
        WHEN m.sender_id = m.client_id AND m.client_id > 0 THEN 'client'
        WHEN m.client_id = 0 OR m.client_id IS NULL THEN 'student'
        ELSE 'student'
    END,
    m.receiver_id = CASE 
        -- When sender is lawyer
        WHEN (u.role = 'lawyer' OR m.sender_id = m.lawyer_id) AND m.client_id > 0 THEN m.client_id
        WHEN (u.role = 'lawyer' OR m.sender_id = m.lawyer_id) AND (m.client_id = 0 OR m.client_id IS NULL) THEN m.sender_id
        -- When sender is client
        WHEN u.role = 'client' OR m.sender_id = m.client_id THEN m.lawyer_id
        -- When sender is student (client_id = 0 or NULL)
        WHEN u.role = 'student' OR m.client_id = 0 OR m.client_id IS NULL THEN m.lawyer_id
        -- Default fallback
        ELSE m.lawyer_id
    END,
    m.receiver_role = CASE 
        -- When sender is lawyer
        WHEN (u.role = 'lawyer' OR m.sender_id = m.lawyer_id) AND m.client_id > 0 THEN 'client'
        WHEN (u.role = 'lawyer' OR m.sender_id = m.lawyer_id) AND (m.client_id = 0 OR m.client_id IS NULL) THEN 'student'
        -- When sender is client
        WHEN u.role = 'client' OR (m.sender_id = m.client_id AND m.client_id > 0) THEN 'lawyer'
        -- When sender is student
        WHEN u.role = 'student' OR m.client_id = 0 OR m.client_id IS NULL THEN 'lawyer'
        -- Default fallback
        ELSE 'lawyer'
    END
";

if ($conn->query($update_sql)) {
    $affected = $conn->affected_rows;
    echo "<p class='success'>✓ Successfully updated {$affected} messages!</p>";
} else {
    echo "<p class='error'>✗ Update failed: " . $conn->error . "</p>";
}
echo "</div>";

// STEP 5: Show breakdown by role
echo "<div class='step'>";
echo "<h3>Step 5: Message Breakdown by Sender Role</h3>";
$lawyer_count = $conn->query("SELECT COUNT(*) as c FROM messages WHERE sender_role = 'lawyer'")->fetch_assoc()['c'];
$client_count = $conn->query("SELECT COUNT(*) as c FROM messages WHERE sender_role = 'client'")->fetch_assoc()['c'];
$student_count = $conn->query("SELECT COUNT(*) as c FROM messages WHERE sender_role = 'student'")->fetch_assoc()['c'];
$null_count = $conn->query("SELECT COUNT(*) as c FROM messages WHERE sender_role IS NULL OR sender_role = ''")->fetch_assoc()['c'];

echo "<div class='info'>";
echo "<ul style='list-style: none; padding: 0; font-size: 16px;'>";
echo "<li>👔 <span class='badge badge-lawyer'>LAWYER</span> messages: <strong>{$lawyer_count}</strong></li>";
echo "<li>👤 <span class='badge badge-client'>CLIENT</span> messages: <strong>{$client_count}</strong></li>";
echo "<li>🎓 <span class='badge badge-student'>STUDENT</span> messages: <strong>{$student_count}</strong></li>";
if ($null_count > 0) {
    echo "<li style='color: red;'>⚠️ <strong>NULL/Empty roles:</strong> {$null_count}</li>";
} else {
    echo "<li style='color: green;'>✅ <strong>No NULL roles found!</strong></li>";
}
echo "</ul>";
echo "</div>";
echo "</div>";

// STEP 6: Show sample messages
echo "<div class='step'>";
echo "<h3>Step 6: Sample Updated Messages</h3>";
$result = $conn->query("
    SELECT m.id, m.sender_id, m.sender_role, m.receiver_id, m.receiver_role, 
           m.message, m.created_at, m.lawyer_id, m.client_id,
           u1.full_name as sender_name,
           u2.full_name as receiver_name
    FROM messages m
    LEFT JOIN users u1 ON m.sender_id = u1.id
    LEFT JOIN users u2 ON m.receiver_id = u2.id
    ORDER BY m.created_at DESC 
    LIMIT 15
");

echo "<table>";
echo "<tr><th>ID</th><th>Sender</th><th>Sender Role</th><th>Receiver</th><th>Receiver Role</th><th>Message</th><th>Time</th></tr>";
while ($row = $result->fetch_assoc()) {
    $sender_badge = "badge-" . strtolower($row['sender_role']);
    $receiver_badge = "badge-" . strtolower($row['receiver_role']);
    
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>#{$row['sender_id']}<br><small>" . htmlspecialchars($row['sender_name'] ?? 'Unknown') . "</small></td>";
    echo "<td><span class='badge {$sender_badge}'>" . strtoupper($row['sender_role']) . "</span></td>";
    echo "<td>#{$row['receiver_id']}<br><small>" . htmlspecialchars($row['receiver_name'] ?? 'Unknown') . "</small></td>";
    echo "<td><span class='badge {$receiver_badge}'>" . strtoupper($row['receiver_role']) . "</span></td>";
    echo "<td>" . htmlspecialchars(substr($row['message'], 0, 50)) . "...</td>";
    echo "<td><small>" . date('M d, H:i', strtotime($row['created_at'])) . "</small></td>";
    echo "</tr>";
}
echo "</table>";
echo "</div>";

// STEP 7: Verify old columns still exist
echo "<div class='step'>";
echo "<h3>Step 7: Verify Data Integrity</h3>";
$check_old = $conn->query("SELECT COUNT(*) as c FROM messages WHERE lawyer_id IS NOT NULL")->fetch_assoc()['c'];
echo "<p>✓ Messages with lawyer_id: <strong>{$check_old}</strong></p>";
echo "<p class='info'>Old columns (lawyer_id, client_id) are preserved for backup. You can drop them later if migration is successful.</p>";
echo "</div>";

// STEP 8: Final structure
echo "<div class='step'>";
echo "<h3>Step 8: Final Table Structure</h3>";
$result = $conn->query("DESCRIBE messages");
echo "<table>";
echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td><strong>{$row['Field']}</strong></td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";
echo "</div>";

echo "<hr>";
echo "<h2 class='success'>✅ Database Migration Complete!</h2>";
echo "<div class='info'>";
echo "<p><strong>Next steps:</strong></p>";
echo "<ol>";
echo "<li>Test messaging between different user types (lawyer ↔ student, lawyer ↔ client)</li>";
echo "<li>Verify that sender roles display correctly in the chat interface</li>";
echo "<li>If everything works, you can optionally drop old columns: <code>ALTER TABLE messages DROP COLUMN lawyer_id, DROP COLUMN client_id;</code></li>";
echo "</ol>";
echo "</div>";

echo "<p style='text-align: center; margin-top: 30px;'>";
echo "<a href='student_dashboard.php' style='padding: 12px 30px; background: #6366f1; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>Student Dashboard</a> ";
echo "<a href='lawyer_dashboard.php' style='padding: 12px 30px; background: #f59e0b; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>Lawyer Dashboard</a> ";
echo "<a href='chat_page.php' style='padding: 12px 30px; background: #10b981; color: white; text-decoration: none; border-radius: 5px; margin: 5px;'>Test Chat</a>";
echo "</p>";

echo "</div></body></html>";

$conn->close();
?>
