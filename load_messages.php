<?php
session_start();
require_once __DIR__ . '/classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

if (!isset($_SESSION['user_id']) || !isset($_GET['receiver_id'])) {
    exit;
}

$client_id = (int)$_SESSION['user_id'];
$lawyer_id = (int)$_GET['receiver_id'];

// Fetch messages between client and lawyer
$stmt = $conn->prepare("SELECT sender_id, message, sent_at FROM chat_messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY sent_at ASC");
$stmt->bind_param('iiii', $client_id, $lawyer_id, $lawyer_id, $client_id);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $isClient = ($row['sender_id'] == $client_id);
    $class = $isClient ? 'chat-right' : 'chat-left';
    echo '<div class="chat-msg ' . $class . '">' . htmlspecialchars($row['message']) . '<br><small>' . date('H:i', strtotime($row['sent_at'])) . '</small></div>';
}
$stmt->close();
