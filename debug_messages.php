<?php
require_once __DIR__.'/classes/Database.php';
session_start();

$db = new Database();
$conn = $db->getConnection();

// Check if messages table exists
$checkTable = $conn->query("SHOW TABLES LIKE 'messages'");
if ($checkTable->num_rows == 0) {
    echo "❌ Messages table does not exist!\n";
    exit;
}

echo "✅ Messages table exists\n\n";

// Check table structure
echo "📋 Messages table structure:\n";
$structure = $conn->query("DESCRIBE messages");
while ($row = $structure->fetch_assoc()) {
    echo "- {$row['Field']}: {$row['Type']}\n";
}

echo "\n📊 Messages data:\n";
$messages = $conn->query("SELECT * FROM messages ORDER BY created_at DESC LIMIT 10");
if ($messages->num_rows > 0) {
    echo "Found {$messages->num_rows} messages:\n";
    while ($row = $messages->fetch_assoc()) {
        echo "ID: {$row['id']} | Sender: {$row['sender_id']} | Client: {$row['client_id']} | Lawyer: {$row['lawyer_id']} | Message: " . substr($row['message'], 0, 50) . "...\n";
    }
} else {
    echo "❌ No messages found in the table\n";
}

echo "\n👤 Users data:\n";
$users = $conn->query("SELECT id, full_name, role FROM users WHERE role IN ('client', 'lawyer') ORDER BY id");
if ($users->num_rows > 0) {
    echo "Found {$users->num_rows} users:\n";
    while ($row = $users->fetch_assoc()) {
        echo "ID: {$row['id']} | Name: {$row['full_name']} | Role: {$row['role']}\n";
    }
} else {
    echo "❌ No users found\n";
}

// Test the getRecentMessages function
echo "\n🔍 Testing getRecentMessages function:\n";

// Include the function
function tableExists(mysqli $conn, string $tableName): bool {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

function getRecentMessages(mysqli $conn, int $clientId, int $limit = 5): array {
    $messages = [];
    
    if (!tableExists($conn, 'messages')) {
        echo "❌ Messages table doesn't exist in function\n";
        return $messages;
    }
    
    try {
        $stmt = $conn->prepare("
            SELECT m.*, 
                   CASE 
                       WHEN m.sender_id = ? THEN 'sent'
                       ELSE 'received'
                   END as message_type,
                   CASE 
                       WHEN m.sender_id = ? THEN 
                           CASE 
                               WHEN m.sender_role = 'client' THEN u_lawyer.full_name
                               ELSE u_client.full_name
                           END
                       ELSE u_sender.full_name
                   END as contact_name,
                   CASE 
                       WHEN m.sender_id = ? THEN 
                           CASE 
                               WHEN m.sender_role = 'client' THEN m.lawyer_id
                               ELSE m.client_id
                           END
                       ELSE m.sender_id
                   END as contact_id
            FROM messages m
            LEFT JOIN users u_sender ON m.sender_id = u_sender.id
            LEFT JOIN users u_client ON m.client_id = u_client.id
            LEFT JOIN users u_lawyer ON m.lawyer_id = u_lawyer.id
            WHERE (m.client_id = ? OR m.lawyer_id = ?)
            ORDER BY m.created_at DESC 
            LIMIT ?
        ");
        
        if ($stmt) {
            $stmt->bind_param('iiiiii', $clientId, $clientId, $clientId, $clientId, $clientId, $limit);
            $stmt->execute();
            $result = $stmt->get_result();
            
            echo "Query executed successfully\n";
            echo "Rows found: " . $result->num_rows . "\n";
            
            while ($row = $result->fetch_assoc()) {
                $messages[] = $row;
                echo "Message: " . substr($row['message'], 0, 30) . "... | Type: {$row['message_type']} | Contact: " . ($row['contact_name'] ?? 'Unknown') . "\n";
            }
            
            $stmt->close();
        } else {
            echo "❌ Failed to prepare statement: " . $conn->error . "\n";
        }
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
    
    return $messages;
}

// Test with actual client IDs from the database
$clientIds = [18, 22]; // IDs we found in the output above
foreach ($clientIds as $testClientId) {
    echo "\nTesting with client ID: $testClientId\n";
    
    // Check if client exists
    $clientCheck = $conn->query("SELECT id, full_name FROM users WHERE id = $testClientId AND role = 'client'");
    if ($clientCheck->num_rows > 0) {
        $client = $clientCheck->fetch_assoc();
        echo "✅ Client exists: {$client['full_name']}\n";
        
        $testMessages = getRecentMessages($conn, $testClientId, 5);
        echo "Function returned " . count($testMessages) . " messages\n";
        
        if (!empty($testMessages)) {
            foreach ($testMessages as $msg) {
                echo "  - Message: " . substr($msg['message'], 0, 30) . "... | From: " . ($msg['contact_name'] ?? 'Unknown') . " | Type: {$msg['message_type']}\n";
            }
        }
    } else {
        echo "❌ Client ID $testClientId not found\n";
    }
}
?>