<?php
// enable_error_display.php - Temporary file to show PHP errors for debugging

// Display all errors
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h2>PHP Error Display Enabled</h2>";
echo "<p style='color: green;'>✓ Error reporting is now enabled</p>";
echo "<p>Current settings:</p>";
echo "<ul>";
echo "<li><strong>error_reporting:</strong> " . error_reporting() . " (E_ALL = " . E_ALL . ")</li>";
echo "<li><strong>display_errors:</strong> " . ini_get('display_errors') . "</li>";
echo "<li><strong>display_startup_errors:</strong> " . ini_get('display_startup_errors') . "</li>";
echo "<li><strong>log_errors:</strong> " . ini_get('log_errors') . "</li>";
echo "<li><strong>error_log:</strong> " . ini_get('error_log') . "</li>";
echo "</ul>";

echo "<h3>Test Links:</h3>";
echo "<ul>";
echo "<li><a href='send_message.php' target='_blank'>Test send_message.php</a> (will show errors if any)</li>";
echo "<li><a href='get_messages.php' target='_blank'>Test get_messages.php</a> (will show errors if any)</li>";
echo "<li><a href='test_send_message.php' target='_blank'>Test Send Message Script</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>Note:</strong> This is just a diagnostic page. To enable errors in your actual scripts, add these lines at the top of each PHP file:</p>";
echo "<pre>";
echo "error_reporting(E_ALL);\n";
echo "ini_set('display_errors', 1);\n";
echo "ini_set('display_startup_errors', 1);";
echo "</pre>";

?>
<!DOCTYPE html>
<html>
<head>
    <title>PHP Error Display</title>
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
            background: #fff3cd;
            padding: 10px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
        }
        a {
            color: #6c5ce7;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
</html>
