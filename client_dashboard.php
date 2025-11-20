<?php
// filepath: c:\xampp\htdocs\MyCourtConnect\client_dashboard.php
if (session_status() === PHP_SESSION_NONE) session_start();
ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);
require_once __DIR__.'/classes/Database.php';
require_once __DIR__.'/classes/ClientCaseTracker.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}
$client_id = (int)$_SESSION['user_id'];
error_log("Client dashboard loaded for user_id: $client_id");

$db = new Database();
$conn = $db->getConnection();
// Handle marking notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_notifications_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_role = 'client' AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param('i', $client_id);
        $stmt->execute();
        $stmt->close();
    }
    
    // Return success response for AJAX
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
}
// --- Helper functions ---
function tableExists(mysqli $conn, string $tableName): bool {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    if (!$stmt) return false;
    $stmt->bind_param('s',$tableName);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) { $row = $res->fetch_assoc(); return (int)$row['cnt']>0; }
    return false;
}
function getLawyerDisplayName(mysqli $conn,int $lawyerId): string {
    if (!tableExists($conn,'users')) return "Lawyer #$lawyerId";
    $stmt=$conn->prepare("SELECT full_name FROM users WHERE id=? AND role='lawyer' LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i',$lawyerId); $stmt->execute();
        $r=$stmt->get_result()->fetch_assoc();
        if ($r && !empty($r['full_name'])) return $r['full_name'];
    }
    return "Lawyer #$lawyerId";
}

// Ensure client record exists in clients table
function ensureClientExists(mysqli $conn, int $clientId): bool {
    $clientCheck = $conn->prepare("SELECT id FROM clients WHERE id = ?");
    if (!$clientCheck) {
        error_log("Failed to prepare client check: " . $conn->error);
        return false;
    }
    
    $clientCheck->bind_param('i', $clientId);
    $clientCheck->execute();
    $clientResult = $clientCheck->get_result();
    
    if ($clientResult->num_rows == 0) {
        error_log("Client record not found for ID: $clientId, attempting to create...");
        
        // Get user data and create client record
        $userStmt = $conn->prepare("SELECT full_name, email, created_at FROM users WHERE id = ? AND role = 'client'");
        if (!$userStmt) {
            error_log("Failed to prepare user query: " . $conn->error);
            $clientCheck->close();
            return false;
        }
        
        $userStmt->bind_param('i', $clientId);
        $userStmt->execute();
        $userData = $userStmt->get_result()->fetch_assoc();
        $userStmt->close();
        
        if ($userData) {
            error_log("Found user data for ID: $clientId, creating client record...");
            // Insert into clients table with basic info
            $insertClient = $conn->prepare("INSERT INTO clients (id, created_at) VALUES (?, ?)");
            if (!$insertClient) {
                error_log("Failed to prepare client insert: " . $conn->error);
                $clientCheck->close();
                return false;
            }
            
            $insertClient->bind_param('is', $clientId, $userData['created_at']);
            $success = $insertClient->execute();
            
            if (!$success) {
                error_log("Failed to insert client record: " . $insertClient->error);
            } else {
                error_log("Successfully created client record for ID: $clientId");
            }
            
            $insertClient->close();
            $clientCheck->close();
            return $success;
        } else {
            error_log("No user data found for client ID: $clientId with role 'client'");
            $clientCheck->close();
            return false;
        }
    }
    $clientCheck->close();
    return true;
}

function getClientInfo(mysqli $conn,int $clientId): array {
    $out=[];
    
    // First, try to get complete data from clients table (with duplicated user data)
    if (tableExists($conn,'clients')) {
        $stmt=$conn->prepare("SELECT * FROM clients WHERE id=? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i',$clientId);
            $stmt->execute();
            $res=$stmt->get_result();
            if ($row=$res->fetch_assoc()) {
                $out=$row;
                
                // If we have complete user data in clients table, return it
                if (!empty($out['full_name']) && !empty($out['email'])) {
                    return $out;
                }
            }
        }
    }
    
    // If clients table doesn't have complete user data, get it from users table
    $userStmt = $conn->prepare("SELECT id, full_name, email, password, role, created_at FROM users WHERE id=? AND role='client' LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param('i', $clientId);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        if ($userData = $userRes->fetch_assoc()) {
            // Merge user data with client data (user data takes priority for core fields)
            $out['full_name'] = $userData['full_name'];
            $out['email'] = $userData['email'];
            $out['password'] = $userData['password'];
            $out['role'] = $userData['role'];
            if (empty($out['created_at'])) {
                $out['created_at'] = $userData['created_at'];
            }
        }
        $userStmt->close();
    }
    
    return $out;
}
function getAppointmentsForClient(mysqli $conn,int $clientId): array {
    $out=[];
    if (!tableExists($conn,'appointments')) return $out;
    $stmt=$conn->prepare("SELECT appointment_id,date,time,status,lawyer_id FROM appointments WHERE client_id=? ORDER BY date DESC,time DESC");
    if (!$stmt) return $out;
    $stmt->bind_param('i',$clientId);
    $stmt->execute();
    $res=$stmt->get_result();
    while ($row=$res->fetch_assoc()) {
        $row['lawyer_name']=getLawyerDisplayName($conn,(int)$row['lawyer_id']);
        $out[]=$row;
    }
    return $out;
}
function getRatingSummary(mysqli $conn,int $lawyerId): array {
    $summary=['avg'=>0,'total'=>0,'percent'=>0];
    if (!tableExists($conn,'ratings')) return $summary;
    $stmt=$conn->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM ratings WHERE lawyer_id=?");
    if (!$stmt) return $summary;
    $stmt->bind_param('i',$lawyerId); $stmt->execute();
    $row=$stmt->get_result()->fetch_assoc();
    $avg=$row['avg_rating']?round((float)$row['avg_rating'],1):0;
    $total=(int)$row['total']; $pct=$avg?round(($avg/5)*100):0;
    return ['avg'=>$avg,'total'=>$total,'percent'=>$pct];
}
function getRecentFeedback(mysqli $conn,int $lawyerId,int $limit=3): array {
    $out=[];
    if (!tableExists($conn,'ratings')) return $out;
    $stmt=$conn->prepare("SELECT client_id,rating,review FROM ratings WHERE lawyer_id=? AND COALESCE(review,'') != '' ORDER BY id DESC LIMIT ?");
    if (!$stmt) return $out;
    $stmt->bind_param('ii',$lawyerId,$limit);
    $stmt->execute();
    $res=$stmt->get_result();
    while ($row=$res->fetch_assoc()) {
        $clientName='Client #'.$row['client_id'];
        if (tableExists($conn,'users')) {
            $s=$conn->prepare("SELECT full_name FROM users WHERE id=? AND role='client' LIMIT 1");
            if ($s) { $s->bind_param('i',$row['client_id']); $s->execute();
                $r=$s->get_result()->fetch_assoc();
                if ($r && !empty($r['full_name'])) $clientName=$r['full_name']; $s->close();
            }
        }
        $row['client_display']=$clientName;
        $out[]=$row;
    }
    return $out;
}
function getLawyers(mysqli $conn, string $search='', string $district='', string $practice_type=''): array {
    $out=[]; 
    if (!tableExists($conn,'lawyers') || !tableExists($conn,'users')) return $out;
    
    // Only show lawyers if there's a search term, district, or practice type filter
    if ($search === '' && $district === '' && $practice_type === '') {
        return $out; // Return empty array when no filters are applied
    }
    
    $conditions = [];
    $params = [];
    $types = '';
    
    // Build WHERE conditions based on provided filters
    if ($search !== '') {
        $searchConditions = [
            'u.full_name LIKE ?',
            'u.email LIKE ?', 
            'l.phone LIKE ?',
            'l.practice_type LIKE ?'
        ];
        $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
        $searchTerm = '%' . $search . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $types .= 'ssss';
    }
    
    if ($district !== '') {
        $conditions[] = 'l.district LIKE ?';
        $params[] = '%' . $district . '%';
        $types .= 's';
    }
    
    if ($practice_type !== '') {
        $conditions[] = 'l.practice_type LIKE ?';
        $params[] = '%' . $practice_type . '%';
        $types .= 's';
    }
    
    $whereClause = implode(' AND ', $conditions);
    $sql = "SELECT l.*, u.full_name, u.email FROM lawyers l 
            JOIN users u ON l.id = u.id AND u.role = 'lawyer'
            WHERE $whereClause 
            ORDER BY u.full_name ASC";
    
    $stmt = $conn->prepare($sql);
    if ($stmt && !empty($params)) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $out[] = $r;
        }
        $stmt->close();
    }
    
    return $out;
}
// Get client cases function
function getClientCases(mysqli $conn, int $clientId): array {
    $caseTracker = new ClientCaseTracker($clientId);
    return $caseTracker->getMyCases();
}
// Get notifications for client using enhanced NotificationManager
function getClientNotifications(mysqli $conn, int $clientId): array {
    try {
        require_once __DIR__ . "/classes/NotificationManager.php";
        
        $notificationManager = new NotificationManager($conn);
        
        $options = [
            'limit' => 15,
            'unread_only' => false
        ];
        
        $notifications = $notificationManager->getNotifications($clientId, 'client', $options);
    } catch (Exception $e) {
        // Fallback to empty array if NotificationManager fails
        $notifications = [];
    }
    
    // Enhance message notifications with reply functionality
    foreach ($notifications as &$notification) {
        if ($notification['type'] === 'message' && $notification['metadata']) {
            $metadata = $notification['metadata'];
            if (isset($metadata['can_reply']) && $metadata['can_reply']) {
                $notification['actions'] = [
                    [
                        'type' => 'reply',
                        'label' => 'Reply',
                        'icon' => 'fas fa-reply',
                        'url' => 'chat_page.php?to=' . $metadata['reply_to_id'],
                        'class' => 'btn-sm btn-primary'
                    ]
                ];
            }
        }
    }
    
    return $notifications;
}

// Get recent messages for client
function getRecentMessages(mysqli $conn, int $clientId, int $limit = 5): array {
    $messages = [];
    
    if (!tableExists($conn, 'messages')) {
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
            
            while ($row = $result->fetch_assoc()) {
                $messages[] = $row;
            }
            
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Error fetching recent messages: " . $e->getMessage());
    }
    
    return $messages;
}

// Get unread message count for client (simplified since no is_read column exists)
function getUnreadMessageCount(mysqli $conn, int $clientId): int {
    $count = 0;
    
    if (!tableExists($conn, 'messages')) {
        return $count;
    }
    
    try {
        // Since there's no is_read column, we'll count recent messages from the last 24 hours
        // or just return a simple count of all messages
        $stmt = $conn->prepare("
            SELECT COUNT(*) as message_count 
            FROM messages 
            WHERE client_id = ? AND sender_role = 'lawyer'
            AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        
        if ($stmt) {
            $stmt->bind_param('i', $clientId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $count = (int)$row['message_count'];
            }
            
            $stmt->close();
        }
    } catch (Exception $e) {
        error_log("Error fetching unread message count: " . $e->getMessage());
        // For now, just return 0 if there's an error
        $count = 0;
    }
    
    return $count;
}

// Mark notifications as read
if (isset($_GET['mark_read']) && $_GET['mark_read'] == 'all') {
    $updateStmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_role = 'client'");
    if ($updateStmt) {
        $updateStmt->bind_param('i', $client_id);
        $updateStmt->execute();
    }
}
// --- POST handling ---
$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  // Case creation is no longer allowed for clients
  if (isset($_POST['create_case'])) {
    $_SESSION['case_error'] = "Case creation is not available. Please contact your lawyer to create cases for you.";
    header("Location: client_dashboard.php"); exit;
  }
  
  // Case updates are no longer allowed for clients
  if (isset($_POST['update_case'])) {
    $_SESSION['case_error'] = "Case editing is not available. Please contact your lawyer for any case modifications.";
    header("Location: client_dashboard.php"); exit;
  }
  
  // Rating
  if (isset($_POST['lawyer_id'],$_POST['rating'])) {
    $lawyer_id=(int)$_POST['lawyer_id']; $rating=(int)$_POST['rating'];
    $review=trim($_POST['review']??'');
    if ($rating<1||$rating>5) $_SESSION['rating_error']="Invalid rating value.";
    else {
      $stmt=$conn->prepare("INSERT INTO ratings (client_id,lawyer_id,rating,review) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),review=VALUES(review),created_at=NOW()");
      if ($stmt) { $stmt->bind_param('iiis',$client_id,$lawyer_id,$rating,$review);
        $stmt->execute()?$_SESSION['rating_success']="Thank you for your feedback!":$_SESSION['rating_error']="DB Execute failed: ".$stmt->error;
  // --- Lawyer notification for feedback ---
  $msg = 'New feedback from client.';
  $n = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
  if ($n) $n->bind_param('is', $lawyer_id, $msg) && $n->execute();
      } else $_SESSION['rating_error']="DB Prepare failed: ".$conn->error;
    }
    header("Location: client_dashboard.php"); exit;
  }
    // Booking
    if (isset($_POST['book_date'],$_POST['book_time'],$_POST['lawyer_id'])) {
        $lawyer_id=(int)$_POST['lawyer_id']; $date=$_POST['book_date']; $time=$_POST['book_time'];
        $d=DateTime::createFromFormat('Y-m-d',$date); $t=DateTime::createFromFormat('H:i',$time);
        if (!$d||$d->format('Y-m-d')!==$date) $msg="Invalid date.";
        elseif (!$t||$t->format('H:i')!==$time) $msg="Invalid time.";
        else {
            $chk=$conn->prepare("SELECT appointment_id FROM appointments WHERE client_id=? AND lawyer_id=? AND date=? AND time=? LIMIT 1");
            $chk->bind_param('iiss',$client_id,$lawyer_id,$date,$time); $chk->execute(); $chk->store_result();
            if ($chk->num_rows>0) $msg="You already have this exact appointment.";
            else {
                // Ensure client record exists in clients table
                $clientExists = ensureClientExists($conn, $client_id);
                if (!$clientExists) {
                    $msg="Unable to create client record. Please contact support.";
                    error_log("ensureClientExists failed for client_id: $client_id");
                } else {
                    $ins=$conn->prepare("INSERT INTO appointments (client_id,lawyer_id,date,time,status) VALUES (?,?,?,?,?)");
                    if (!$ins) {
                        $msg="Booking failed: Failed to prepare statement - " . $conn->error;
                        error_log("Failed to prepare appointment insert: " . $conn->error);
                    } else {
                        $status = 'Pending';
                        if ($ins->bind_param('iisss',$client_id,$lawyer_id,$date,$time,$status) && $ins->execute()) {
                            $msg="✅ Appointment booked successfully.";
                            // --- Lawyer notification for appointment ---
                            $msg2 = 'New appointment request from client.';
                            $n = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                            if ($n) $n->bind_param('is', $lawyer_id, $msg2) && $n->execute();
                        } else {
                            $msg="Booking failed: " . $conn->error;
                            error_log("Failed to insert appointment: " . $conn->error . " for client_id: $client_id, lawyer_id: $lawyer_id");
                        }
                        $ins->close();
                    }
                }
            }
        }
    }
    
    // Cancel
    if (isset($_POST['cancel_appointment_id'])) {
        $appId=(int)$_POST['cancel_appointment_id'];
        $del=$conn->prepare("DELETE FROM appointments WHERE appointment_id=? AND client_id=?");
        $del->bind_param('ii',$appId,$client_id); $del->execute()?$msg="❌ Appointment cancelled successfully.":$msg="Cancel failed: ".$conn->error;
    }
}
  // Get notifications for the client
  $notifications = getClientNotifications($conn, $client_id);
  $unreadCount = 0;
  foreach ($notifications as $notification) {
      if (isset($notification['is_read']) && $notification['is_read'] == 0) {
          $unreadCount++;
      }
  }
  ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Client Dashboard | MyCourtConnect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <style>
    :root {
      --primary: #7c3aed;
      --primary-hover: #6d28d9;
      --secondary: #94a3b8;
      --success: #10b981;
      --danger: #ef4444;
      --warning: #f59e0b;
      --info: #0ea5e9;
      --dark-bg: #0f172a;
      --dark-card: #1e293b;
      --dark-border: #334155;
      --text-primary: #f1f5f9;
      --text-secondary: #cbd5e1;
      --sidebar-width: 280px;
      --border-radius: 12px;
      --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
      --transition: all 0.3s ease;
    }
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: 'Inter', sans-serif;
      background-color: var(--dark-bg);
      color: var(--text-primary);
      line-height: 1.6;
      min-height: 100vh;
    }
    /* Header Styles */
    .navbar {
      background: var(--dark-card);
      box-shadow: var(--box-shadow);
      padding: 15px 0;
      border-bottom: 1px solid var(--dark-border);
    }
    .navbar-brand {
      font-weight: 700;
      color: var(--primary);
      font-size: 1.5rem;
    }
    
    /* Profile Dropdown Styles */
    .btn-outline-primary {
      border: 1px solid rgba(13, 110, 253, 0.3);
      color: var(--text-primary);
      background: rgba(13, 110, 253, 0.1);
      border-radius: 25px;
      padding: 0.5rem 1rem;
      font-size: 0.9rem;
      font-weight: 500;
      transition: all 0.3s ease;
    }
    
    .btn-outline-primary:hover {
      background: rgba(13, 110, 253, 0.2);
      border-color: rgba(13, 110, 253, 0.5);
      color: var(--text-primary);
      transform: translateY(-1px);
    }
    
    .btn-outline-primary:focus {
      box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }
    
    .user-avatar-small {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
      font-size: 0.9rem;
    }
    
    .user-welcome {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 600;
    }
    .welcome-text {
      font-size: 1rem;
      color: var(--text-secondary);
    }
    .client-name {
      font-weight: 600;
      color: var(--text-primary);
    }
    /* Card Styles */
    .card {
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-radius: var(--border-radius);
      box-shadow: var(--box-shadow);
      margin-bottom: 24px;
      transition: var(--transition);
      color: var(--text-primary);
    }
    .card:hover {
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
      transform: translateY(-3px);
    }
    .card-header {
      background: var(--dark-card);
      border-bottom: 1px solid var(--dark-border);
      padding: 20px 24px;
      font-weight: 600;
      font-size: 1.1rem;
      color: var(--text-primary);
    }
    .card-body {
      padding: 24px;
    }
    
    /* Statistics Cards */
    .stat-card {
      border: none;
      background: var(--dark-card);
      transition: all 0.3s ease;
      height: 100%;
    }
    .stat-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.4);
    }
    .stat-card .card-body {
      padding: 20px;
    }
    .stat-icon {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      color: white;
      flex-shrink: 0;
    }
    .stat-icon.bg-primary {
      background: linear-gradient(135deg, #7c3aed 0%, #4c1d95 100%);
    }
    .stat-icon.bg-success {
      background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    }
    .stat-icon.bg-warning {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }
    .stat-icon.bg-info {
      background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
    }
    .stat-number {
      font-size: 2rem;
      font-weight: 700;
      color: var(--text-primary);
      line-height: 1;
    }
    .stat-label {
      font-size: 0.875rem;
      color: var(--text-secondary);
      margin-bottom: 2px;
    }
    .stat-title {
      font-size: 1rem;
      font-weight: 500;
      color: var(--text-primary);
    }
    
    /* Appointment Cards */
    .appointment-card {
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-radius: 12px;
      padding: 16px;
      transition: all 0.3s ease;
    }
    .appointment-card:hover {
      border-color: var(--primary-color);
      box-shadow: 0 4px 12px rgba(124, 58, 237, 0.1);
    }
    .appointment-lawyer h6 {
      color: var(--text-primary);
      font-weight: 600;
    }
    .appointment-details {
      margin-top: 8px;
    }
    .appointment-details .text-muted {
      font-size: 0.875rem;
    }
    
    /* Case Tracker Styles */
    .case-card {
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-radius: 12px;
      transition: all 0.3s ease;
      height: 100%;
    }
    .case-card:hover {
      border-color: var(--primary);
      box-shadow: 0 4px 12px rgba(108, 92, 231, 0.15);
      transform: translateY(-2px);
    }
    .case-number {
      color: var(--primary);
      font-weight: 600;
      font-size: 1.1rem;
    }
    .case-details {
      font-size: 0.9rem;
    }
    .case-details strong {
      color: var(--text-primary);
    }
    .case-description {
      color: var(--text-secondary);
      font-size: 0.85rem;
      margin-top: 4px;
      margin-bottom: 0;
    }
    .case-files {
      border-top: 1px solid var(--dark-border);
      padding-top: 8px;
    }
    .case-files .btn {
      font-size: 0.75rem;
      padding: 4px 8px;
    }
    
    /* Messages Styling */
    .messages-list {
      max-height: 400px;
      overflow-y: auto;
    }
    
    .messaging-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
      gap: 1.5rem;
      margin-top: 1.5rem;
    }
    
    .message-card {
      background: var(--dark-card);
      border-radius: var(--border-radius);
      padding: 1.5rem;
      transition: var(--transition);
      border-left: 4px solid #28a745;
      border: 1px solid rgba(40, 167, 69, 0.2);
    }
    
    .message-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(40, 167, 69, 0.2);
      border-color: #28a745;
    }
    
    .message-card .user-info h5 {
      color: var(--text-primary);
      font-weight: 600;
    }
    
    .message-text {
      color: var(--text-secondary);
      line-height: 1.5;
      margin: 1rem 0;
    }
    
    .message-actions {
      margin-top: 1rem;
    }
    
    .message-actions .btn {
      transition: all 0.3s ease;
    }
    
    .message-actions .btn:hover {
      transform: translateY(-1px);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    /* Clients Section */
    .clients-section {
      background: var(--dark-card);
      border-radius: var(--border-radius);
      padding: 1.5rem;
      box-shadow: var(--box-shadow);
      margin-bottom: 2rem;
      border: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .section-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }
    
    .section-header h2 {
      font-weight: 600;
      color: var(--text-primary);
      margin: 0;
    }
    
    .section-header p {
      color: var(--text-muted);
      margin: 0.5rem 0 0 0;
      font-size: 0.9rem;
    }
    
    .clients-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-top: 1.5rem;
    }
    
    .client-card {
      background: var(--dark-border);
      border-radius: var(--border-radius);
      padding: 1.25rem;
      transition: var(--transition);
      border-left: 4px solid var(--primary);
    }
    
    .client-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    }
    
    .client-name {
      font-weight: 600;
      color: var(--text-primary);
      margin-bottom: 0.5rem;
    }
    
    .client-status {
      display: inline-block;
      padding: 0.25rem 0.75rem;
      border-radius: 20px;
      font-size: 0.8rem;
      font-weight: 500;
      margin-bottom: 1rem;
    }
    
    .client-actions {
      display: flex;
      gap: 0.75rem;
      margin-top: 1rem;
    }
    
    /* Cases Grid */
    .cases-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
      gap: 1.5rem;
      margin-top: 1.5rem;
    }
    
    .case-card {
      background: var(--dark-card);
      border-radius: var(--border-radius);
      padding: 1.5rem;
      box-shadow: var(--box-shadow);
      border: 1px solid rgba(255, 255, 255, 0.1);
      transition: var(--transition);
    }
    
    .case-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
      border-color: var(--primary);
    }
    
    .case-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
      padding-bottom: 0.75rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .case-header h4 {
      color: var(--primary);
      font-weight: 600;
      margin: 0;
    }
    
    .case-details {
      margin-bottom: 1.5rem;
    }
    
    .detail-row {
      margin-bottom: 0.75rem;
      display: flex;
      flex-direction: column;
      gap: 0.25rem;
    }
    
    .detail-row strong {
      color: var(--text-primary);
      font-weight: 600;
      font-size: 0.9rem;
    }
    
    .detail-row p {
      color: var(--text-secondary);
      margin: 0;
      font-size: 0.9rem;
      line-height: 1.5;
    }
    
    
    .message-item {
      transition: all 0.2s ease;
      border-radius: 8px;
    }
    
    .message-item:hover {
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      transform: translateY(-1px);
    }
    
    .message-avatar .avatar-circle {
      width: 45px;
      height: 45px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: bold;
      font-size: 0.9rem;
    }
    
    .message-content {
      min-width: 0; /* Allows text to wrap properly */
    }
    
    .message-header {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.25rem;
    }
    
    .message-text {
      line-height: 1.4;
      word-break: break-word;
    }
    
    .message-actions {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    
    .message-item.bg-light {
      background-color: rgba(13, 110, 253, 0.05) !important;
      border-color: rgba(13, 110, 253, 0.3) !important;
    }
    
    /* Badge styling in messages */
    .message-header .badge {
      font-size: 0.7rem;
      padding: 0.25em 0.5em;
    }
    
    /* Modal Styling */
    .modal-content {
      background-color: var(--dark-card) !important;
      border: 1px solid var(--dark-border) !important;
    }
    .modal-header, .modal-footer {
      border-color: var(--dark-border) !important;
    }
    .form-control, .form-select {
      background-color: var(--dark-card);
      border: 1px solid var(--dark-border);
      color: var(--text-primary);
    }
    .form-control:focus, .form-select:focus {
      background-color: var(--dark-card);
      border-color: var(--primary);
      color: var(--text-primary);
      box-shadow: 0 0 0 0.2rem rgba(108, 92, 231, 0.25);
    }
    .form-label {
      color: var(--text-primary);
      font-weight: 500;
    }
    .form-text {
      color: var(--text-secondary);
    }
    
    /* Profile Card */
    .profile-card {
      background: linear-gradient(135deg, #7c3aed 0%, #4c1d95 100%);
      color: white;
      border: none;
    }
    .profile-card h4 {
      color: white;
      margin-bottom: 20px;
    }
    .profile-card p {
      margin-bottom: 12px;
      display: flex;
      justify-content: space-between;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      padding-bottom: 8px;
    }
    .profile-card p:last-child {
      border-bottom: none;
    }
    .profile-card p strong {
      color: rgba(255, 255, 255, 0.9);
    }
    .profile-card p span {
      color: white;
      font-weight: 500;
    }
    /* Lawyer Cards */
    .lawyer-card {
      height: 100%;
      transition: transform 0.3s ease;
    }
    .lawyer-card:hover {
      transform: translateY(-5px);
    }
    .lawyer-image {
      height: 200px;
      object-fit: cover;
      border-radius: var(--border-radius) var(--border-radius) 0 0;
      width: 100%;
      filter: brightness(0.9);
    }
    .rating-stars {
      color: var(--warning);
      margin-bottom: 8px;
    }
    .available-times-display {
      background: rgba(124, 58, 237, 0.1);
      border-radius: 6px;
      padding: 8px 10px;
      font-size: 0.85rem;
    }
    .available-times-display .row {
      margin: 0;
    }
    .available-times-display .col-6 {
      padding: 2px;
    }
    .status-badge {
      padding: 6px 12px;
      border-radius: 20px;
      font-weight: 500;
      font-size: 0.875rem;
    }
    .status-Pending, .status-pending {
      background-color: rgba(245, 158, 11, 0.2);
      color: var(--warning);
    }
    .status-Accepted, .status-confirmed {
      background-color: rgba(16, 185, 129, 0.2);
      color: var(--success);
    }
    .status-Rejected, .status-cancelled {
      background-color: rgba(239, 68, 68, 0.2);
      color: var(--danger);
    }
    .status-completed {
      background-color: rgba(59, 130, 246, 0.2);
      color: var(--info);
    }
    .status-active {
      background-color: rgba(16, 185, 129, 0.2);
      color: var(--success);
    }
    .status-client_created, .status-client-created {
      background-color: rgba(168, 85, 247, 0.2);
      color: #a855f7;
    }
    .status-closed {
      background-color: rgba(107, 114, 128, 0.2);
      color: #6b7280;
    }
    .status-archived {
      background-color: rgba(251, 146, 60, 0.2);
      color: #ea580c;
    }
    .status-on_hold, .status-on-hold {
      background-color: rgba(245, 158, 11, 0.2);
      color: var(--warning);
    }
    
    /* Role badges */
    .role-badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 12px;
      font-size: 11px;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .role-plaintiff {
      background-color: rgba(59, 130, 246, 0.15);
      color: #2563eb;
      border: 1px solid rgba(59, 130, 246, 0.3);
    }
    
    .role-assigned {
      background-color: rgba(34, 197, 94, 0.15);
      color: #16a34a;
      border: 1px solid rgba(34, 197, 94, 0.3);
    }
    
    /* Buttons */
    .btn {
      border-radius: 8px;
      padding: 10px 16px;
      font-weight: 500;
      transition: var(--transition);
      border: none;
    }
    .btn-primary {
      background: var(--primary);
    }
    .btn-primary:hover {
      background: var(--primary-hover);
      transform: translateY(-2px);
    }
    .btn-warning {
      background: var(--warning);
      color: var(--dark-bg);
    }
    .btn-warning:hover {
      background: #e0a800;
      transform: translateY(-2px);
    }
    .btn-danger {
      background: var(--danger);
    }
    .btn-danger:hover {
      background: #bb2d3b;
      transform: translateY(-2px);
    }
    .btn-outline-primary {
      border: 1px solid var(--primary);
      color: var(--primary);
    }
    .btn-outline-primary:hover {
      background: var(--primary);
      color: white;
    }
    /* Search Box */
    .search-box {
      background: var(--dark-card);
      padding: 20px;
      border-radius: var(--border-radius);
      box-shadow: var(--box-shadow);
      margin-bottom: 24px;
      border: 1px solid var(--dark-border);
    }
    .form-control {
      background: rgba(30, 41, 59, 0.5);
      border: 1px solid var(--dark-border);
      border-radius: 8px;
      padding: 12px 16px;
      transition: var(--transition);
      color: var(--text-primary);
    }
    .form-control:focus {
      background: rgba(30, 41, 59, 0.8);
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
      color: var(--text-primary);
    }
    .form-control::placeholder {
      color: var(--text-secondary);
    }
    /* Appointments List */
    .appointment-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px;
      border-bottom: 1px solid var(--dark-border);
      transition: var(--transition);
    }
    .appointment-item:hover {
      background-color: rgba(30, 41, 59, 0.5);
    }
    .appointment-item:last-child {
      border-bottom: none;
    }
    /* Star Rating */
    .star-rating {
      display: flex;
      flex-direction: row-reverse;
      justify-content: flex-end;
    }
    .star-rating input {
      display: none;
    }
    .star-rating label {
      cursor: pointer;
      color: var(--dark-border);
      transition: var(--transition);
      font-size: 1.5rem;
      margin-right: 4px;
    }
    .star-rating input:checked ~ label,
    .star-rating label:hover,
    .star-rating label:hover ~ label {
      color: var(--warning);
    }
    .star-rating input:checked + label {
      color: var(--warning);
    }
    /* Notification Bell */
    .notification-bell {
      position: relative;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: rgba(124, 58, 237, 0.1);
      display: flex;
      align-items: center;
      justify-content: center;
      transition: var(--transition);
      cursor: pointer;
      color: var(--primary);
    }
    .notification-bell:hover {
      background: rgba(124, 58, 237, 0.2);
    }
    .notification-dot {
      position: absolute;
      top: 8px;
      right: 8px;
      width: 10px;
      height: 10px;
      background: var(--danger);
      border-radius: 50%;
    }
    /* Notification Dropdown */
     .notification-dropdown {
      width: 350px;
      max-height: 400px;
      overflow-y: auto;
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-radius: var(--border-radius);
      box-shadow: var(--box-shadow);
    }
    .notification-item {
      padding: 12px 16px;
      border-bottom: 1px solid var(--dark-border);
      transition: var(--transition);
      background: transparent;
    }
    .notification-item:hover {
      background-color: rgba(124, 58, 237, 0.1);
    }
    .notification-item.unread {
      background-color: rgba(124, 58, 237, 0.15);
      border-left: 3px solid var(--primary);
    }
    .notification-icon {
      width: 24px;
      height: 24px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      background: rgba(124, 58, 237, 0.1);
      margin-right: 12px;
    }
    .notification-content {
      font-size: 0.9rem;
      margin-bottom: 4px;
      color: var(--text-primary);
      line-height: 1.4;
    }
    .notification-time {
      font-size: 0.75rem;
      color: var(--text-secondary);
    }
    .notification-actions {
      margin-top: 8px;
    }
    .notification-actions .btn {
      font-size: 0.75rem;
      padding: 4px 8px;
      margin-right: 6px;
      border-radius: 4px;
    }
    .notification-badge {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      margin-top: 4px;
    }
    /* Alerts */
    .alert {
      border: none;
      border-radius: var(--border-radius);
      padding: 16px;
      margin-bottom: 20px;
    }
    .alert-success {
      background-color: rgba(16, 185, 129, 0.2);
      color: var(--success);
      border-left: 4px solid var(--success);
    }
    .alert-danger {
      background-color: rgba(239, 68, 68, 0.2);
      color: var(--danger);
      border-left: 4px solid var(--danger);
    }
    /* Dropdown */
    .dropdown-menu {
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-radius: var(--border-radius);
      box-shadow: var(--box-shadow);
    }
    .dropdown-item {
      color: var(--text-primary);
    }
    .dropdown-item:hover {
      background-color: rgba(124, 58, 237, 0.1);
      color: var(--primary);
    }
    /* Fix for dropdown positioning */
    .dropdown-menu-end {
      right: 0;
      left: auto;
    }
    /* Profile dropdown styling */
    .dropdown-item i {
      width: 20px;
      margin-right: 8px;
    }
    .dropdown-item:first-child {
      border-bottom: 1px solid var(--dark-border);
      margin-bottom: 5px;
      padding-bottom: 10px;
    }
    /* Sidebar Styling */
    .navigation-sidebar {
      background: var(--dark-card);
      border-radius: var(--border-radius);
      padding: 0;
      min-height: 500px;
      position: sticky;
      top: 20px;
    }
    
    .user-profile-section {
      padding: 30px 20px;
      text-align: center;
      border-bottom: 1px solid var(--dark-border);
    }
    
    .user-avatar-large {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: bold;
      font-size: 24px;
      margin: 0 auto 15px;
    }
    
    .user-name {
      color: var(--text-primary);
      margin: 0;
      font-weight: 600;
      font-size: 18px;
    }
    
    .sidebar-nav {
      padding: 20px 0;
    }
    
    .nav-list {
      list-style: none;
      margin: 0;
      padding: 0;
    }
    
    .nav-item {
      margin: 0;
    }
    
    .nav-link {
      display: flex;
      align-items: center;
      padding: 15px 25px;
      color: var(--text-secondary);
      text-decoration: none;
      transition: all 0.3s ease;
      border-left: 3px solid transparent;
    }
    
    .nav-link:hover {
      background: rgba(124, 58, 237, 0.1);
      color: var(--primary);
      border-left-color: var(--primary);
      text-decoration: none;
    }
    
    .nav-item.active .nav-link {
      background: rgba(124, 58, 237, 0.15);
      color: var(--primary);
      border-left-color: var(--primary);
    }
    
    .nav-link i {
      width: 20px;
      margin-right: 15px;
      font-size: 16px;
    }
    
    .nav-link span {
      font-weight: 500;
      font-size: 15px;
    }
    
    .logout-link:hover {
      background: rgba(220, 53, 69, 0.1) !important;
      color: #dc3545 !important;
      border-left-color: #dc3545 !important;
    }
    
    /* Footer */
    footer {
      background: var(--dark-card);
      border-top: 1px solid var(--dark-border);
      padding: 20px 0;
      margin-top: 40px;
      text-align: center;
      color: var(--text-secondary);
    }
    /* Text colors */
    .text-muted {
      color: var(--text-secondary) !important;
    }
    /* List group */
    .list-group-item {
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      color: var(--text-primary);
    }
    /* Layout */
    .dashboard-container {
      display: flex;
      min-height: 100vh;
    }

    /* Sidebar */
    .sidebar {
      width: 260px;
      background: var(--dark-card);
      box-shadow: 2px 0 10px rgba(0, 0, 0, 0.3);
      padding: 1.5rem 1rem;
      position: fixed;
      height: 100vh;
      z-index: 100;
      transition: var(--transition);
      border-right: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar-header {
      display: flex;
      align-items: center;
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar-header img {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      margin-right: 12px;
      object-fit: cover;
    }

    .sidebar-header h4 {
      font-weight: 600;
      font-size: 1.1rem;
      color: var(--text-primary);
      margin: 0;
    }

    .sidebar-nav {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .sidebar-nav li {
      margin-bottom: 0.5rem;
    }

    .sidebar-nav a {
      display: flex;
      align-items: center;
      padding: 0.75rem 1rem;
      color: var(--text-secondary);
      text-decoration: none;
      border-radius: 8px;
      transition: var(--transition);
      font-weight: 500;
    }

    .sidebar-nav a:hover, .sidebar-nav a.active {
      background: var(--primary);
      color: white;
    }

    .sidebar-nav i {
      margin-right: 12px;
      font-size: 1.1rem;
      width: 24px;
      text-align: center;
    }

    /* Main Content */
    .main-content {
      flex: 1;
      margin-left: 260px;
      padding: 2rem;
      background: var(--dark-bg);
    }

    /* Header */
    .dashboard-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .dashboard-header h1 {
      font-weight: 700;
      font-size: 1.8rem;
      color: var(--text-primary);
      margin: 0;
    }

    .header-actions {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .notification-btn {
      position: relative;
      background: none;
      border: none;
      font-size: 1.25rem;
      color: var(--text-secondary);
      cursor: pointer;
      padding: 0.5rem;
      border-radius: 50%;
      transition: var(--transition);
    }

    .notification-btn:hover {
      background: var(--dark-border);
      color: var(--primary);
    }

    .user-menu {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      cursor: pointer;
      padding: 0.5rem;
      border-radius: 8px;
      transition: var(--transition);
    }

    .user-menu:hover {
      background: var(--dark-border);
    }

    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
    }

    .user-info small {
      color: var(--text-muted);
      font-size: 0.85rem;
    }

    /* Stats Cards */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }

    .stat-card {
      background: var(--dark-card);
      border-radius: var(--border-radius);
      padding: 1.5rem;
      box-shadow: var(--box-shadow);
      transition: var(--transition);
      border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
      border-color: var(--primary);
    }

    .stat-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
    }

    .stat-header h3 {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--text-muted);
      margin: 0;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .stat-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      background: rgba(124, 58, 237, 0.2);
      color: var(--primary);
    }

    .stat-value {
      font-size: 2rem;
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 0.25rem;
    }

    .stat-label {
      color: var(--text-muted);
      font-size: 0.85rem;
    }

    /* Responsive */
    @media (max-width: 992px) {
      .sidebar {
        width: 80px;
        padding: 1rem 0.5rem;
      }
      
      .sidebar-header h4, .sidebar-nav span {
        display: none;
      }
      
      .sidebar-nav i {
        margin-right: 0;
      }
      
      .main-content {
        margin-left: 80px;
      }
      
      .stats-grid {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 768px) {
      .sidebar {
        display: none;
      }
      
      .main-content {
        margin-left: 0;
        padding: 1rem;
      }
      
      .dashboard-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
      }
      
      .header-actions {
        width: 100%;
        justify-content: space-between;
      }
      
      .notification-dropdown {
        width: 300px;
        right: 0;
        left: auto;
      }
    }
    /* Responsive improvements */
    @media (max-width: 992px) {
      .navigation-sidebar {
        position: relative;
        top: 0;
      }
    }
  </style>
</head>
<body>
  
  
<div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar">
      <div class="sidebar-header">
        <img src="https://ui-avatars.com/api/?name=<?= urlencode(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?>&background=7c3aed&color=fff" alt="Avatar">
        <h4><?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?></h4>
      </div>
      
      <ul class="sidebar-nav">
        <li><a href="#" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
        <li><a href="edit_client_profile.php"><i class="fas fa-user-edit"></i> <span>Edit Profile</span></a></li>
        <li><a href="#cases-section" onclick="scrollToSection('cases-section')"><i class="fas fa-gavel"></i> <span>My Cases</span></a></li>
        <li><a href="#messages-section" onclick="scrollToSection('messages-section')"><i class="fas fa-comments"></i> <span>Messages</span></a></li>
        <li><a href="document_manager.php"><i class="fas fa-file-shield"></i> <span>Encrypted Documents</span></a></li>
        <li><a href="legal_help_center.php"><i class="fas fa-book-open"></i> <span>Legal Help Center</span></a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
      </ul>
    </aside>
    <!-- Main Content -->
    <main class="main-content">
      <!-- Header -->
      <div class="dashboard-header">
        <h1>Dashboard Overview</h1>
        <div class="header-actions">
          <!-- Profile Dropdown -->
          <div class="dropdown me-3">
            <button class="btn btn-outline-primary dropdown-toggle" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-user me-2"></i><?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
              <li><h6 class="dropdown-header"><i class="fas fa-user me-2"></i><?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?></h6></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="edit_client_profile.php">
                <i class="fas fa-edit me-2"></i>My Profile
              </a></li>
              <li><a class="dropdown-item text-danger" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
              </a></li>
            </ul>
          </div>
          
          <!-- Notification Dropdown -->
          <div class="dropdown">
            <button class="notification-btn" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="markNotificationsAsRead()">
              <i class="fas fa-bell"></i>
              <?php if ($unreadCount > 0): ?>
                <span class="notification-badge" id="notificationBadge"><?= $unreadCount ?></span>
              <?php endif; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown">
              <li><h6 class="dropdown-header">Notifications</h6></li>
              <div id="notificationList">
                <?php if (!empty($notifications)): ?>
                  <?php foreach ($notifications as $notification): ?>
                    <li class="notification-item <?= !$notification['is_read'] ? 'unread' : '' ?>">
                      <div class="d-flex align-items-start">
                        <div class="notification-icon me-3">
                          <i class="<?= $notification['icon'] ?? 'fas fa-bell' ?> text-<?= $notification['color'] ?? 'primary' ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                          <div class="notification-content"><?= htmlspecialchars($notification['message']) ?></div>
                          <div class="notification-time"><?= $notification['formatted_date'] ?? date('M j, g:i a', strtotime($notification['created_at'])) ?></div>
                          <?php if (isset($notification['actions']) && !empty($notification['actions'])): ?>
                            <div class="notification-actions">
                              <?php foreach ($notification['actions'] as $action): ?>
                                <a href="<?= htmlspecialchars($action['url']) ?>" class="btn <?= $action['class'] ?? 'btn-sm btn-outline-primary' ?>">
                                  <i class="<?= $action['icon'] ?>"></i> <?= htmlspecialchars($action['label']) ?>
                                </a>
                              <?php endforeach; ?>
                            </div>
                          <?php endif; ?>
                        </div>
                        <?php if (!$notification['is_read']): ?>
                          <div class="notification-badge bg-primary rounded-circle"></div>
                        <?php endif; ?>
                      </div>
                    </li>
                  <?php endforeach; ?>
                <?php else: ?>
                  <li class="notification-item">
                    <div class="notification-content">No notifications</div>
                  </li>
                <?php endif; ?>
              </div>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-center" href="?mark_read=all">Mark all as read</a></li>
            </ul>
          </div>
          
          <div class="user-menu">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?>&background=7c3aed&color=fff" alt="Avatar" class="user-avatar">
            <div class="user-info">
              <div class="user-name"><?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?></div>
              <small>Client</small>
            </div>
          </div>
        </div>
      </div>
  <!-- Main Content -->
  <div class="container my-5">
    <div class="row">
      <!-- Left Sidebar -->
      <div class="col-lg-3">    
        </div>
      </div>

      <!-- Messages -->
      <?php if (!empty($msg)): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if (!empty($_SESSION['rating_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($_SESSION['rating_success']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['rating_success']); ?>
      <?php endif; ?>
      <?php if (!empty($_SESSION['rating_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <?= htmlspecialchars($_SESSION['rating_error']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['rating_error']); ?>
      <?php endif; ?>
      
      <!-- Case Messages -->
      <?php if (!empty($_SESSION['case_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($_SESSION['case_success']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['case_success']); ?>
      <?php endif; ?>
      <?php if (!empty($_SESSION['case_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <?= $_SESSION['case_error'] ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['case_error']); ?>
      <?php endif; ?>

      <!-- Stats Grid -->
      <?php
      // Calculate appointment statistics
      $appointments_this_month = 0;
      $total_appointments = 0;
      $pending_appointments = 0;
      
      if (tableExists($conn, 'appointments')) {
          // Count total appointments
          $stmt = $conn->prepare("SELECT COUNT(*) as total FROM appointments WHERE client_id = ?");
          if ($stmt) {
              $stmt->bind_param('i', $client_id);
              $stmt->execute();
              $result = $stmt->get_result()->fetch_assoc();
              $total_appointments = (int)$result['total'];
              $stmt->close();
          }
          
          // Count appointments this month
          $stmt = $conn->prepare("SELECT COUNT(*) as total FROM appointments 
                                 WHERE client_id = ? AND MONTH(date) = MONTH(CURRENT_DATE()) 
                                 AND YEAR(date) = YEAR(CURRENT_DATE())");
          if ($stmt) {
              $stmt->bind_param('i', $client_id);
              $stmt->execute();
              $result = $stmt->get_result()->fetch_assoc();
              $appointments_this_month = (int)$result['total'];
              $stmt->close();
          }
          
          // Count pending appointments
          $stmt = $conn->prepare("SELECT COUNT(*) as total FROM appointments 
                                 WHERE client_id = ? AND status = 'pending'");
          if ($stmt) {
              $stmt->bind_param('i', $client_id);
              $stmt->execute();
              $result = $stmt->get_result()->fetch_assoc();
              $pending_appointments = (int)$result['total'];
              $stmt->close();
          }
      }
      ?>
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-header">
            <h3>Appointments</h3>
            <div class="stat-icon">
              <i class="fas fa-calendar-check"></i>
            </div>
          </div>
          <div class="stat-value"><?= $appointments_this_month ?></div>
          <div class="stat-label">This Month</div>
        </div>
        
        <div class="stat-card">
          <div class="stat-header">
            <h3>Total</h3>
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">
              <i class="fas fa-calendar"></i>
            </div>
          </div>
          <div class="stat-value"><?= $total_appointments ?></div>
          <div class="stat-label">All Appointments</div>
        </div>
        
        <div class="stat-card">
          <div class="stat-header">
            <h3>Pending</h3>
            <div class="stat-icon" style="background: rgba(245, 158, 11, 0.2); color: #f59e0b;">
              <i class="fas fa-clock"></i>
            </div>
          </div>
          <div class="stat-value"><?= $pending_appointments ?></div>
          <div class="stat-label">Awaiting Response</div>
        </div>
        
        <div class="stat-card">
          <div class="stat-header">
            <h3>My Cases</h3>
            <div class="stat-icon" style="background: rgba(59, 130, 246, 0.2); color: #3b82f6;">
              <i class="fas fa-gavel"></i>
            </div>
          </div>
          <div class="stat-value"><?= count(getClientCases($conn, $client_id)) ?></div>
          <div class="stat-label">Active Cases</div>
        </div>
      </div>

      <!-- Case Tracker Section -->
      <section id="cases-section" class="clients-section">
        <div class="section-header">
          <h2><i class="fas fa-gavel me-2"></i>My Cases</h2>
          <p>Including cases where you are the plaintiff (View Only)</p>
        </div>
        
        <div class="card-body">
            <?php $clientCases = getClientCases($conn, $client_id); ?>
            <?php if (!empty($clientCases)): ?>
              <div class="cases-grid">
                <?php foreach ($clientCases as $case): ?>
                  <div class="case-card">
                      <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                          <div>
                            <h6 class="case-number mb-1">Case #<?= htmlspecialchars($case['case_no']) ?></h6>
                            <?php if (isset($case['client_role'])): ?>
                              <small class="role-badge <?= $case['client_role'] === 'plaintiff' ? 'role-plaintiff' : 'role-assigned' ?>">
                                <?php if ($case['client_role'] === 'plaintiff'): ?>
                                  <i class="fas fa-user-tie me-1"></i>You are the Plaintiff
                                <?php else: ?>
                                  <i class="fas fa-user-check me-1"></i>Assigned Client
                                <?php endif; ?>
                              </small>
                            <?php endif; ?>
                          </div>
                          <span class="status-badge status-<?= strtolower(htmlspecialchars($case['status'])) ?>">
                            <?= htmlspecialchars($case['status']) ?>
                          </span>
                        </div>
                        <div class="case-details">
                          <div class="mb-2">
                            <strong>Lawyer:</strong> 
                            <?php if ($case['lawyer_name']): ?>
                              <span class="text-success">
                                <i class="fas fa-check-circle me-1"></i><?= htmlspecialchars($case['lawyer_name']) ?>
                              </span>
                            <?php elseif ($case['status'] === 'Client Created'): ?>
                              <span class="text-warning">
                                <i class="fas fa-hourglass-half me-1"></i>Waiting for lawyer assignment
                              </span>
                            <?php else: ?>
                              <span class="text-muted">Not assigned yet</span>
                            <?php endif; ?>
                          </div>
                          <?php if (!empty($case['case_type'])): ?>
                            <div class="mb-2">
                              <strong>Type:</strong> <?= htmlspecialchars($case['case_type']) ?>
                            </div>
                          <?php endif; ?>
                          <?php if (!empty($case['court_name'])): ?>
                            <div class="mb-2">
                              <strong>Court:</strong> <?= htmlspecialchars($case['court_name']) ?>
                            </div>
                          <?php endif; ?>
                          <div class="mb-2">
                            <strong>Plaintiff:</strong> <?= htmlspecialchars($case['plaintiff']) ?>
                          </div>
                          <div class="mb-2">
                            <strong>Defendant:</strong> <?= htmlspecialchars($case['defendant']) ?>
                          </div>
                          <?php if (!empty($case['next_date'])): ?>
                            <div class="mb-2">
                              <strong>Next Hearing:</strong> 
                              <span class="text-primary">
                                <?= date('M j, Y', strtotime($case['next_date'])) ?>
                              </span>
                            </div>
                          <?php endif; ?>
                          <div class="mb-2">
                            <strong>Description:</strong>
                            <p class="case-description"><?= htmlspecialchars(substr($case['description'], 0, 100)) ?><?= strlen($case['description']) > 100 ? '...' : '' ?></p>
                          </div>
                          <?php if ($case['evidence_file'] || $case['document_file']): ?>
                            <div class="case-files mt-2">
                              <strong>Files:</strong>
                              <?php if ($case['evidence_file']): ?>
                                <a href="<?= htmlspecialchars($case['evidence_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary me-1">
                                  <i class="fas fa-file-pdf"></i> Evidence
                                </a>
                              <?php endif; ?>
                              <?php if ($case['document_file']): ?>
                                <a href="<?= htmlspecialchars($case['document_file']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                  <i class="fas fa-file-pdf"></i> Document
                                </a>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>
                          
                          <!-- Archived Case Indicator -->
                          <?php if (strtolower($case['status']) === 'archived'): ?>
                            <div class="mt-3 text-center">
                              <button class="btn btn-outline-warning btn-sm disabled" style="cursor: default;">
                                <i class="fas fa-archive me-2"></i>This Case is Archived
                              </button>
                              <div class="mt-2">
                                <small class="text-muted">
                                  <i class="fas fa-info-circle me-1"></i>This case has been completed and archived by your lawyer.
                                </small>
                              </div>
                            </div>
                          <?php endif; ?>
                          
                          <!-- Case Info - View Only -->
                          <?php if (isset($case['created_by']) && $case['created_by'] === 'client'): ?>
                            <div class="mt-2 pt-2" style="border-top: 1px solid var(--dark-border);">
                              <small class="text-muted">
                                <i class="fas fa-user me-1"></i>Originally created by you
                              </small>
                            </div>
                          <?php else: ?>
                            <div class="mt-2 pt-2" style="border-top: 1px solid var(--dark-border);">
                              <small class="text-success">
                                <i class="fas fa-user-tie me-1"></i>Created by your lawyer
                              </small>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="text-center py-4">
                <i class="fas fa-folder-open text-muted fa-3x mb-3"></i>
                <h5 class="text-muted">No Cases Assigned</h5>
                <p class="text-muted">Your lawyer will create and manage cases for you. Once assigned, they will appear here.</p>
                <div class="alert alert-info mt-3">
                  <i class="fas fa-info-circle me-2"></i>
                  To request a new case, please contact your lawyer directly.
                </div>
              </div>
            <?php endif; ?>
          </div>
      </section>

      <!-- Recent Appointments Section -->
      <section class="clients-section">
        <div class="section-header">
          <h2><i class="fas fa-calendar-alt me-2"></i>Recent Appointments</h2>
        </div>
        
        <?php 
        // Get recent appointments with lawyer details from users table
        $recentAppointments = [];
        if (tableExists($conn, 'appointments')) {
            $stmt = $conn->prepare("
                SELECT a.*, u.full_name as lawyer_name, u.email as lawyer_email 
                FROM appointments a 
                LEFT JOIN lawyers l ON a.lawyer_id = l.id 
                LEFT JOIN users u ON l.id = u.id AND u.role = 'lawyer'
                WHERE a.client_id = ? 
                ORDER BY a.date DESC, a.time DESC 
                LIMIT 6
            ");
            if ($stmt) {
                $stmt->bind_param('i', $client_id);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($row = $result->fetch_assoc()) {
                    $recentAppointments[] = $row;
                }
                $stmt->close();
            }
        }
        ?>
        
        <?php if (!empty($recentAppointments)): ?>
          <div class="clients-grid">
            <?php foreach ($recentAppointments as $appointment): ?>
              <div class="client-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <div>
                    <h4 class="client-name"><?= htmlspecialchars($appointment['lawyer_name'] ?? 'Lawyer #' . $appointment['lawyer_id']) ?></h4>
                    <?php if (!empty($appointment['lawyer_email'])): ?>
                      <small class="text-muted"><?= htmlspecialchars($appointment['lawyer_email']) ?></small>
                    <?php endif; ?>
                  </div>
                  <span class="client-status status-<?= strtolower(htmlspecialchars($appointment['status'])) ?>">
                    <?= htmlspecialchars(ucfirst($appointment['status'])) ?>
                  </span>
                </div>
                <div class="appointment-details">
                  <div class="d-flex align-items-center text-muted mb-2">
                    <i class="fas fa-calendar me-2"></i>
                    <span><?= date('M j, Y', strtotime($appointment['date'])) ?></span>
                    <i class="fas fa-clock ms-3 me-2"></i>
                    <span><?= date('g:i A', strtotime($appointment['time'])) ?></span>
                  </div>
                  <?php if (!empty($appointment['message'])): ?>
                    <div class="text-muted small">
                      <i class="fas fa-comment me-1"></i><?= htmlspecialchars($appointment['message']) ?>
                    </div>
                  <?php endif; ?>
                </div>
                
                <?php if($appointment['status'] === 'Accepted'): ?>
                  <div class="client-actions mt-2">
                    <a href="chat_page.php?to=<?= (int)$appointment['lawyer_id'] ?>" class="btn btn-outline btn-sm">
                      <i class="fas fa-comment"></i> Message Lawyer
                    </a>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-center py-4">
            <i class="fas fa-calendar-times text-muted fa-3x mb-3"></i>
            <h4>No Appointments Yet</h4>
            <p class="text-muted">Book your first appointment with a lawyer below.</p>
          </div>
        <?php endif; ?>
      </section>

      <!-- Messages Section -->
      <section id="messages-section" class="clients-section">
        <div class="section-header">
          <h2>
            <i class="fas fa-comments me-2"></i>Recent Messages
            <?php 
              $unreadCount = getUnreadMessageCount($conn, $client_id);
              if ($unreadCount > 0): 
            ?>
              <span class="badge bg-danger ms-2"><?= $unreadCount ?></span>
            <?php endif; ?>
          </h2>
        </div>
        
        <?php 
          $recentMessages = getRecentMessages($conn, $client_id, 5);
          if (!empty($recentMessages)): 
        ?>
          <div class="messaging-grid">
            <?php foreach ($recentMessages as $message): ?>
              <div class="message-card">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <div class="user-info">
                    <h5 class="mb-1"><?= htmlspecialchars($message['contact_name'] ?? 'Unknown User') ?></h5>
                    <small class="text-muted">
                      <span class="badge bg-<?= $message['sender_role'] === 'lawyer' ? 'info' : 'secondary' ?>">
                        <?= ucfirst($message['sender_role'] ?? 'User') ?>
                      </span>
                      <?php if ($message['message_type'] === 'received'): ?>
                        <span class="badge bg-info ms-1">New</span>
                      <?php endif; ?>
                    </small>
                  </div>
                  <small class="text-muted">
                    <i class="fas fa-clock me-1"></i>
                    <?= date('M j, g:i A', strtotime($message['created_at'])) ?>
                  </small>
                </div>
                <div class="message-text text-muted mb-2">
                  <?= htmlspecialchars(substr($message['message'], 0, 100)) ?><?= strlen($message['message']) > 100 ? '...' : '' ?>
                </div>
                <div class="message-actions">
                  <a href="chat_page.php?to=<?= (int)$message['contact_id'] ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-reply me-1"></i>
                    <?= $message['message_type'] === 'sent' ? 'Continue' : 'Reply' ?>
                  </a>
                  <?php if ($message['message_type'] === 'sent'): ?>
                    <span class="text-success ms-2">
                      <i class="fas fa-paper-plane me-1"></i>Sent
                    </span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-center py-4">
            <i class="fas fa-comments text-muted fa-3x mb-3"></i>
            <h4>No Messages Yet</h4>
            <p class="text-muted">Start a conversation with a lawyer to get legal advice.</p>
            <a href="chat_page.php" class="btn btn-primary">
              <i class="fas fa-paper-plane me-2"></i>Send Your First Message
            </a>
          </div>
        <?php endif; ?>
      </section>

      <!-- Find Lawyers Section -->
        
        <!-- Messages -->
        <?php if (!empty($msg)): ?>
          <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['rating_success'])): ?>
          <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['rating_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php unset($_SESSION['rating_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['rating_error'])): ?>
          <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['rating_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php unset($_SESSION['rating_error']); ?>
        <?php endif; ?>
        
        <!-- Case Messages -->
        <?php if (!empty($_SESSION['case_success'])): ?>
          <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($_SESSION['case_success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php unset($_SESSION['case_success']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['case_error'])): ?>
          <div class="alert alert-danger alert-dismissible fade show">
            <?= $_SESSION['case_error'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php unset($_SESSION['case_error']); ?>
        <?php endif; ?>
        
        <!-- Search Box -->
        <div class="search-box">
          <form method="get" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search by Name/Email</label>
              <input type="text" name="search" class="form-control" placeholder="Enter lawyer name or email..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">District</label>
              <input type="text" name="district" class="form-control" placeholder="Enter district name..." value="<?= htmlspecialchars($_GET['district'] ?? '') ?>">
            </div>
            <div class="col-md-3">
              <label class="form-label">Practice Type</label>
              <input type="text" name="practice_type" class="form-control" placeholder="e.g. Criminal Law..." value="<?= htmlspecialchars($_GET['practice_type'] ?? '') ?>">
            </div>
            <div class="col-md-2">
              <label class="form-label">&nbsp;</label>
              <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-search me-2"></i>Search
              </button>
            </div>
          </form>
          <div class="mt-2">
            <small class="text-muted">
              <i class="fas fa-info-circle me-1"></i>Enter at least one search criteria to find lawyers. Leave all fields empty to see no results.
            </small>
          </div>
        </div>
        <!-- Lawyers Grid -->
        <h4 class="mb-4">Available Lawyers</h4>
        <div class="row g-4">
          <?php
            $search = trim($_GET['search'] ?? '');
            $district = trim($_GET['district'] ?? '');
            $practice_type = trim($_GET['practice_type'] ?? '');
            $lawyers = getLawyers($conn, $search, $district, $practice_type);
          ?>
          <?php if ($lawyers && count($lawyers) > 0): ?>
            <?php foreach ($lawyers as $lawyer): ?>
              <?php
                $summary = getRatingSummary($conn, (int)$lawyer['id']);
                $recent = getRecentFeedback($conn, (int)$lawyer['id'], 3);
              ?>
              <div class="col-md-6">
                <div class="card lawyer-card">
                  <img src="<?= htmlspecialchars($lawyer['profile_image'] ?? 'https://via.placeholder.com/300x200/1e293b/7c3aed?text=Lawyer+Photo') ?>" class="lawyer-image" alt="Lawyer">
                  <div class="card-body">
                    <h5><?= htmlspecialchars($lawyer['full_name']) ?></h5>
                    <p class="text-muted mb-2"><?= htmlspecialchars($lawyer['practice_type'] ?? 'General Practice') ?></p>
                    
                    <!-- Rating -->
                    <div class="rating-stars mb-2">
                      <?php
                        $rounded = (int)round($summary['avg']);
                        for ($s = 1; $s <= 5; $s++):
                      ?>
                        <i class="fas fa-star<?= $s <= $rounded ? '' : '-o' ?>"></i>
                      <?php endfor; ?>
                      <span class="ms-2">
                        <?= $summary['avg'] ? $summary['avg'] . " / 5" : "Not rated yet" ?>
                        <?php if ($summary['avg']): ?>
                          <span class="text-muted">(<?= (int)$summary['total'] ?> ratings)</span>
                        <?php endif; ?>
                      </span>
                    </div>
                    <!-- Contact Info -->
                    <div class="mb-3">
                      <p class="mb-1"><i class="fas fa-envelope me-2 text-muted"></i><?= htmlspecialchars($lawyer['email'] ?? '') ?></p>
                      <p class="mb-0"><i class="fas fa-phone me-2 text-muted"></i><?= htmlspecialchars($lawyer['phone'] ?? 'N/A') ?></p>
                    </div>
                    
                    <!-- Available Times -->
                    <?php if (!empty($lawyer['available_times'])): ?>
                      <?php 
                        $availableTimes = json_decode($lawyer['available_times'], true);
                        if (is_array($availableTimes) && !empty($availableTimes)):
                      ?>
                      <div class="mb-3">
                        <h6 class="text-muted"><i class="fas fa-clock me-2"></i>Available Times:</h6>
                        <div class="available-times-display">
                          <?php 
                            $dayNames = [
                              'monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed',
                              'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun'
                            ];
                            
                            $hasAvailability = false;
                            foreach ($availableTimes as $day => $times) {
                              if (!empty($times)) {
                                $hasAvailability = true;
                                break;
                              }
                            }
                          ?>
                          
                          <?php if ($hasAvailability): ?>
                            <div class="row">
                              <?php foreach ($availableTimes as $day => $times): ?>
                                <?php if (!empty($times) && isset($dayNames[$day])): ?>
                                  <div class="col-6 mb-1">
                                    <small class="text-muted">
                                      <strong><?= $dayNames[$day] ?>:</strong> 
                                      <?php 
                                        $formattedTimes = array_map(function($time) {
                                          return date('g:iA', strtotime($time));
                                        }, array_slice($times, 0, 2)); // Show first 2 time slots
                                        echo implode(', ', $formattedTimes);
                                        if (count($times) > 2) {
                                          echo ' +' . (count($times) - 2);
                                        }
                                      ?>
                                    </small>
                                  </div>
                                <?php endif; ?>
                              <?php endforeach; ?>
                            </div>
                          <?php else: ?>
                            <small class="text-muted">Times to be updated</small>
                          <?php endif; ?>
                        </div>
                      </div>
                      <?php endif; ?>
                    <?php endif; ?>
                    
                    <!-- Recent Feedback -->
                    <?php if (!empty($recent)): ?>
                      <div class="mb-3">
                        <h6 class="text-muted">Recent Feedback:</h6>
                        <?php foreach ($recent as $fb): ?>
                          <div class="border-start border-3 border-warning ps-2 mb-2">
                            <div class="text-warning">
                              <?php for ($s = 1; $s <= 5; $s++): ?>
                                <i class="fas fa-star<?= $s <= (int)$fb['rating'] ? '' : '-o' ?>"></i>
                              <?php endfor; ?>
                            </div>
                            <p class="mb-0 small">"<?= htmlspecialchars($fb['review']) ?>"</p>
                            <small class="text-muted">- <?= htmlspecialchars($fb['client_display']) ?></small>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                    <!-- Action Buttons -->
                    <form method="post" class="mb-2">
                      <input type="hidden" name="lawyer_id" value="<?= (int)$lawyer['id'] ?>">
                      <div class="row g-2 mb-2">
                        <div class="col-6">
                          <input type="date" name="book_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                          <input type="time" name="book_time" class="form-control" required>
                        </div>
                      </div>
                      <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                      </button>
                    </form>
                    <!-- Rating Form -->
                    <form method="post" class="rating-form">
                      <input type="hidden" name="lawyer_id" value="<?= (int)$lawyer['id'] ?>">
                      <div class="mb-2">
                        <label class="form-label">Rate this lawyer:</label>
                        <div class="star-rating">
                          <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star-<?= $lawyer['id'] ?>-<?= $i ?>" name="rating" value="<?= $i ?>" required>
                            <label for="star-<?= $lawyer['id'] ?>-<?= $i ?>"><i class="fas fa-star"></i></label>
                          <?php endfor; ?>
                        </div>
                      </div>
                      <div class="mb-2">
                        <input type="text" name="review" class="form-control" placeholder="Your feedback..." maxlength="100">
                      </div>
                      <button type="submit" class="btn btn-warning w-100">
                        <i class="fas fa-star me-2"></i>Submit Rating
                      </button>
                    </form>
                    <!-- Chat Button -->
                    <a href="chat_page.php?to=<?= (int)$lawyer['id'] ?>" class="btn btn-outline-primary w-100 mt-2">
                      <i class="fas fa-comments me-2"></i>Chat
                    </a>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="col-12">
              <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h5>No lawyers found</h5>
                <p class="text-muted">
                  <?php if (!empty($search) || !empty($district) || !empty($practice_type)): ?>
                    Try adjusting your search criteria or use different keywords.
                  <?php else: ?>
                    Enter search criteria above to find lawyers by name, district, or practice type.
                  <?php endif; ?>
                </p>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <!-- Footer -->
  <footer>
    <div class="container">
      <p class="mb-0">&copy; <?= date('Y') ?> MyCourtConnect. All rights reserved.</p>
    </div>
  </footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="main.js"></script>
<script>

// Load notifications dynamically
function loadNotifications() {
    fetch('notifications.php', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateNotificationDisplay(data.notifications, data.unread_count);
        }
    })
    .catch(error => {
        console.error('Error loading notifications:', error);
    });
}

// Update notification display
function updateNotificationDisplay(notifications, unreadCount) {
    const notificationList = document.getElementById('notificationList');
    const notificationBadge = document.querySelector('.notification-badge');
    const notificationDot = document.querySelector('.notification-dot');
    
    if (!notificationList) return;
    
    // Update badge count
    if (notificationBadge) {
        if (unreadCount > 0) {
            notificationBadge.textContent = unreadCount > 99 ? '99+' : unreadCount;
            notificationBadge.style.display = 'inline-block';
        } else {
            notificationBadge.style.display = 'none';
        }
    }
    
    // Update red dot
    if (notificationDot) {
        notificationDot.style.display = unreadCount > 0 ? 'block' : 'none';
    }
    
    // Clear existing notifications
    notificationList.innerHTML = '';
    
    if (notifications.length === 0) {
        notificationList.innerHTML = '<div class="dropdown-item text-center text-muted">No notifications</div>';
        return;
    }
    
    // Add notifications
    notifications.forEach(notification => {
        const notificationItem = document.createElement('div');
        notificationItem.className = `notification-item dropdown-item${notification.is_read == 0 ? ' unread' : ''}`;
        
        let actionsHtml = '';
        if (notification.actions && notification.actions.length > 0) {
            actionsHtml = '<div class="notification-actions mt-2">';
            notification.actions.forEach(action => {
                const buttonClass = action.style === 'primary' ? 'btn-primary' : 
                                  action.style === 'success' ? 'btn-success' : 
                                  action.style === 'warning' ? 'btn-warning' : 'btn-secondary';
                actionsHtml += `<button class="btn ${buttonClass} btn-sm me-2" onclick="${action.onclick}">${action.text}</button>`;
            });
            actionsHtml += '</div>';
        }
        
        notificationItem.innerHTML = `
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <strong>${notification.title}</strong>
                    <div class="text-muted small">${notification.message}</div>
                    <div class="text-muted small">${notification.created_at}</div>
                    ${actionsHtml}
                </div>
                ${notification.is_read == 0 ? '<span class="badge bg-primary rounded-pill">New</span>' : ''}
            </div>
        `;
        
        notificationList.appendChild(notificationItem);
    });
}

// Mark notifications as read
function markNotificationsAsRead() {
    fetch('notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'action=mark_read'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI to reflect read status
            const notificationBadge = document.querySelector('.notification-badge');
            const notificationDot = document.querySelector('.notification-dot');
            const unreadItems = document.querySelectorAll('.notification-item.unread');
            
            if (notificationBadge) {
                notificationBadge.style.display = 'none';
            }
            if (notificationDot) {
                notificationDot.style.display = 'none';
            }
            
            unreadItems.forEach(item => {
                item.classList.remove('unread');
                const newBadge = item.querySelector('.badge');
                if (newBadge) {
                    newBadge.remove();
                }
            });
        }
    })
    .catch(error => {
        console.error('Error marking notifications as read:', error);
    });
}

// Reply to message from notification
function replyToMessage(messageId, senderName) {
    // Open chat page with the specific user
    window.location.href = `chat_page.php?reply_to=${messageId}&user=${encodeURIComponent(senderName)}`;
}

// Initialize tooltips and notification functionality
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Add click event to notification bell
    const notificationBell = document.querySelector('.notification-bell');
    if (notificationBell) {
        notificationBell.addEventListener('click', function() {
            markNotificationsAsRead();
        });
    }
    
    // Also mark as read when dropdown is shown (Bootstrap event)
    const notificationDropdown = document.getElementById('notificationDropdown');
    if (notificationDropdown) {
        notificationDropdown.addEventListener('show.bs.dropdown', function() {
            markNotificationsAsRead();
        });
    }
    
    // Load notifications on page load
    loadNotifications();
    
    // Auto refresh notifications every 30 seconds
    setInterval(loadNotifications, 30000);

    // Theme Sync for Dashboard (reads theme from home page)
    class DashboardThemeSync {
      constructor() {
        this.body = document.body;
        this.init();
      }
      
      init() {
        // Read theme from localStorage (set by home page theme toggle)
        const savedTheme = localStorage.getItem('mycourtconnect-theme') || 'light';
        this.applyTheme(savedTheme);
        
        // Listen for theme changes from other pages/tabs
        window.addEventListener('storage', (e) => {
          if (e.key === 'mycourtconnect-theme') {
            this.applyTheme(e.newValue || 'light');
          }
        });
      }
      
      applyTheme(theme) {
        this.body.setAttribute('data-theme', theme);
      }
    }

    // Initialize Theme Sync
    new DashboardThemeSync();
});
</script>

</body>
</html>