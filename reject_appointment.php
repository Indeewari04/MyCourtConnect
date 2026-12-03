<?php
// reject_appointment.php - Handle appointment rejection
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

require_once "classes/Database.php";
require_once "classes/Appointment.php";

$db = new Database();
$conn = $db->getConnection();
$appointmentObj = new Appointment($conn);

$lawyer_id = $_SESSION['user_id'];

if (isset($_GET['id'])) {
    $appointment_id = (int)$_GET['id'];
    
    if ($appointmentObj->updateStatus($appointment_id, 'Rejected', $lawyer_id)) {
        // Get appointment details to notify the user
        $appointment_details = $appointmentObj->getAppointmentDetails($appointment_id);
        if ($appointment_details) {
            $user_id = $appointment_details['client_id'] ?? $appointment_details['student_id'];
            $user_role = $appointment_details['user_type'] === 'Client' ? 'client' : 'student';
            $msg = "Your appointment request has been rejected by the lawyer.";
            
            $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
            $notify_stmt->bind_param("iss", $user_id, $user_role, $msg);
            $notify_stmt->execute();
            $notify_stmt->close();
        }
        
        $_SESSION['success_message'] = "Appointment has been rejected.";
    } else {
        $_SESSION['error_message'] = "Failed to reject appointment.";
    }
}

header("Location: lawyer_dashboard.php");
exit;
?>