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
// Only clients may open this page - send other roles to their own dashboard
if (($_SESSION['role'] ?? '') !== 'client') {
    $roleHome = ['lawyer' => 'lawyer_dashboard.php', 'admin' => 'admin_dashboard.php', 'student' => 'student_dashboard.php'];
    header("Location: " . ($roleHome[$_SESSION['role'] ?? ''] ?? 'login.php')); exit;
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
function columnExists(mysqli $conn, string $table, string $column): bool {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    if (!$stmt) return false;
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res) { $row = $res->fetch_assoc(); return (int)$row['cnt'] > 0; }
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
    global $clientCreateError;
    $clientCreateError = '';
    try {
        // 1) Already has a clients row?
        $chk = $conn->prepare("SELECT id FROM clients WHERE id = ?");
        $chk->bind_param('i', $clientId);
        $chk->execute();
        $exists = $chk->get_result()->num_rows > 0;
        $chk->close();
        if ($exists) return true;

        // 2) Look up the user
        $u = $conn->prepare("SELECT role, created_at FROM users WHERE id = ? LIMIT 1");
        $u->bind_param('i', $clientId);
        $u->execute();
        $user = $u->get_result()->fetch_assoc();
        $u->close();
        if (!$user) {
            $clientCreateError = "User ID $clientId was not found in the users table (log out and log in again).";
            return false;
        }
        if ($user['role'] !== 'client') {
            $clientCreateError = "User ID $clientId has role '" . $user['role'] . "', not 'client'.";
            return false;
        }

        // 3) Build an INSERT that fills every required column of the clients table
        $cols = ['id'];
        $vals = [(string)$clientId];
        $colRes = $conn->query("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
                                FROM information_schema.columns
                                WHERE table_schema = DATABASE() AND table_name = 'clients'");
        while ($c = $colRes->fetch_assoc()) {
            $name = $c['COLUMN_NAME'];
            if ($name === 'id') continue;
            if ($name === 'created_at') { $cols[] = $name; $vals[] = $user['created_at']; continue; }
            $required = ($c['IS_NULLABLE'] === 'NO' && $c['COLUMN_DEFAULT'] === null
                         && stripos($c['EXTRA'], 'auto_increment') === false
                         && stripos($c['EXTRA'], 'generated') === false);
            if (!$required) continue;
            $type = strtolower($c['DATA_TYPE']);
            if ($type === 'enum') {
                preg_match_all("/'([^']*)'/", $c['COLUMN_TYPE'], $m);
                $opts = $m[1] ?: [''];
                $val = in_array('Other', $opts, true) ? 'Other' : $opts[0];
            } elseif (in_array($type, ['int','bigint','smallint','tinyint','mediumint','decimal','float','double'], true)) {
                $val = '0';
            } elseif ($type === 'date') {
                $val = '1970-01-01';
            } elseif (in_array($type, ['datetime','timestamp'], true)) {
                $val = date('Y-m-d H:i:s');
            } else {
                $val = '';
            }
            $cols[] = $name;
            $vals[] = $val;
        }
        $colSql = '`' . implode('`,`', $cols) . '`';
        $ph = implode(',', array_fill(0, count($cols), '?'));
        $ins = $conn->prepare("INSERT INTO clients ($colSql) VALUES ($ph)");
        $ins->bind_param(str_repeat('s', count($vals)), ...$vals);
        $ins->execute();
        $ins->close();
        return true;
    } catch (Throwable $e) {
        $clientCreateError = $e->getMessage();
        error_log("ensureClientExists failed for $clientId: " . $e->getMessage());
        return false;
    }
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
function getLawyers(mysqli $conn, string $search = '', string $district = ''): array {
    $out = [];
    if (!tableExists($conn, 'lawyers') || !tableExists($conn, 'users')) return $out;
    
    $whereConditions = [];
    $params = [];
    $types = '';
    
    // Base query with approved lawyers only
    // users.status column may not exist in every database - check first
    $hasStatus = columnExists($conn, 'users', 'status');
    $sql = "SELECT l.*, u.full_name, u.email" . ($hasStatus ? ", u.status" : "") . "
            FROM lawyers l 
            JOIN users u ON l.id = u.id AND u.role = 'lawyer'
            WHERE l.approved = 'approved'" . ($hasStatus ? " AND u.status = 'active'" : "");
    
    // Add search condition for name, email, practice type, and court information
    if (!empty($search)) {
        $whereConditions[] = "(u.full_name LIKE ? OR l.practice_type LIKE ? OR u.email LIKE ? OR l.primary_courts LIKE ? OR l.geographical_jurisdictions LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'sssss';
    }
    
    // Add district/geographical jurisdiction filter
    if (!empty($district)) {
        $whereConditions[] = "l.geographical_jurisdictions LIKE ?";
        $params[] = '%' . $district . '%';
        $types .= 's';
    }
    
    // Combine conditions
    if (!empty($whereConditions)) {
        $sql .= " AND " . implode(' AND ', $whereConditions);
    }
    
    $sql .= " ORDER BY u.full_name ASC";
    
    $stmt = $conn->prepare($sql);
    if ($stmt && !empty($params)) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $out[] = $row;
        }
        $stmt->close();
    } elseif ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $out[] = $row;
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
// Get notifications for client
function getClientNotifications(mysqli $conn, int $clientId): array {
    $notifications = [];
    if (!tableExists($conn, 'notifications')) return $notifications;
    
    // Get appointment status notifications
    $stmt = $conn->prepare("
        SELECT n.*, a.lawyer_id, u.full_name as lawyer_name 
        FROM notifications n 
        LEFT JOIN appointments a ON n.related_id = a.appointment_id 
        LEFT JOIN lawyers l ON a.lawyer_id = l.id 
        LEFT JOIN users u ON l.id = u.id AND u.role = 'lawyer'
        WHERE n.user_id = ? AND n.user_role = 'client' 
        ORDER BY n.created_at DESC
    ");
    
    if ($stmt) {
        $stmt->bind_param('i', $clientId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
    }
    
    // Get message notifications (if any)
    $msgStmt = $conn->prepare("
        SELECT m.*, u.full_name as lawyer_name 
        FROM messages m 
        JOIN lawyers l ON m.lawyer_id = l.id 
        JOIN users u ON l.id = u.id AND u.role = 'lawyer'
        WHERE m.client_id = ? AND m.sender_role = 'lawyer' 
        AND m.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
        ORDER BY m.created_at DESC
    ");
    
    if ($msgStmt) {
        $msgStmt->bind_param('i', $clientId);
        $msgStmt->execute();
        $msgResult = $msgStmt->get_result();
        
        while ($msgRow = $msgResult->fetch_assoc()) {
            $notifications[] = [
                'id' => 'msg_' . $msgRow['id'],
                'user_id' => $clientId,
                'user_role' => 'client',
                'message' => 'New message from ' . $msgRow['lawyer_name'],
                'is_read' => 0,
                'created_at' => $msgRow['created_at'],
                'type' => 'message',
                'related_id' => $msgRow['lawyer_id']
            ];
        }
    }
    
    return $notifications;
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
if (!empty($_SESSION['booking_success'])) { $msg=$_SESSION['booking_success']; unset($_SESSION['booking_success']); }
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
                    $msg="Unable to create client record: " . ($GLOBALS['clientCreateError'] ?? 'unknown error');
                    error_log("ensureClientExists failed for client_id: $client_id");
                } else {
                    $ins=$conn->prepare("INSERT INTO appointments (client_id,lawyer_id,date,time,status) VALUES (?,?,?,?,?)");
                    if (!$ins) {
                        $msg="Booking failed: Failed to prepare statement - " . $conn->error;
                        error_log("Failed to prepare appointment insert: " . $conn->error);
                    } else {
                        $status = 'Pending';
                        if ($ins->bind_param('iisss',$client_id,$lawyer_id,$date,$time,$status) && $ins->execute()) {
                            $_SESSION['booking_success']="✅ Appointment booked with " . getLawyerDisplayName($conn, $lawyer_id) . " (lawyer ID " . $lawyer_id . ") on " . $date . " at " . $time . ".";
                            // --- Lawyer notification for appointment ---
                            $msg2 = 'New appointment request from client.';
                            $apptId = (int)$conn->insert_id;
                            $n = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at, type, related_id, related_type, sender_id) VALUES (?, 'lawyer', ?, 0, NOW(), 'appointment', ?, 'appointment', ?)");
                            if ($n) { $n->bind_param('isii', $lawyer_id, $msg2, $apptId, $client_id); $n->execute(); }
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
    if (!empty($_SESSION['booking_success'])) { header("Location: client_dashboard.php"); exit; }
    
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
  <style>
    :root {
      --primary: #7c3aed;
      --primary-hover: #6d28d9;
      --secondary: #94a3b8;
      --success: #22c55e;
      --danger: #ef4444;
      --warning: #f59e0b;
      --info: #0ea5e9;
      --dark-bg: #0f172a;
      --dark-card: #1e293b;
      --dark-border: #334155;
      --text-primary: #f1f5f9;
      --text-secondary: #94a3b8;
      --sidebar-width: 240px;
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
      margin: 0;
    }
    
    .dashboard-wrapper {
      display: flex;
      min-height: 100vh;
    }
    
    /* Sidebar Styles */
    .sidebar {
      width: 240px;
      background-color: #1e293b;
      padding: 2rem 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      border-right: 1px solid #2a3857;
    }
    
    .sidebar .nav-link {
      display: flex;
      align-items: center;
      color: #94a3b8;
      padding: 0.75rem 1.5rem;
      margin-bottom: 0.5rem;
      border-radius: 8px;
      transition: all 0.3s;
      width: 85%;
    }
    
    .sidebar .nav-link:hover {
      background-color: rgba(57, 73, 171, 0.1);
      color: #fff;
    }
    
    .sidebar .nav-link.active {
      background-color: #3949ab;
      color: #fff;
    }
    
    .sidebar .nav-link i {
      margin-right: 0.75rem;
      width: 20px;
      text-align: center;
    }
    
    /* Main Content */
    .main-content {
      flex: 1;
      padding: 2rem;
    }
    
    .page-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
    }
    
    .page-title {
      font-size: 1.75rem;
      font-weight: 700;
    }
    
    /* Overview Cards */
    .overview-card {
      background-color: #1e293b;
      border-radius: 16px;
      padding: 1.5rem;
      height: 100%;
    }
    
    .overview-card .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
      background: transparent;
      border: none;
      padding: 0;
    }
    
    .overview-card .card-title {
      font-size: 1.25rem;
      font-weight: 600;
      color: white;
    }
    
    .overview-card .card-icon {
      width: 40px;
      height: 40px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
    }
    
    .overview-card .value {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }
    
    .overview-card .label {
      color: var(--text-secondary);
      font-size: 0.9rem;
    }
    
    /* Case Cards */
    .case-card {
      background-color: #1e293b;
      border-radius: 16px;
      padding: 1.5rem;
      margin-bottom: 1rem;
      border-left: 3px solid #22c55e;
      position: relative;
    }
    
    .case-card .case-number {
      color: #6366f1;
      font-size: 1.25rem;
      font-weight: 700;
      margin-bottom: 1rem;
    }
    
    .case-card .badge-claimed {
      position: absolute;
      top: 1.5rem;
      right: 1.5rem;
      background-color: #22c55e;
      color: white;
      padding: 0.25rem 0.75rem;
      border-radius: 20px;
      font-size: 0.8rem;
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
      text-decoration: none;
    }
    
    .client-name:hover {
      color: var(--primary);
    }
    
    .client-name.dropdown-toggle::after {
      margin-left: 8px;
      font-size: 0.8em;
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
    .status-on_hold, .status-on-hold {
      background-color: rgba(245, 158, 11, 0.2);
      color: var(--warning);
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
    }
    .notification-item:hover {
      background-color: rgba(30, 41, 59, 0.5);
    }
    .notification-item.unread {
      background-color: rgba(124, 58, 237, 0.1);
    }
    .notification-time {
      font-size: 0.75rem;
      color: var(--text-secondary);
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
    
    /* Enhanced Search Form */
    .search-box {
      background: var(--dark-card);
      border-radius: var(--border-radius);
      padding: 1.5rem;
      border: 1px solid var(--dark-border);
      margin-bottom: 2rem;
      box-shadow: var(--box-shadow);
      position: relative;
    }
    
    .search-box .form-label {
      color: var(--text-primary);
      font-weight: 500;
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
    }
    
    .search-box .form-label i {
      color: var(--primary);
    }
    
    .search-box .form-control {
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid var(--dark-border);
      color: var(--text-primary);
      transition: all 0.3s ease;
    }
    
    .search-box .form-control:focus {
      background: rgba(255, 255, 255, 0.08);
      border-color: var(--primary);
      box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
      transform: translateY(-1px);
    }
    
    .search-box .form-text {
      color: var(--text-secondary);
      font-size: 0.8rem;
      margin-top: 0.25rem;
    }
    
    /* Search Results Highlighting */
    .lawyer-card mark {
      border-radius: 3px;
      padding: 1px 3px;
    }
    
    .lawyer-card .bg-warning {
      background-color: rgba(255, 193, 7, 0.3) !important;
    }
    
    .lawyer-card .bg-info {
      background-color: rgba(13, 202, 240, 0.3) !important;
    }
    
    /* Search Results Count Badge */
    .badge {
      font-size: 0.75rem;
      padding: 0.35em 0.65em;
    }
    
    /* Loading State for Search */
    .search-box.loading .form-control {
      background-image: url("data:image/svg+xml,%3csvg width='20' height='20' viewBox='0 0 20 20' xmlns='http://www.w3.org/2000/svg'%3e%3cpath fill='%23666' d='M10 3.5a6.5 6.5 0 100 13 6.5 6.5 0 000-13zm0-1.5a8 8 0 110 16 8 8 0 010-16z' fill-rule='evenodd'/%3e%3cpath fill='%23666' d='M8 5v6l4.7 2.9.8-1.2L9 10V5z' fill-rule='evenodd'/%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 12px center;
      padding-right: 40px;
    }
    
    /* Search Suggestions */
    .search-suggestions {
      position: absolute;
      top: 100%;
      left: 1.5rem;
      right: 1.5rem;
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      border-top: none;
      border-radius: 0 0 var(--border-radius) var(--border-radius);
      box-shadow: var(--box-shadow);
      z-index: 1000;
      max-height: 200px;
      overflow-y: auto;
      display: none;
    }
    
    .search-suggestion {
      padding: 10px 15px;
      cursor: pointer;
      transition: background-color 0.2s;
      border-bottom: 1px solid var(--dark-border);
      color: var(--text-primary);
    }
    
    .search-suggestion:hover {
      background-color: rgba(124, 58, 237, 0.1);
    }
    
    .search-suggestion:last-child {
      border-bottom: none;
    }
    
    /* Enhanced Lawyer Cards */
    .lawyer-card {
      height: 100%;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border: 1px solid var(--dark-border);
      background: var(--dark-card);
      border-radius: var(--border-radius);
    }
    
    .lawyer-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(124, 58, 237, 0.15);
    }
    
    .lawyer-image {
      width: 100%;
      height: 200px;
      object-fit: cover;
      border-radius: var(--border-radius) var(--border-radius) 0 0;
    }
    
    .lawyer-card .card-body {
      padding: 1.5rem;
    }
    
    .lawyer-card h5 {
      color: var(--primary);
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    
    .rating-stars {
      color: #fbbf24;
      margin-bottom: 1rem;
    }
    
    .rating-stars i {
      margin-right: 2px;
    }
    
    /* District and Court Info Styling */
    .lawyer-card .fas.fa-map-marker-alt {
      color: var(--primary);
    }
    
    .lawyer-card .fas.fa-gavel {
      color: var(--secondary);
    }
    
    /* Responsive improvements */
    @media (max-width: 768px) {
      .search-box .col-md-5,
      .search-box .col-md-4,
      .search-box .col-md-3 {
        margin-bottom: 1rem;
      }
      
      .lawyer-card {
        margin-bottom: 1rem;
      }
    }
    /* List group */
    .list-group-item {
      background: var(--dark-card);
      border: 1px solid var(--dark-border);
      color: var(--text-primary);
    }
    /* Responsive */
    @media (max-width: 768px) {
      .navbar-brand {
        font-size: 1.2rem;
      }
      
      .user-welcome {
        flex-direction: column;
        gap: 8px;
        text-align: center;
      }
      
      .card-body {
        padding: 16px;
      }
      
      .appointment-item {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
      }
      
      .notification-dropdown {
        width: 300px;
        right: 0;
        left: auto;
      }
    }
  </style>
</head>
<body>
  <!-- Navigation -->
  <nav class="navbar navbar-expand-lg">
    <div class="container">
      <a class="navbar-brand" href="#">
        <i class="fas fa-scale-balanced me-2"></i>MyCourtConnect
      </a>
      
      <div class="user-welcome ms-auto">
        <div class="d-flex align-items-center gap-3">
          <div class="user-avatar">
            <?= strtoupper(substr(getClientInfo($conn, $client_id)['full_name'] ?? 'C', 0, 1)) ?>
          </div>
          <div class="dropdown">
            <div class="welcome-text">Welcome back</div>
            <div class="client-name dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false" style="cursor: pointer;">
              <?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
              <li><a class="dropdown-item" href="edit_client_profile.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
          </div>
        </div>
      </div>
      <div class="ms-3 d-flex align-items-center gap-2">
        <!-- Notification Bell - Fixed implementation -->
        <div class="dropdown">
          <div class="notification-bell dropdown-toggle" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fas fa-bell"></i>
            <?php if ($unreadCount > 0): ?>
              <div class="notification-dot" id="notification-dot"></div>
            <?php endif; ?>
          </div>
          
          <div class="dropdown-menu notification-dropdown dropdown-menu-end p-0" aria-labelledby="notificationDropdown">
            <div class="card">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Notifications</h6>
                <?php if ($unreadCount > 0): ?>
                  <a href="?mark_read=all" class="btn btn-sm btn-outline-primary">Mark all read</a>
                <?php endif; ?>
              </div>
              <div class="card-body p-0">
                <?php if (!empty($notifications)): ?>
                  <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?= (isset($notification['is_read']) && $notification['is_read'] == 0) ? 'unread' : '' ?>">
                      <div class="d-flex justify-content-between">
                        <strong><?= htmlspecialchars($notification['message']) ?></strong>
                        <span class="notification-time">
                          <?= date('M j, g:i a', strtotime($notification['created_at'])) ?>
                        </span>
                      </div>
                      <?php if (isset($notification['lawyer_name'])): ?>
                        <div class="text-muted small">From: <?= htmlspecialchars($notification['lawyer_name']) ?></div>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <div class="text-center py-4">
                    <i class="fas fa-bell-slash text-muted fa-2x mb-2"></i>
                    <p class="text-muted mb-0">No notifications</p>
                  </div>
                <?php endif; ?>
              </div>
            </div>re
          </div>
        </div>
        
        <a href="index.php" class="btn btn-outline-primary btn-sm">
          <i class="fas fa-arrow-left me-1"></i>Back
        </a>
      </div>
    </div>
  </nav>
  <!-- Main Content -->
  <div class="dashboard-wrapper d-flex" style="min-height:100vh;background:#10172a;">
    <!-- Sidebar -->
    <aside class="sidebar d-flex flex-column py-4 px-3" style="width:240px;background:#181f36;min-height:100vh;">
      <div class="d-flex align-items-center mb-4">
        <div class="user-avatar me-3" style="width:48px;height:48px;border-radius:50%;background:#6366f1;color:#fff;font-size:1.5rem;display:flex;align-items:center;justify-content:center;">
          <?= strtoupper(substr(getClientInfo($conn, $client_id)['full_name'] ?? 'C', 0, 1)) ?>
        </div>
        <div>
          <div class="text-white fw-bold"><?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?></div>
          <div class="text-muted small">Client</div>
        </div>
      </div>
      
      <nav class="nav flex-column w-100">
        <a href="client_dashboard.php" class="nav-link active mb-2 d-flex align-items-center" style="color:#fff;background:#6366f1;border-radius:8px;padding:12px 16px;">
          <i class="fas fa-home me-3"></i>
          <span>Dashboard</span>
        </a>
        <a href="edit_client_profile.php" class="nav-link mb-2 d-flex align-items-center text-secondary" style="padding:12px 16px;">
          <i class="fas fa-user-edit me-3"></i>
          <span>Edit Profile</span>
        </a>
        <a href="#appointments" class="nav-link mb-2 d-flex align-items-center text-secondary" style="padding:12px 16px;">
          <i class="fas fa-calendar-alt me-3"></i>
          <span>Appointments</span>
        </a>
        <a href="#reports" class="nav-link mb-2 d-flex align-items-center text-secondary" style="padding:12px 16px;">
          <i class="fas fa-chart-line me-3"></i>
          <span>Reports</span>
        </a>
      </nav>
      
      <div class="mt-auto">
        <a href="logout.php" class="nav-link text-secondary d-flex align-items-center" style="padding:12px 16px;">
          <i class="fas fa-sign-out-alt me-3"></i>
          <span>Logout</span>
        </a>
      </div>
    </aside>
        <!-- Main Content -->
        <main class="flex-grow-1 px-4 py-4">
          <?php if (!empty($msg)): $msgShown = true; $isOk = (strpos($msg, "✅") === 0 || strpos($msg, "❌") === 0); ?>
          <div id="flash-msg" class="alert alert-<?= $isOk ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php endif; ?>
          <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h2 text-white mb-0">Dashboard Overview</h1>
            <div class="d-flex align-items-center">
              <?php if ($unreadCount > 0): ?>
              <div class="position-relative me-3">
                <div class="notification-bell" style="width:40px;height:40px;border-radius:50%;background:rgba(99,102,241,0.1);display:flex;align-items:center;justify-content:center;">
                  <i class="fas fa-bell text-primary"></i>
                  <span class="position-absolute top-0 end-0 badge rounded-pill bg-danger" style="font-size:0.7rem;">
                    <?= $unreadCount ?>
                  </span>
                </div>
              </div>
              <?php endif; ?>
              <div class="dropdown">
                <div class="d-flex align-items-center" style="cursor:pointer;" data-bs-toggle="dropdown">
                  <div class="user-avatar me-2" style="width:40px;height:40px;border-radius:50%;background:#6366f1;color:#fff;font-size:1.2rem;display:flex;align-items:center;justify-content:center;">
                    <?= strtoupper(substr(getClientInfo($conn, $client_id)['full_name'] ?? 'C', 0, 1)) ?>
                  </div>
                  <div class="me-2">
                    <div class="text-white small"><?= htmlspecialchars(getClientInfo($conn, $client_id)['full_name'] ?? 'Client') ?></div>
                    <div class="text-muted small">Client</div>
                  </div>
                  <i class="fas fa-chevron-down text-muted small"></i>
                </div>
                <ul class="dropdown-menu dropdown-menu-end" style="background:#1e293b;border-color:#334155;">
                  <li><a class="dropdown-item text-white" href="edit_client_profile.php"><i class="fas fa-user-edit me-2"></i>Edit Profile</a></li>
                  <li><hr class="dropdown-divider" style="border-color:#334155;"></li>
                  <li><a class="dropdown-item text-white" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
              </div>
            </div>
          </div>
          
          <!-- Overview Cards -->
          <div class="row g-4 mb-4">
            <!-- My Cases Card -->
            <div class="col-md-6">
              <div class="card h-100" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
                <div class="card-body d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                      <div style="width:48px;height:48px;border-radius:12px;background:rgba(99,102,241,0.1);display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-briefcase fs-4 text-primary"></i>
                      </div>
                      <div class="ms-3">
                        <h6 class="text-white mb-1">My Cases</h6>
                        <div class="text-muted small">Active legal cases</div>
                      </div>
                    </div>
                    <?php
                      $totalCases = count(getClientCases($conn, $client_id));
                    ?>
                    <div class="h3 text-white mb-0"><?= $totalCases ?></div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- My Rating Card -->
            <div class="col-md-6">
              <div class="card h-100" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
                <div class="card-body d-flex flex-column">
                  <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center">
                      <div style="width:48px;height:48px;border-radius:12px;background:rgba(99,102,241,0.1);display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-star fs-4 text-primary"></i>
                      </div>
                      <div class="ms-3">
                        <h6 class="text-white mb-1">Rating</h6>
                        <div class="text-muted small">Based on lawyer reviews</div>
                      </div>
                    </div>
                    <div class="h3 text-white mb-0">0/5</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <!-- My Cases Section -->
          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div class="d-flex align-items-center">
                <i class="fas fa-briefcase fs-4 me-3 text-primary"></i>
                <div>
                  <h3 class="h4 text-white mb-1">My Cases</h3>
                  <div class="text-muted small">Cases you're involved in (view-only)</div>
                </div>
              </div>
              <div class="badge bg-primary"><?= count(getClientCases($conn, $client_id)) ?> cases</div>
            </div>
            
            <div class="row g-4">
              <?php foreach (getClientCases($conn, $client_id) as $case): ?>
              <div class="col-md-6">
                <div class="card h-100" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                      <h5 class="text-primary mb-0">Case #<?= htmlspecialchars($case['case_no']) ?></h5>
                      <span class="badge" style="background:rgba(99,102,241,0.1);color:#6366f1;font-weight:500;">
                        <?= htmlspecialchars($case['status'] ?? 'Active') ?>
                      </span>
                    </div>
                    
                    <div class="mb-3">
                      <div class="mb-2">
                        <div class="text-muted small mb-1">Type</div>
                        <div class="text-white"><?= htmlspecialchars($case['case_type'] ?? 'Not specified') ?></div>
                      </div>
                      <div class="mb-2">
                        <div class="text-muted small mb-1">Plaintiff</div>
                        <div class="text-white"><?= htmlspecialchars($case['plaintiff']) ?></div>
                      </div>
                      <div>
                        <div class="text-muted small mb-1">Defendant</div>
                        <div class="text-white"><?= htmlspecialchars($case['defendant']) ?></div>
                      </div>
                    </div>
                    
                    <?php if (!empty($case['next_hearing'])): ?>
                    <div class="mt-3 pt-3 border-top" style="border-color:#334155!important;">
                      <div class="d-flex align-items-center text-warning">
                        <i class="fas fa-calendar-alt me-2"></i>
                        <div class="small">Next Hearing: <?= htmlspecialchars($case['next_hearing']) ?></div>
                      </div>
                    </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
              
              <?php if (empty(getClientCases($conn, $client_id))): ?>
              <div class="col-12">
                <div class="card" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
                  <div class="card-body text-center py-5">
                    <div style="width:64px;height:64px;border-radius:32px;background:rgba(99,102,241,0.1);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
                      <i class="fas fa-folder-open fs-4 text-primary"></i>
                    </div>
                    <h5 class="text-white mb-2">No Cases Yet</h5>
                    <p class="text-muted mb-0">When you get involved in legal cases, they'll appear here.</p>
                  </div>
                </div>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <!-- Search Lawyers Section -->
          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
              <div class="d-flex align-items-center">
                <i class="fas fa-search fs-4 me-3 text-primary"></i>
                <div>
                  <h3 class="h4 text-white mb-1">Find a Lawyer</h3>
                  <div class="text-muted small">Search for lawyers by name or district</div>
                </div>
              </div>
            </div>
            
            <!-- Search Form -->
            <div class="card mb-4" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
              <div class="card-body">
                <form method="get" class="row g-3">
                  <div class="col-md-5">
                    <label class="form-label text-white">
                      <i class="fas fa-user me-2"></i>Search by Name
                    </label>
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           style="background:rgba(30,41,59,0.5);border-color:#334155;color:#fff;" 
                           placeholder="Enter lawyer's name..."
                           value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                  </div>
                  
                  <div class="col-md-5">
                    <label class="form-label text-white">
                      <i class="fas fa-map-marker-alt me-2"></i>Search by District
                    </label>
                    <input type="text" 
                           name="district" 
                           class="form-control" 
                           style="background:rgba(30,41,59,0.5);border-color:#334155;color:#fff;" 
                           placeholder="Enter district..."
                           value="<?= htmlspecialchars($_GET['district'] ?? '') ?>">
                  </div>
                  
                  <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                      <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Search
                      </button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
            
            <!-- Search Results -->
            <?php
            $search = trim($_GET['search'] ?? '');
            $district = trim($_GET['district'] ?? '');
            $lawyers = getLawyers($conn, $search, $district);
            ?>
            
            <?php if (!empty($search) || !empty($district)): ?>
            <div class="alert" style="background:rgba(99,102,241,0.1);border:1px solid #6366f1;color:#6366f1;border-radius:12px;">
              <div class="d-flex align-items-center">
                <i class="fas fa-info-circle me-2"></i>
                <div>
                  <strong>Search Results:</strong>
                  Found <?= count($lawyers) ?> lawyer<?= count($lawyers) !== 1 ? 's' : '' ?>
                  <?php if (!empty($search) && !empty($district)): ?>
                    matching "<?= htmlspecialchars($search) ?>" in <?= htmlspecialchars($district) ?> district
                  <?php elseif (!empty($search)): ?>
                    matching "<?= htmlspecialchars($search) ?>"
                  <?php else: ?>
                    in <?= htmlspecialchars($district) ?> district
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php endif; ?>
            
            <div class="row g-4">
              <?php if (!empty($lawyers)): ?>
                <?php foreach ($lawyers as $lawyer): ?>
                <div class="col-md-6">
                  <div class="card h-100" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
                    <div class="card-body">
                      <div class="d-flex justify-content-between align-items-start mb-3">
                        <h5 class="text-white mb-1"><?= htmlspecialchars($lawyer['full_name']) ?></h5>
                        <?php
                        $rating = getRatingSummary($conn, (int)$lawyer['id']);
                        if ($rating['total'] > 0):
                        ?>
                        <div class="badge bg-warning"><?= $rating['avg'] ?>/5 ⭐</div>
                        <?php endif; ?>
                      </div>
                      
                      <div class="mb-3 text-muted small">
                        <?php if (!empty($lawyer['practice_type'])): ?>
                        <div class="mb-2">
                          <i class="fas fa-gavel me-2"></i><?= htmlspecialchars($lawyer['practice_type']) ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($lawyer['geographical_jurisdictions'])): ?>
                        <div class="mb-2">
                          <i class="fas fa-map-marker-alt me-2"></i><?= htmlspecialchars($lawyer['geographical_jurisdictions']) ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($lawyer['primary_courts'])): ?>
                        <div>
                          <i class="fas fa-building me-2"></i><?= htmlspecialchars($lawyer['primary_courts']) ?>
                        </div>
                        <?php endif; ?>
                      </div>
                      
                      <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#bookLawyer<?= $lawyer['id'] ?>">
                          <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                        </button>
                        <a href="chat_page.php?to=<?= (int)$lawyer['id'] ?>" class="btn btn-outline-secondary btn-sm">
                          <i class="fas fa-comments me-2"></i>Chat
                        </a>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Booking Modal -->
                  <div class="modal fade" id="bookLawyer<?= $lawyer['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                      <div class="modal-content" style="background:#1e293b;border-color:#334155;">
                        <div class="modal-header border-bottom" style="border-color:#334155!important;">
                          <h5 class="modal-title text-white">Book Appointment</h5>
                          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                          <form method="post">
                            <input type="hidden" name="lawyer_id" value="<?= (int)$lawyer['id'] ?>">
                            
                            <div class="mb-3">
                              <label class="form-label text-white">Select Date</label>
                              <input type="date" name="book_date" class="form-control" required
                                     style="background:rgba(30,41,59,0.5);border-color:#334155;color:#fff;"
                                     min="<?= date('Y-m-d') ?>">
                            </div>
                            
                            <div class="mb-3">
                              <label class="form-label text-white">Select Time</label>
                              <input type="time" name="book_time" class="form-control" required
                                     style="background:rgba(30,41,59,0.5);border-color:#334155;color:#fff;">
                            </div>
                            
                            <div class="d-grid">
                              <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calendar-check me-2"></i>Confirm Booking
                              </button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="col-12">
                  <div class="card" style="background:#1e293b;border:1px solid #334155;border-radius:16px;">
                    <div class="card-body text-center py-5">
                      <div style="width:64px;height:64px;border-radius:32px;background:rgba(99,102,241,0.1);display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
                        <i class="fas fa-search fs-4 text-primary"></i>
                      </div>
                      <h5 class="text-white mb-2">No Lawyers Found</h5>
                      <p class="text-muted mb-0">Try adjusting your search criteria or clear the filters to see all available lawyers.</p>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        
        <!-- Messages -->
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
        
        <div class="row g-4 mb-4">
          <!-- Appointments This Month -->
          <div class="col-md-6 col-lg-4">
            <div class="card stat-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="stat-icon bg-primary">
                    <i class="fas fa-calendar-check"></i>
                  </div>
                  <div class="ms-3">
                    <div class="stat-number"><?= $appointments_this_month ?></div>
                    <div class="stat-label">This Month</div>
                    <div class="stat-title">Appointments</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Total Appointments -->
          <div class="col-md-6 col-lg-4">
            <div class="card stat-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="stat-icon bg-success">
                    <i class="fas fa-calendar"></i>
                  </div>
                  <div class="ms-3">
                    <div class="stat-number"><?= $total_appointments ?></div>
                    <div class="stat-label">Total</div>
                    <div class="stat-title">Appointments</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Pending Appointments -->
          <div class="col-md-6 col-lg-4">
            <div class="card stat-card">
              <div class="card-body">
                <div class="d-flex align-items-center">
                  <div class="stat-icon bg-warning">
                    <i class="fas fa-clock"></i>
                  </div>
                  <div class="ms-3">
                    <div class="stat-number"><?= $pending_appointments ?></div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-title">Appointments</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Recent Appointments -->
        <div class="card mb-4" id="appointments">
          <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Recent Appointments</h5>
          </div>
          <div class="card-body">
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
                    LIMIT 5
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
              <div class="row">
                <?php foreach ($recentAppointments as $appointment): ?>
                  <div class="col-md-6 mb-3">
                    <div class="appointment-card">
                      <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="appointment-lawyer">
                          <h6 class="mb-1"><?= htmlspecialchars($appointment['lawyer_name'] ?? 'Lawyer #' . $appointment['lawyer_id']) ?></h6>
                          <?php if (!empty($appointment['lawyer_email'])): ?>
                            <small class="text-muted"><?= htmlspecialchars($appointment['lawyer_email']) ?></small>
                          <?php endif; ?>
                        </div>
                        <span class="status-badge status-<?= htmlspecialchars($appointment['status']) ?>">
                          <?= htmlspecialchars(ucfirst($appointment['status'])) ?>
                        </span>
                      </div>
                      <div class="appointment-details">
                        <div class="d-flex align-items-center text-muted">
                          <i class="fas fa-calendar me-2"></i>
                          <span><?= date('M j, Y', strtotime($appointment['date'])) ?></span>
                          <i class="fas fa-clock ms-3 me-2"></i>
                          <span><?= date('g:i A', strtotime($appointment['time'])) ?></span>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="text-center py-4">
                <i class="fas fa-calendar-times text-muted fa-3x mb-3"></i>
                <h5 class="text-muted">No Appointments Yet</h5>
                <p class="text-muted">Book your first appointment with a lawyer below.</p>
              </div>
            <?php endif; ?>
          </div>
        </div>
        
        <!-- Messages -->
        <?php if (!empty($msg) && empty($msgShown)): ?>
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
            <div class="col-md-5">
              <label for="search" class="form-label">
                <i class="fas fa-search me-2"></i>Search by Name, Specialty, or Court
              </label>
              <input type="text" 
                     id="search" 
                     name="search" 
                     class="form-control" 
                     placeholder="e.g., John Doe, Criminal Law, Supreme Court..." 
                     value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                     autocomplete="off">
              <div class="form-text">Search by lawyer name, practice area, email, or courts they practice in</div>
            </div>
            <div class="col-md-4">
              <label for="district" class="form-label">
                <i class="fas fa-map-marker-alt me-2"></i>Filter by District
              </label>
              <input type="text" 
                     id="district" 
                     name="district" 
                     class="form-control" 
                     placeholder="e.g., Colombo, Kandy, Galle..." 
                     value="<?= htmlspecialchars($_GET['district'] ?? '') ?>"
                     autocomplete="off">
              <div class="form-text">Enter the district or jurisdiction you need</div>
            </div>
            <div class="col-md-3">
              <label class="form-label">&nbsp;</label>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                  <i class="fas fa-search me-2"></i>Search Lawyers
                </button>
                <?php if (!empty($_GET['search']) || !empty($_GET['district'])): ?>
                <a href="javascript:void(0)" onclick="clearSearch()" class="btn btn-outline-secondary" title="Clear all filters">
                  <i class="fas fa-times"></i>
                </a>
                <?php endif; ?>
              </div>
            </div>
            <!-- Search Results Summary -->
            <?php if (!empty($search) || !empty($district)): ?>
            <div class="col-12">
              <div class="alert alert-info mb-0">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Search Results:</strong>
                <?php if (!empty($search) && !empty($district)): ?>
                  Showing lawyers matching "<?= htmlspecialchars($search) ?>" in "<?= htmlspecialchars($district) ?>" district
                <?php elseif (!empty($search)): ?>
                  Showing lawyers matching "<?= htmlspecialchars($search) ?>"
                <?php else: ?>
                  Showing lawyers in "<?= htmlspecialchars($district) ?>" district
                <?php endif; ?>
                <span class="ms-2">
                  <a href="?" class="text-decoration-none">
                    <i class="fas fa-times-circle me-1"></i>Clear filters
                  </a>
                </span>
              </div>
            </div>
            <?php endif; ?>
          </form>
        </div>
        <!-- Lawyers Grid -->
        <?php
          $search = trim($_GET['search'] ?? '');
          $district = trim($_GET['district'] ?? '');
          $lawyers = getLawyers($conn, $search, $district);
          $lawyerCount = count($lawyers);
        ?>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h4 class="mb-0">
            <i class="fas fa-users me-2"></i>Available Lawyers
            <span class="badge bg-primary ms-2"><?= $lawyerCount ?> found</span>
          </h4>
          
          <?php if (!empty($search) || !empty($district)): ?>
          <div class="text-muted">
            <small>
              <i class="fas fa-filter me-1"></i>
              Filtered results 
              <?php if ($lawyerCount == 1): ?>
                (1 lawyer matches your criteria)
              <?php else: ?>
                (<?= $lawyerCount ?> lawyers match your criteria)
              <?php endif; ?>
            </small>
          </div>
          <?php endif; ?>
        </div>
        
        <div class="row g-4">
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
                    
                    <!-- District/Jurisdiction Info -->
                    <?php if (!empty($lawyer['geographical_jurisdictions'])): ?>
                      <p class="mb-2">
                        <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                        <small class="text-muted">Districts: <?= htmlspecialchars($lawyer['geographical_jurisdictions']) ?></small>
                      </p>
                    <?php endif; ?>
                    
                    <!-- Courts Info -->
                    <?php if (!empty($lawyer['primary_courts'])): ?>
                      <p class="mb-2">
                        <i class="fas fa-gavel me-2 text-secondary"></i>
                        <small class="text-muted">Courts: <?= htmlspecialchars($lawyer['primary_courts']) ?></small>
                      </p>
                    <?php endif; ?>
                    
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
                          <input type="date" name="book_date" class="form-control" required>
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
              <div class="card">
                <div class="card-body text-center py-5">
                  <i class="fas fa-search fa-3x text-muted mb-3"></i>
                  <h5 class="text-muted mb-3">No Lawyers Found</h5>
                  
                  <?php if (!empty($search) || !empty($district)): ?>
                    <p class="text-muted mb-4">
                      No lawyers match your search criteria. Try adjusting your search terms or clearing the filters.
                    </p>
                    
                    <div class="row justify-content-center">
                      <div class="col-md-6">
                        <h6 class="text-muted mb-3">Search suggestions:</h6>
                        <ul class="list-unstyled text-start">
                          <li class="mb-2">
                            <i class="fas fa-lightbulb text-warning me-2"></i>
                            Try searching with different spelling or shorter terms
                          </li>
                          <li class="mb-2">
                            <i class="fas fa-map-marker-alt text-info me-2"></i>
                            Check if the district name is spelled correctly
                          </li>
                          <li class="mb-2">
                            <i class="fas fa-gavel text-secondary me-2"></i>
                            Search by practice area (e.g., "Criminal", "Civil", "Family")
                          </li>
                          <li class="mb-2">
                            <i class="fas fa-building text-primary me-2"></i>
                            Try searching by court type (e.g., "Supreme Court", "High Court")
                          </li>
                        </ul>
                      </div>
                    </div>
                    
                    <div class="mt-4">
                      <a href="?" class="btn btn-outline-primary me-2">
                        <i class="fas fa-times me-2"></i>Clear All Filters
                      </a>
                      <a href="#" onclick="document.getElementById('search').value=''; document.querySelector('form').submit();" class="btn btn-outline-secondary">
                        <i class="fas fa-list me-2"></i>Show All Lawyers
                      </a>
                    </div>
                  <?php else: ?>
                    <p class="text-muted mb-4">
                      No lawyers are currently registered and approved in our system.
                    </p>
                    <div class="alert alert-info">
                      <i class="fas fa-info-circle me-2"></i>
                      <strong>What can you do?</strong><br>
                      Check back later as we're constantly onboarding new legal professionals to serve you better.
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </main>
    </div>
<!-- Footer -->
  <footer>
    <div class="container">
      <p class="mb-0">&copy; <?= date('Y') ?> MyCourtConnect. All rights reserved.</p>
    </div>
  </footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Mark notifications as read
function markNotificationsAsRead() {
    fetch('client_dashboard.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'mark_notifications_read=1&ajax=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the notification badge
            const badge = document.querySelector('.notification-dot');
            if (badge) {
                badge.remove();
            }
            
            // Update all notification items to remove 'unread' class
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            
            console.log('Notifications marked as read');
        }
    })
    .catch(error => {
        console.error('Error marking notifications as read:', error);
    });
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
    
    // Auto refresh notifications every 30 seconds
    setInterval(function() {
        // Simple implementation to check for new notifications
        // In a production environment, you'd use AJAX to fetch just notification data
        fetch(window.location.href + '&check_notifications=1', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.text())
        .then(html => {
            // Check if there are new notifications by comparing counts
            var parser = new DOMParser();
            var doc = parser.parseFromString(html, 'text/html');
            var newNotificationDot = doc.querySelector('.notification-dot');
            var currentNotificationDot = document.querySelector('.notification-dot');
            
            // If there's a new notification dot that we don't have, reload
            if (newNotificationDot && !currentNotificationDot) {
                location.reload();
            }
            
            // If we have a dot but the new page doesn't, also reload
            if (currentNotificationDot && !newNotificationDot) {
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error checking notifications:', error);
        });
    }, 30000);
});

// Clear search function for lawyer search
function clearSearch() {
    const form = document.querySelector('form[method="get"]');
    if (form) {
        // Clear the form inputs
        const searchInput = form.querySelector('input[name="search"]');
        const districtInput = form.querySelector('input[name="district"]');
        
        if (searchInput) searchInput.value = '';
        if (districtInput) districtInput.value = '';
        
        // Redirect to clear URL
        window.location.href = window.location.pathname;
    }
}

// Enhanced search functionality
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit search form with debouncing
    const searchInput = document.getElementById('search');
    const districtInput = document.getElementById('district');
    let searchTimeout;
    
    function performSearch() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            const form = document.querySelector('form[method="get"]');
            if (form && (searchInput.value.trim().length >= 2 || districtInput.value.trim().length >= 2 || 
                        (!searchInput.value.trim() && !districtInput.value.trim()))) {
                // Only auto-search if there are at least 2 characters or if clearing the search
                // form.submit(); // Uncomment this line to enable auto-search as you type
            }
        }, 500); // Wait 500ms after user stops typing
    }
    
    if (searchInput) {
        searchInput.addEventListener('input', performSearch);
        
        // Add search suggestions (you can customize these based on your data)
        searchInput.addEventListener('focus', function() {
            // You could add a dropdown with popular search terms here
        });
    }
    
    if (districtInput) {
        districtInput.addEventListener('input', performSearch);
        
        // Add district suggestions
        const commonDistricts = [
            'Colombo', 'Kandy', 'Galle', 'Matara', 'Hambantota', 'Jaffna', 'Kilinochchi', 
            'Anuradhapura', 'Polonnaruwa', 'Kurunegala', 'Puttalam', 'Kalutara', 
            'Ratnapura', 'Kegalle', 'Badulla', 'Monaragala', 'Trincomalee', 
            'Batticaloa', 'Ampara', 'Vavuniya', 'Mullativu', 'Mannar'
        ];
        
        districtInput.addEventListener('input', function() {
            // You could implement autocomplete here with the commonDistricts array
        });
    }
    
    // Highlight search terms in results
    function highlightSearchTerms() {
        const searchTerm = searchInput ? searchInput.value.trim() : '';
        const districtTerm = districtInput ? districtInput.value.trim() : '';
        
        if (searchTerm || districtTerm) {
            const lawyerCards = document.querySelectorAll('.lawyer-card');
            lawyerCards.forEach(function(card) {
                const cardBody = card.querySelector('.card-body');
                let content = cardBody.innerHTML;
                
                // Highlight search term
                if (searchTerm) {
                    const regex = new RegExp(`(${escapeRegExp(searchTerm)})`, 'gi');
                    content = content.replace(regex, '<mark class="bg-warning bg-opacity-50">$1</mark>');
                }
                
                // Highlight district term
                if (districtTerm) {
                    const regex = new RegExp(`(${escapeRegExp(districtTerm)})`, 'gi');
                    content = content.replace(regex, '<mark class="bg-info bg-opacity-50">$1</mark>');
                }
                
                cardBody.innerHTML = content;
            });
        }
    }
    
    // Utility function to escape special regex characters
    function escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }
    
    // Call highlight function after page loads
    highlightSearchTerms();
    
    // Add smooth scrolling to search results
    const searchForm = document.querySelector('form[method="get"]');
    if (searchForm) {
        searchForm.addEventListener('submit', function() {
            setTimeout(function() {
                const resultsSection = document.querySelector('.row.g-4');
                if (resultsSection) {
                    resultsSection.scrollIntoView({ behavior: 'smooth' });
                }
            }, 100);
        });
    }
});
</script>

</body>
</html>