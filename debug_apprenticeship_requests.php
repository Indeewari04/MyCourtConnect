<?php
// Debug apprenticeship request approval/rejection
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "=== Apprenticeship Requests Debug ===\n";

// Show all apprenticeship requests with status
$result = $conn->query("SELECT ar.*, s.full_name as student_name, l.full_name as lawyer_name 
                        FROM apprenticeship_requests ar 
                        JOIN users s ON ar.student_id = s.id 
                        JOIN users l ON ar.lawyer_id = l.id 
                        ORDER BY ar.created_at DESC");

if ($result) {
    echo "All Apprenticeship Requests:\n";
    echo "ID | Student | Lawyer | Status | Created | Updated\n";
    echo "---|---------|--------|--------|---------|--------\n";
    
    while ($row = $result->fetch_assoc()) {
        echo "{$row['id']} | {$row['student_name']} | {$row['lawyer_name']} | {$row['status']} | {$row['created_at']} | {$row['updated_at']}\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

// Show pending requests for each lawyer
echo "\n=== Pending Requests by Lawyer ===\n";
$lawyer_result = $conn->query("SELECT id, full_name FROM users WHERE role = 'lawyer'");
if ($lawyer_result) {
    while ($lawyer = $lawyer_result->fetch_assoc()) {
        $pending_stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE lawyer_id = ? AND status = 'pending'");
        $pending_stmt->bind_param('i', $lawyer['id']);
        $pending_stmt->execute();
        $pending_result = $pending_stmt->get_result();
        $pending_count = $pending_result->fetch_assoc()['count'];
        $pending_stmt->close();
        
        echo "Lawyer: {$lawyer['full_name']} (ID: {$lawyer['id']}) - Pending: {$pending_count}\n";
    }
}

// Show recent notifications
echo "\n=== Recent Notifications ===\n";
$notifications = $conn->query("SELECT n.*, u.full_name FROM notifications n 
                               JOIN users u ON n.user_id = u.id 
                               WHERE n.user_role = 'student' AND n.created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
                               ORDER BY n.created_at DESC LIMIT 5");
if ($notifications) {
    while ($notif = $notifications->fetch_assoc()) {
        echo "{$notif['full_name']}: {$notif['message']} - {$notif['created_at']}\n";
    }
}
?>