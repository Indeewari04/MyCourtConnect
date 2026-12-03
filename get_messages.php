<?php
session_start();
require_once __DIR__ . "/db.php";

header("Content-Type: application/json");

// check session
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    echo json_encode([]);
    exit;
}

$lawyer_user_id = intval($_GET['lawyer_id'] ?? 0);
$client_user_id = intval($_GET['client_id'] ?? 0);

if (!$lawyer_user_id || !$client_user_id) {
    echo json_encode([]);
    exit;
}

// Get the actual lawyer table ID from user ID
$stmt = $pdo->prepare("SELECT id FROM lawyers WHERE id = (SELECT id FROM users WHERE id = ? AND role = 'lawyer')");
$stmt->execute([$lawyer_user_id]);
$lawyer_result = $stmt->fetch();

// Get the actual client table ID from user ID  
$stmt = $pdo->prepare("SELECT id FROM clients WHERE id = (SELECT id FROM users WHERE id = ? AND role = 'client')");
$stmt->execute([$client_user_id]);
$client_result = $stmt->fetch();

if (!$lawyer_result || !$client_result) {
    echo json_encode([]);
    exit;
}

$lawyer_id = $lawyer_result['id'];
$client_id = $client_result['id'];

$stmt = $pdo->prepare("
    SELECT sender_role, sender_id, message, created_at
    FROM messages
    WHERE lawyer_id = ? AND client_id = ?
    ORDER BY created_at ASC
");
$stmt->execute([$lawyer_id, $client_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($messages);
