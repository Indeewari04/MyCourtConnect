<?php
// clear_feedback.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    http_response_code(403);
    echo json_encode(['success'=>false,'msg'=>'Unauthorized']);
    exit;
}
$lawyer_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$mysqli = new mysqli('localhost','root','','mycourtconnect');
if ($mysqli->connect_errno) {
    echo json_encode(['success'=>false,'msg'=>'DB error']);
    exit;
}
if (isset($_POST['clear_all']) && $_POST['clear_all'] == '1') {
    // Clear all feedback for this lawyer
    $stmt = $mysqli->prepare("UPDATE ratings SET review='' WHERE lawyer_id=? AND review != ''");
    $stmt->bind_param('i', $lawyer_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        echo json_encode(['success'=>true]);
    } else {
        echo json_encode(['success'=>false,'msg'=>'No feedback to clear']);
    }
    $stmt->close();
    $mysqli->close();
    exit;
}
$date = isset($_POST['date']) ? $_POST['date'] : '';
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
if (!$lawyer_id || !$date || !$rating) {
    echo json_encode(['success'=>false,'msg'=>'Invalid input']);
    exit;
}
$stmt = $mysqli->prepare("UPDATE ratings SET review='' WHERE lawyer_id=? AND rating=? AND DATE(created_at)=? LIMIT 1");
$stmt->bind_param('iis', $lawyer_id, $rating, $date);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['success'=>false,'msg'=>'No feedback to clear']);
}
$stmt->close();
$mysqli->close();
