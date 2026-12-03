<?php
// notifications.php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    http_response_code(403);
    echo json_encode(['success'=>false,'msg'=>'Unauthorized']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

$mysqli = new mysqli('localhost','root','','mycourtconnect');
if ($mysqli->connect_errno) {
    echo json_encode(['success'=>false,'msg'=>'DB connection error']);
    exit;
}

// POST: mark notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Clear all
    if (isset($_POST['clear_all']) && $_POST['clear_all'] == '1') {
        $stmt = $mysqli->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_role=?");
        $stmt->bind_param('is', $user_id, $role);
        $stmt->execute();
        $stmt->close();
        $mysqli->close();
        echo json_encode(['success'=>true]);
        exit;
    }

    // Mark single notification as read
    if (isset($_POST['notification_id'])) {
        $nid = (int)$_POST['notification_id'];
        $stmt = $mysqli->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=? AND user_role=?");
        $stmt->bind_param('iis', $nid, $user_id, $role);
        $stmt->execute();
        $stmt->close();
        $mysqli->close();
        echo json_encode(['success'=>true]);
        exit;
    }

    echo json_encode(['success'=>false,'msg'=>'Invalid request']);
    $mysqli->close();
    exit;
}

// GET: fetch notifications
$stmt = $mysqli->prepare("
    SELECT id, message, type, related_id, created_at, is_read
    FROM notifications 
    WHERE user_id=? AND user_role=?
    ORDER BY created_at DESC
    LIMIT 30
");
$stmt->bind_param('is', $user_id, $role);
$stmt->execute();
$res = $stmt->get_result();
$notifications = [];
$has_unread = false;

while ($row = $res->fetch_assoc()) {
    $is_unread = ((int)$row['is_read'] === 0);
    if ($is_unread) $has_unread = true;

    $display_msg = $row['message'];
    switch($row['type'] ?? '') {
        case 'message':
            $display_msg = "New message from client.";
            break;
        case 'appointment':
            $display_msg = "New appointment request from client.";
            break;
        case 'feedback':
            $display_msg = "New rating/feedback from client.";
            break;
    }

    $notifications[] = [
        'id' => (int)$row['id'],
        'message' => $display_msg,
        'type' => $row['type'] ?? '',
        'related_id' => $row['related_id'] ?? null,
        'created_at' => $row['created_at'],
        'is_read' => (int)$row['is_read']
    ];
}

$stmt->close();
$mysqli->close();

echo json_encode([
    'success' => true,
    'notifications' => $notifications,
    'active' => $has_unread // true if there are unread notifications
]);
