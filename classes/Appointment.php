<?php
class Appointment {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Client books appointment
    public function bookAppointment($client_id, $lawyer_id, $date) {
        $stmt = $this->conn->prepare("INSERT INTO appointments (client_id, lawyer_id, date, status) VALUES (?, ?, ?, 'Pending')");
        $stmt->bind_param("iis", $client_id, $lawyer_id, $date);
        return $stmt->execute();
    }

    // Student books appointment
    public function bookStudentAppointment($student_id, $lawyer_id, $date, $time, $message = '') {
        $stmt = $this->conn->prepare("INSERT INTO appointments (student_id, lawyer_id, date, time, message, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("iisss", $student_id, $lawyer_id, $date, $time, $message);
        return $stmt->execute();
    }

    // Enhanced client booking with time and message
    public function bookClientAppointment($client_id, $lawyer_id, $date, $time, $message = '') {
        $stmt = $this->conn->prepare("INSERT INTO appointments (client_id, lawyer_id, date, time, message, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("iisss", $client_id, $lawyer_id, $date, $time, $message);
        return $stmt->execute();
    }

    // Get lawyer's appointments (both client and student)
    public function getAppointmentsByLawyer($lawyer_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                a.appointment_id, 
                a.date, 
                a.time, 
                a.message, 
                a.status, 
                a.client_id, 
                a.student_id,
                CASE 
                    WHEN a.client_id IS NOT NULL THEN uc.full_name
                    WHEN a.student_id IS NOT NULL THEN us.full_name
                END as full_name,
                CASE 
                    WHEN a.client_id IS NOT NULL THEN uc.email
                    WHEN a.student_id IS NOT NULL THEN us.email
                END as email,
                CASE 
                    WHEN a.client_id IS NOT NULL THEN 'Client'
                    WHEN a.student_id IS NOT NULL THEN 'Student'
                END as user_type
            FROM appointments a
            LEFT JOIN users uc ON a.client_id = uc.id AND uc.role = 'client'
            LEFT JOIN users us ON a.student_id = us.id AND us.role = 'student'
            WHERE a.lawyer_id = ?
            ORDER BY a.date DESC, a.time DESC
        ");
        $stmt->bind_param("i", $lawyer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get student's appointments
    public function getAppointmentsByStudent($student_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                a.appointment_id, 
                a.date, 
                a.time, 
                a.message, 
                a.status, 
                a.lawyer_id,
                u.full_name as lawyer_name,
                u.email as lawyer_email
            FROM appointments a
            JOIN users u ON a.lawyer_id = u.id AND u.role = 'lawyer'
            WHERE a.student_id = ?
            ORDER BY a.date DESC, a.time DESC
        ");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Update appointment status
    public function updateStatus($appointment_id, $status, $lawyer_id) {
        $stmt = $this->conn->prepare("UPDATE appointments SET status=? WHERE appointment_id=? AND lawyer_id=?");
        $stmt->bind_param("sii", $status, $appointment_id, $lawyer_id);
        return $stmt->execute();
    }

    // Get appointment details
    public function getAppointmentDetails($appointment_id) {
        $stmt = $this->conn->prepare("
            SELECT 
                a.*,
                CASE 
                    WHEN a.client_id IS NOT NULL THEN uc.full_name
                    WHEN a.student_id IS NOT NULL THEN us.full_name
                END as user_name,
                CASE 
                    WHEN a.client_id IS NOT NULL THEN uc.email
                    WHEN a.student_id IS NOT NULL THEN us.email
                END as user_email,
                CASE 
                    WHEN a.client_id IS NOT NULL THEN 'Client'
                    WHEN a.student_id IS NOT NULL THEN 'Student'
                END as user_type,
                ul.full_name as lawyer_name,
                ul.email as lawyer_email
            FROM appointments a
            LEFT JOIN users uc ON a.client_id = uc.id
            LEFT JOIN users us ON a.student_id = us.id
            JOIN users ul ON a.lawyer_id = ul.id
            WHERE a.appointment_id = ?
        ");
        $stmt->bind_param("i", $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
}
