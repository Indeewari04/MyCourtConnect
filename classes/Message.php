<?php
require_once "Database.php";

class Message {
    private mysqli $conn;

    public function __construct() {
        $this->conn = Database::getConnection();
    }

    public function send(int $lawyerId, int $clientId, string $sender, string $message): bool {
        $stmt = $this->conn->prepare(
            "INSERT INTO messages (lawyer_id, client_id, sender, message) VALUES (?,?,?,?)"
        );
        $stmt->bind_param("iiss", $lawyerId, $clientId, $sender, $message);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getMessages(int $lawyerId, int $clientId): array {
        $stmt = $this->conn->prepare(
            "SELECT sender, message, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as created_at
             FROM messages
             WHERE lawyer_id=? AND client_id=?
             ORDER BY created_at ASC"
        );
        $stmt->bind_param("ii", $lawyerId, $clientId);
        $stmt->execute();
        $res = $stmt->get_result();
        $messages = [];
        while ($row = $res->fetch_assoc()) $messages[] = $row;
        $stmt->close();
        return $messages;
    }
}
