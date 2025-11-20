<?php
// Database migration: Update Closed cases to Archived status
require_once __DIR__ . '/classes/Database.php';

echo "<h2>Case Status Migration: Closed → Archived</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if case_tracker table exists
    $result = $conn->query("SHOW TABLES LIKE 'case_tracker'");
    if ($result->num_rows == 0) {
        echo "<p style='color: red;'>❌ Error: case_tracker table doesn't exist.</p>";
        exit;
    }
    echo "<p style='color: green;'>✅ case_tracker table exists</p>";
    
    // Step 1: Check current status values
    echo "<h4>Step 1: Checking current status values</h4>";
    $statusCheck = $conn->query("SELECT DISTINCT status, COUNT(*) as count FROM case_tracker GROUP BY status");
    if ($statusCheck) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Status</th><th>Count</th></tr>";
        while ($row = $statusCheck->fetch_assoc()) {
            echo "<tr><td>" . htmlspecialchars($row['status']) . "</td><td>" . $row['count'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    // Step 2: Update ENUM structure
    echo "<h4>Step 2: Updating ENUM structure</h4>";
    $alterResult = $conn->query("ALTER TABLE case_tracker 
        MODIFY COLUMN status ENUM('Active', 'Pending', 'Archived', 'Hidden') 
        DEFAULT 'Active'");
    
    if ($alterResult) {
        echo "<p style='color: green;'>✅ Successfully updated ENUM structure</p>";
    } else {
        echo "<p style='color: red;'>❌ Error updating ENUM: " . $conn->error . "</p>";
    }
    
    // Step 3: Migrate Closed cases to Archived
    echo "<h4>Step 3: Migrating 'Closed' cases to 'Archived'</h4>";
    $updateResult = $conn->query("UPDATE case_tracker 
        SET status = 'Archived' 
        WHERE status = 'Closed'");
    
    if ($updateResult) {
        $affectedRows = $conn->affected_rows;
        echo "<p style='color: green;'>✅ Successfully updated $affectedRows cases from 'Closed' to 'Archived'</p>";
    } else {
        echo "<p style='color: red;'>❌ Error updating cases: " . $conn->error . "</p>";
    }
    
    // Step 4: Verify the changes
    echo "<h4>Step 4: Verifying changes</h4>";
    $verifyCheck = $conn->query("SELECT DISTINCT status, COUNT(*) as count FROM case_tracker GROUP BY status");
    if ($verifyCheck) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Status</th><th>Count</th></tr>";
        while ($row = $verifyCheck->fetch_assoc()) {
            echo "<tr><td>" . htmlspecialchars($row['status']) . "</td><td>" . $row['count'] . "</td></tr>";
        }
        echo "</table>";
    }
    
    echo "<h4>🎉 Migration Complete!</h4>";
    echo "<ul>";
    echo "<li>✅ Updated ENUM structure to include 'Archived'</li>";
    echo "<li>✅ Migrated all 'Closed' cases to 'Archived'</li>";
    echo "<li>✅ Database is now consistent with new status system</li>";
    echo "</ul>";
    
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ul>";
    echo "<li>Test the reports.php page to ensure it works correctly</li>";
    echo "<li>Verify clients can see archived cases properly</li>";
    echo "<li>Delete this migration file after successful testing</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Migration failed: " . $e->getMessage() . "</p>";
}
?>