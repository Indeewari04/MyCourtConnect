<?php
// filepath: C:\xampp\htdocs\MyCourtConnect\classes\LawyerDashboardController.php

class LawyerDashboardController {
    private $conn;

    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
    }

    // ✅ Get Lawyer Info
    public function getLawyer($lawyerId) {
        $stmt = $this->conn->prepare("SELECT l.*, u.full_name, u.email FROM lawyers l 
                                     JOIN users u ON l.id = u.id AND u.role = 'lawyer'
                                     WHERE l.id = ?");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // ✅ Get Appointments
    public function getAppointments($lawyerId) {
        $stmt = $this->conn->prepare("
            SELECT a.*, u.full_name AS client_name
            FROM appointments a
            JOIN clients c ON a.client_id = c.id
            JOIN users u ON c.id = u.id AND u.role = 'client'
            WHERE a.lawyer_id = ?
            ORDER BY a.date DESC
        ");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ✅ Get Messages (fixed)
    public function getMessages($lawyerId) {
        $stmt = $this->conn->prepare("
            SELECT m.*, 
                   COALESCE(uc.full_name, ul.full_name) AS sender_name
            FROM messages m
            LEFT JOIN clients c ON m.sender_id = c.id AND m.sender_type = 'client'
            LEFT JOIN users uc ON c.id = uc.id AND uc.role = 'client'
            LEFT JOIN lawyers l ON m.sender_id = l.id AND m.sender_type = 'lawyer'
            LEFT JOIN users ul ON l.id = ul.id AND ul.role = 'lawyer'
            WHERE m.receiver_id = ?
            ORDER BY m.created_at DESC
        ");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ✅ Get Clients
    public function getClients($lawyerId) {
        $stmt = $this->conn->prepare("
            SELECT DISTINCT c.id, u.full_name, u.email
            FROM clients c
            JOIN users u ON c.id = u.id AND u.role = 'client'
            JOIN appointments a ON c.id = a.client_id
            WHERE a.lawyer_id = ?
        ");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ✅ Get Ratings
    public function getRatings($lawyerId) {
        $stmt = $this->conn->prepare("
            SELECT r.*
            FROM ratings r
            WHERE r.lawyer_id = ?
            ORDER BY r.id DESC
        ");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
