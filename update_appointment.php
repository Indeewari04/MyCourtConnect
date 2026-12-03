<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $appointment_id = intval($_GET['id']);
    $status = $_GET['status'];

    // Only allow Accepted / Rejected
    if (!in_array($status, ["Accepted", "Rejected"])) {
        header("Location: lawyer_dashboard.php");
        exit;
    }

    $stmt = $pdo->prepare("UPDATE appointments SET status=? WHERE appointment_id=?");
    $stmt->execute([$status, $appointment_id]);

    $_SESSION['flash'] = "Appointment updated successfully!";
}
header("Location: lawyer_dashboard.php");
exit;
