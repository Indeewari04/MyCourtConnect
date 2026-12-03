<?php
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();
$result = $conn->query('SELECT COUNT(*) as count FROM users WHERE role="student"');
$row = $result->fetch_assoc();
echo 'Students in database: ' . $row['count'] . PHP_EOL;
?>