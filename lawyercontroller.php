<?php
// LawyerDashboardController.php

class LawyerDashboardController {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getLawyer($lawyerId) {
        // Implement logic to fetch lawyer details
        $stmt = $this->conn->prepare("SELECT l.*, u.full_name, u.email FROM lawyers l 
                                     JOIN users u ON l.id = u.id AND u.role = 'lawyer'
                                     WHERE l.id = ?");
        $stmt->execute([$lawyerId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAppointments($lawyerId) {
        // Implement logic to fetch appointments
        $stmt = $this->conn->prepare("SELECT a.*, u.full_name AS client_name FROM appointments a 
                                     JOIN clients c ON a.client_id = c.id 
                                     JOIN users u ON c.id = u.id AND u.role = 'client'
                                     WHERE a.lawyer_id = ?");
        $stmt->execute([$lawyerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMessages($lawyerId) {
        // Implement logic to fetch messages
        $stmt = $this->conn->prepare("SELECT m.*, u.full_name AS sender_name FROM messages m 
                                     JOIN clients c ON m.sender_id = c.id 
                                     JOIN users u ON c.id = u.id AND u.role = 'client'
                                     WHERE m.lawyer_id = ?");
        $stmt->execute([$lawyerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getClients($lawyerId) {
        // Implement logic to fetch clients
        $stmt = $this->conn->prepare("SELECT c.*, u.full_name, u.email FROM clients c 
                                     JOIN users u ON c.id = u.id AND u.role = 'client'
                                     JOIN appointments a ON c.id = a.client_id WHERE a.lawyer_id = ? GROUP BY c.id");
        $stmt->execute([$lawyerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRatings($lawyerId) {
        // Implement logic to fetch ratings
        $stmt = $this->conn->prepare("SELECT * FROM ratings WHERE lawyer_id = ?");
        $stmt->execute([$lawyerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}