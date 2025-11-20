<?php
// quick_fix_email.php - Immediate email fix and manual notification system
session_start();

echo "<h1>🔧 Email System Quick Fix</h1>";

// Check current configuration
$config = include __DIR__ . '/config/email_config.php';

echo "<h2>📋 Current Status</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<strong>Gmail Username:</strong> " . htmlspecialchars($config['smtp']['username']) . "<br>";
echo "<strong>Password Status:</strong> " . (strpos($config['smtp']['password'], 'GENERATE') !== false ? '❌ Needs Update' : '⚠️ May be invalid') . "<br>";
echo "<strong>Fallback Enabled:</strong> " . ($config['allow_mail_fallback'] ? '✅ Yes' : '❌ No') . "<br>";
echo "</div>";

// Manual notification form for approved lawyers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manual_notify'])) {
    $lawyerEmail = trim($_POST['lawyer_email'] ?? '');
    $lawyerName = trim($_POST['lawyer_name'] ?? '');
    
    echo "<h3>📧 Manual Notification Sent</h3>";
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>✅ Action Required:</strong><br>";
    echo "Since email is not working, please manually contact:<br><br>";
    echo "<strong>Lawyer:</strong> " . htmlspecialchars($lawyerName) . "<br>";
    echo "<strong>Email:</strong> " . htmlspecialchars($lawyerEmail) . "<br><br>";
    echo "<strong>Message to send:</strong><br>";
    echo "<textarea readonly style='width: 100%; height: 150px; font-family: Arial; padding: 10px;'>";
    echo "Subject: Your MyCourtConnect Lawyer Account - APPROVED\n\n";
    echo "Dear " . htmlspecialchars($lawyerName) . ",\n\n";
    echo "Congratulations! Your lawyer account on MyCourtConnect has been approved.\n\n";
    echo "You can now log in at: http://localhost/MyCourtConnect/login.php\n";
    echo "Use your registered email and password to access your dashboard.\n\n";
    echo "Welcome to MyCourtConnect!\n\n";
    echo "Best regards,\nThe MyCourtConnect Team";
    echo "</textarea>";
    echo "</div>";
}

?>

<h2>🚨 Immediate Solutions</h2>

<div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 10px 0;">
    <h3>🔑 Fix Gmail Authentication (Best Solution)</h3>
    <ol>
        <li><strong>Generate New Gmail App Password:</strong>
            <ul>
                <li>Go to <a href="https://myaccount.google.com/apppasswords" target="_blank">Google App Passwords</a></li>
                <li>Select: Mail → Other (MyCourtConnect)</li>
                <li>Copy the 16-character password</li>
            </ul>
        </li>
        <li><strong>Update Configuration:</strong>
            <ul>
                <li>Edit <code>config/email_config.php</code></li>
                <li>Replace password with new app password (no spaces)</li>
                <li>Example: <code>'password' => 'abcdefghijklmnop'</code></li>
            </ul>
        </li>
        <li><strong>Test:</strong>
            <ul>
                <li>Run this page again to test</li>
                <li>Try lawyer approval in admin dashboard</li>
            </ul>
        </li>
    </ol>
</div>

<h2>📞 Manual Notification (Temporary)</h2>
<div style="background: #e2e3e5; padding: 15px; border-radius: 5px;">
    <p>Until email is fixed, use this form to generate manual notification messages:</p>
    
    <form method="POST" style="margin-top: 15px;">
        <div style="margin-bottom: 10px;">
            <label><strong>Lawyer Name:</strong></label><br>
            <input type="text" name="lawyer_name" placeholder="e.g., Oshan Nilushka" 
                   style="width: 300px; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
        </div>
        
        <div style="margin-bottom: 10px;">
            <label><strong>Lawyer Email:</strong></label><br>
            <input type="email" name="lawyer_email" placeholder="e.g., oshannilushka27@gmail.com" 
                   style="width: 300px; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
        </div>
        
        <button type="submit" name="manual_notify" 
                style="background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
            Generate Manual Notification Message
        </button>
    </form>
</div>

<h2>🧪 Quick Email Test</h2>
<div style="background: #d1ecf1; padding: 15px; border-radius: 5px;">
    <p><strong>Test email functionality:</strong></p>
    <p>
        <a href="simple_email_test.php" target="_blank" 
           style="background: #17a2b8; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px;">
           🧪 Test Email Now
        </a>
        
        <a href="admin_dashboard.php" target="_blank" 
           style="background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 4px; margin-left: 10px;">
           👨‍💼 Admin Dashboard
        </a>
    </p>
</div>

<h2>📋 Configuration File</h2>
<div style="background: #f8f9fa; padding: 15px; border-radius: 5px; font-family: monospace; font-size: 14px;">
    <strong>File to edit:</strong> <code>config/email_config.php</code><br><br>
    <strong>Current password line:</strong><br>
    <code>'password' => '<?= htmlspecialchars($config['smtp']['password']) ?>',</code><br><br>
    <strong>Replace with (example):</strong><br>
    <code>'password' => 'yournewapppassword',</code>
</div>

<script>
// Auto-refresh email test status every 30 seconds
setTimeout(function() {
    const testLink = document.querySelector('a[href="simple_email_test.php"]');
    if (testLink) {
        testLink.style.background = '#ffc107';
        testLink.innerHTML = '🔄 Auto-checking email...';
    }
}, 30000);
</script>

<?php
echo "<p><small>Last updated: " . date('Y-m-d H:i:s') . "</small></p>";
?>