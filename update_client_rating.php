<?php
// update_client_rating.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    http_response_code(403);
    echo json_encode(['success'=>false,'msg'=>'Unauthorized']);
    exit;
}
$lawyer_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$client_id = isset($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
if (!$lawyer_id || !$client_id || $rating < 1 || $rating > 5) {
    echo json_encode(['success'=>false,'msg'=>'Invalid input']);
    exit;
}
$mysqli = new mysqli('localhost','root','','mycourtconnect');
if ($mysqli->connect_errno) {
    echo json_encode(['success'=>false,'msg'=>'DB error']);
    exit;
}
$stmt = $mysqli->prepare("INSERT INTO ratings (lawyer_id, client_id, rating, review, created_at) VALUES (?, ?, ?, '', NOW()) ON DUPLICATE KEY UPDATE rating=?");
$stmt->bind_param('iiii', $lawyer_id, $client_id, $rating, $rating);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'msg'=>'No change']);
}
$stmt->close();
$mysqli->close();
