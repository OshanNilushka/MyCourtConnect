<?php
// fix_messages_constraints.php - Remove foreign key constraints and make old columns nullable

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307;

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

echo "<h2>Fixing Messages Table Constraints</h2>";

// First, check current foreign keys
echo "<h3>Current Foreign Keys:</h3>";
$result = $conn->query("
    SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = '$dbname' 
    AND TABLE_NAME = 'messages' 
    AND REFERENCED_TABLE_NAME IS NOT NULL
");

$fks = [];
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: white;'>";
    echo "<tr style='background: #6c5ce7; color: white;'><th>Constraint</th><th>Column</th><th>References</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $fks[] = $row['CONSTRAINT_NAME'];
        echo "<tr>";
        echo "<td>{$row['CONSTRAINT_NAME']}</td>";
        echo "<td>{$row['COLUMN_NAME']}</td>";
        echo "<td>{$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No foreign keys found or error: " . $conn->error . "</p>";
}

// Drop foreign key constraints
echo "<h3>Dropping Foreign Key Constraints:</h3>";
foreach (array_unique($fks) as $fk_name) {
    $sql = "ALTER TABLE messages DROP FOREIGN KEY `$fk_name`";
    echo "<p>Running: <code>$sql</code></p>";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ Dropped constraint: $fk_name</p>";
    } else {
        echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
    }
}

// Make old columns nullable and set default values
echo "<h3>Making Old Columns Nullable:</h3>";

$alterations = [
    "MODIFY lawyer_id INT NULL DEFAULT NULL",
    "MODIFY client_id INT NULL DEFAULT NULL"
];

foreach ($alterations as $alter) {
    $sql = "ALTER TABLE messages $alter";
    echo "<p>Running: <code>$sql</code></p>";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ Success</p>";
    } else {
        echo "<p style='color: red;'>✗ Error: " . $conn->error . "</p>";
    }
}

// Show updated structure
echo "<h3>Updated Messages Table Structure:</h3>";
$result = $conn->query("DESCRIBE messages");
echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: white; width: 100%;'>";
echo "<tr style='background: #6c5ce7; color: white;'>";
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

echo "<h3 style='color: green;'>✓ All Done! Messages table is now ready for the new structure.</h3>";
echo "<p><a href='test_send_message.php'>Test message sending now →</a></p>";

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Messages Constraints</title>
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
        }
        th {
            text-align: left;
        }
        a {
            display: inline-block;
            background: #6c5ce7;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
        a:hover {
            background: #5a4bbf;
        }
    </style>
</head>
</html>
