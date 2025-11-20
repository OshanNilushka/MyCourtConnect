<?php
// final_message_system_check.php - Complete system verification

session_start();

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);

$checks = [];
$allPassed = true;

// Check 1: Database Connection
$checks['db_connection'] = [
    'name' => 'Database Connection',
    'status' => !$conn->connect_errno,
    'message' => $conn->connect_errno ? $conn->connect_error : 'Connected successfully',
    'icon' => 'database'
];

if (!$conn->connect_errno) {
    
    // Check 2: Messages Table Exists
    $result = $conn->query("SHOW TABLES LIKE 'messages'");
    $tableExists = ($result && $result->num_rows > 0);
    $checks['table_exists'] = [
        'name' => 'Messages Table Exists',
        'status' => $tableExists,
        'message' => $tableExists ? 'Table found' : 'Table does not exist!',
        'icon' => 'table'
    ];
    
    if ($tableExists) {
        // Check 3: Required Columns
        $result = $conn->query("DESCRIBE messages");
        $columns = [];
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        
        $requiredColumns = ['sender_id', 'sender_role', 'receiver_id', 'receiver_role', 'message', 'created_at'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        $checks['required_columns'] = [
            'name' => 'Required Columns Present',
            'status' => empty($missingColumns),
            'message' => empty($missingColumns) ? 'All required columns present' : 'Missing: ' . implode(', ', $missingColumns),
            'icon' => 'columns',
            'details' => $columns
        ];
        
        // Check 4: Column Types
        $result = $conn->query("DESCRIBE messages");
        $columnTypes = [];
        while ($row = $result->fetch_assoc()) {
            $columnTypes[$row['Field']] = $row;
        }
        
        $typeChecks = [
            'sender_role' => ['type' => 'varchar', 'reason' => 'Should support student role'],
            'receiver_role' => ['type' => 'varchar', 'reason' => 'Should support all roles'],
            'lawyer_id' => ['null' => 'YES', 'reason' => 'Should be nullable for new structure'],
            'client_id' => ['null' => 'YES', 'reason' => 'Should be nullable for new structure']
        ];
        
        $typeIssues = [];
        foreach ($typeChecks as $col => $check) {
            if (!isset($columnTypes[$col])) continue;
            
            if (isset($check['type'])) {
                if (stripos($columnTypes[$col]['Type'], $check['type']) === false) {
                    $typeIssues[] = "$col should be {$check['type']} but is {$columnTypes[$col]['Type']}";
                }
            }
            
            if (isset($check['null'])) {
                if ($columnTypes[$col]['Null'] !== $check['null']) {
                    $typeIssues[] = "$col should be nullable but is NOT NULL";
                }
            }
        }
        
        $checks['column_types'] = [
            'name' => 'Column Types & Constraints',
            'status' => empty($typeIssues),
            'message' => empty($typeIssues) ? 'All column types are correct' : implode('; ', $typeIssues),
            'icon' => 'check-circle'
        ];
        
        // Check 5: Foreign Key Constraints
        $result = $conn->query("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = '$dbname' 
            AND TABLE_NAME = 'messages' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        $hasForeignKeys = ($result && $result->num_rows > 0);
        $checks['foreign_keys'] = [
            'name' => 'Foreign Key Constraints',
            'status' => !$hasForeignKeys,
            'message' => $hasForeignKeys ? 'Warning: Foreign keys still exist (may cause issues)' : 'No foreign key constraints (good!)',
            'icon' => 'key'
        ];
        
        // Check 6: Sample Data
        $result = $conn->query("SELECT COUNT(*) as count FROM messages");
        $row = $result->fetch_assoc();
        $messageCount = $row['count'];
        
        $checks['sample_data'] = [
            'name' => 'Sample Data',
            'status' => true,
            'message' => "Found $messageCount messages in database",
            'icon' => 'envelope'
        ];
        
        // Check 7: Recent Messages Have Receiver Info
        $result = $conn->query("SELECT COUNT(*) as count FROM messages WHERE receiver_id = 0 OR receiver_role = ''");
        $row = $result->fetch_assoc();
        $incompleteMessages = $row['count'];
        
        $checks['message_integrity'] = [
            'name' => 'Message Data Integrity',
            'status' => $incompleteMessages == 0,
            'message' => $incompleteMessages == 0 ? 'All messages have receiver information' : "$incompleteMessages messages missing receiver info",
            'icon' => 'shield-alt'
        ];
        
        // Check 8: Send Message Functionality
        $testPassed = false;
        $testMessage = '';
        
        try {
            $stmt = $conn->prepare("INSERT INTO messages (sender_id, sender_role, receiver_id, receiver_role, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            if ($stmt) {
                $test_sender = 1;
                $test_sender_role = 'client';
                $test_receiver = 2;
                $test_receiver_role = 'lawyer';
                $test_msg = 'System test message ' . time();
                
                $stmt->bind_param("isiss", $test_sender, $test_sender_role, $test_receiver, $test_receiver_role, $test_msg);
                $testPassed = $stmt->execute();
                $testMessage = $testPassed ? 'Test message sent successfully (ID: ' . $stmt->insert_id . ')' : 'Failed: ' . $stmt->error;
                
                // Clean up test message
                if ($testPassed) {
                    $test_id = $stmt->insert_id;
                    $conn->query("DELETE FROM messages WHERE id = $test_id AND message LIKE 'System test message%'");
                }
                $stmt->close();
            } else {
                $testMessage = 'Prepare failed: ' . $conn->error;
            }
        } catch (Exception $e) {
            $testMessage = 'Exception: ' . $e->getMessage();
        }
        
        $checks['send_test'] = [
            'name' => 'Send Message Test',
            'status' => $testPassed,
            'message' => $testMessage,
            'icon' => 'paper-plane'
        ];
    }
}

foreach ($checks as $check) {
    if (!$check['status']) {
        $allPassed = false;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message System Health Check</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 40px;
        }
        
        h1 {
            text-align: center;
            margin-bottom: 10px;
            font-size: 2.5em;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 40px;
            font-size: 1.1em;
        }
        
        .overall-status {
            text-align: center;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 40px;
            font-size: 1.5em;
            font-weight: bold;
        }
        
        .overall-status.success {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        
        .overall-status.failure {
            background: linear-gradient(135deg, #ee0979 0%, #ff6a00 100%);
            color: white;
        }
        
        .check-item {
            display: flex;
            align-items: flex-start;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 12px;
            transition: all 0.3s;
        }
        
        .check-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .check-item.passed {
            background: #d4edda;
            border-left: 5px solid #28a745;
        }
        
        .check-item.failed {
            background: #f8d7da;
            border-left: 5px solid #dc3545;
        }
        
        .check-icon {
            font-size: 2em;
            margin-right: 20px;
            min-width: 50px;
            text-align: center;
        }
        
        .check-item.passed .check-icon {
            color: #28a745;
        }
        
        .check-item.failed .check-icon {
            color: #dc3545;
        }
        
        .check-content {
            flex: 1;
        }
        
        .check-title {
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .check-item.passed .check-title {
            color: #155724;
        }
        
        .check-item.failed .check-title {
            color: #721c24;
        }
        
        .check-message {
            color: #666;
            line-height: 1.6;
        }
        
        .check-details {
            margin-top: 10px;
            padding: 10px;
            background: rgba(0, 0, 0, 0.05);
            border-radius: 5px;
            font-size: 0.9em;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            margin: 10px 10px 10px 0;
        }
        
        .btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        
        .actions {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #eee;
        }
        
        .timestamp {
            text-align: center;
            color: #999;
            margin-top: 20px;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-heartbeat"></i> System Health Check</h1>
        <p class="subtitle">Message System Diagnostic Report</p>
        
        <div class="overall-status <?= $allPassed ? 'success' : 'failure' ?>">
            <?php if ($allPassed): ?>
                <i class="fas fa-check-circle"></i> ALL SYSTEMS OPERATIONAL
            <?php else: ?>
                <i class="fas fa-exclamation-triangle"></i> ISSUES DETECTED
            <?php endif; ?>
        </div>
        
        <?php foreach ($checks as $key => $check): ?>
            <div class="check-item <?= $check['status'] ? 'passed' : 'failed' ?>">
                <div class="check-icon">
                    <?php if ($check['status']): ?>
                        <i class="fas fa-check-circle"></i>
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i>
                    <?php endif; ?>
                </div>
                <div class="check-content">
                    <div class="check-title"><?= $check['name'] ?></div>
                    <div class="check-message"><?= htmlspecialchars($check['message']) ?></div>
                    <?php if (isset($check['details']) && is_array($check['details'])): ?>
                        <div class="check-details">
                            <strong>Columns found:</strong> <?= implode(', ', $check['details']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="actions">
            <h3 style="margin-bottom: 20px;">Quick Actions</h3>
            <a href="message_test_center.html" class="btn">
                <i class="fas fa-home"></i> Test Center Home
            </a>
            <a href="test_send_message.php" class="btn">
                <i class="fas fa-paper-plane"></i> Test Message Send
            </a>
            <a href="check_messages_table.php" class="btn">
                <i class="fas fa-database"></i> View Table Structure
            </a>
            <a href="javascript:location.reload()" class="btn">
                <i class="fas fa-sync-alt"></i> Rerun Check
            </a>
        </div>
        
        <div class="timestamp">
            <i class="fas fa-clock"></i> Report generated at <?= date('Y-m-d H:i:s') ?>
        </div>
    </div>
</body>
</html>
