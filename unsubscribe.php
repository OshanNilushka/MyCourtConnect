<?php
$message = '';
$email = '';

if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = trim($_GET['email']);
    $token = trim($_GET['token']);
    
    // Simple token verification
    $expectedToken = md5($email . 'unsubscribe_salt');
    
    if ($token === $expectedToken && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "You have been unsubscribed from MyCourtConnect emails.";
        $messageType = "success";
    } else {
        $message = "Invalid unsubscribe request.";
        $messageType = "error";
    }
} else {
    $message = "Invalid unsubscribe link.";
    $messageType = "error";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unsubscribe - MyCourtConnect</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            max-width: 500px; 
            margin: 50px auto; 
            padding: 20px; 
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        h1 { color: #495057; }
        .btn {
            display: inline-block;
            background: #007bff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Email Unsubscribe</h1>
        <div class="<?php echo $messageType; ?>">
            <h3><?php echo htmlspecialchars($message); ?></h3>
            <?php if ($messageType === 'success' && !empty($email)): ?>
            <p>Email: <strong><?php echo htmlspecialchars($email); ?></strong></p>
            <?php endif; ?>
        </div>
        <a href="index.php" class="btn">Return to MyCourtConnect</a>
        
        <div style="margin-top: 30px; color: #6c757d; font-size: 14px;">
            <p><strong>MyCourtConnect (Pvt) Ltd</strong><br>
            Colombo 03, Sri Lanka</p>
        </div>
    </div>
</body>
</html>