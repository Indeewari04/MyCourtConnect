<?php
session_start();
require_once "classes.php";

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo "Not authorized";
    exit;
}

$userId = (int) $_SESSION['user_id'];
$count = Chat::countUnread($userId);

header("Content-Type: application/json");
echo json_encode(['unread' => $count]);
