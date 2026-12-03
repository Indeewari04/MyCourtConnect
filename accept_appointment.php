<?php
// accept_appointment.php - lawyer accepts an appointment request
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/classes/Database.php";
require_once __DIR__ . "/classes/Appointment.php";

$db = new Database();
$conn = $db->getConnection();
$appointmentObj = new Appointment($conn);
$lawyer_id = (int)$_SESSION['user_id'];

if (isset($_GET['id'])) {
    $appointment_id = (int)$_GET['id'];

    if ($appointmentObj->updateStatus($appointment_id, 'Accepted', $lawyer_id)) {
        $details = $appointmentObj->getAppointmentDetails($appointment_id);
        if ($details) {
            $user_id   = $details['client_id'] ?? $details['student_id'];
            $user_role = $details['user_type'] === 'Client' ? 'client' : 'student';
            $msg = "Your appointment request has been accepted by the lawyer.";
            $n = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at, type, related_id, related_type) VALUES (?, ?, ?, 0, NOW(), 'appointment', ?, 'appointment')");
            if ($n) {
                $n->bind_param("issi", $user_id, $user_role, $msg, $appointment_id);
                $n->execute();
                $n->close();
            }
        }
        $_SESSION['success_message'] = "Appointment accepted.";
    } else {
        $_SESSION['error_message'] = "Failed to accept appointment.";
    }
}

header("Location: lawyer_dashboard.php");
exit;
