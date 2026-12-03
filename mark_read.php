<?php
session_start();
require_once "classes.php";

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$senderId = isset($_GET['sender_id']) ? (int) $_GET['sender_id'] : 0;

if ($senderId > 0) {
    $conn = Database::getConnection();
    $stmt = $conn->prepare("UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=?");
    $stmt->bind_param("ii", $senderId, $userId);
    $stmt->execute();
}
