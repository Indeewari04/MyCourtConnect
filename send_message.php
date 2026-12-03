<?php
session_start();
require_once __DIR__ . "/db.php"; // your DB connection

header("Content-Type: application/json");

// check session
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    echo json_encode(["success" => false, "error" => "Unauthorized"]);
    exit;
}

$role = $_SESSION['role'];
$senderId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message   = trim($_POST['message'] ?? '');
    $lawyer_user_id = intval($_POST['lawyer_id'] ?? 0);
    $client_user_id = intval($_POST['client_id'] ?? 0);

    if ($message === "" || !$lawyer_user_id || !$client_user_id) {
        echo json_encode(["success" => false, "error" => "Missing fields"]);
        exit;
    }

    // Get the actual lawyer table ID from user ID
    $stmt = $pdo->prepare("SELECT id FROM lawyers WHERE id = (SELECT id FROM users WHERE id = ? AND role = 'lawyer')");
    $stmt->execute([$lawyer_user_id]);
    $lawyer_result = $stmt->fetch();
    
    if (!$lawyer_result) {
        echo json_encode(["success" => false, "error" => "Lawyer not found"]);
        exit;
    }
    $lawyer_id = $lawyer_result['id'];

    // Get the actual client table ID from user ID
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = (SELECT id FROM users WHERE id = ? AND role = 'client')");
    $stmt->execute([$client_user_id]);
    $client_result = $stmt->fetch();
    
    if (!$client_result) {
        echo json_encode(["success" => false, "error" => "Client not found"]);
        exit;
    }
    $client_id = $client_result['id'];

    // insert message
    try {
        $stmt = $pdo->prepare("
            INSERT INTO messages (lawyer_id, client_id, sender_role, sender_id, message, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $ok = $stmt->execute([$lawyer_id, $client_id, $role, $senderId, $message]);
    } catch (PDOException $e) {
        echo json_encode(["success" => false, "error" => "Database error: " . $e->getMessage()]);
        exit;
    }

    if ($ok) {
        // Notification logic
        if ($role === 'client') {
            // Notify lawyer of new message (use user ID, not lawyer table ID)
            $msg = 'New message from client.';
            $n = $pdo->prepare("INSERT INTO notifications (user_id, role, message, is_active, created_at) VALUES (?, 'lawyer', ?, 1, NOW())");
            $n->execute([$lawyer_user_id, $msg]);
        }
        echo json_encode(["success" => true]);
    } else {
        $errorInfo = $stmt->errorInfo();
        echo json_encode(["success" => false, "error" => "DB insert failed", "details" => $errorInfo]);
    }
} else {
    echo json_encode(["success" => false, "error" => "Invalid request"]);
}
