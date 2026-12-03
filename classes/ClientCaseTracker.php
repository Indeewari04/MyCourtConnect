<?php
require_once __DIR__ . '/Database.php';

class ClientCaseTracker {
    private $conn;
    private $client_id;

    public function __construct($client_id) {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->client_id = $client_id;
    }

    private function checkColumnsExist() {
        $result = $this->conn->query("SHOW COLUMNS FROM case_tracker LIKE 'case_type'");
        return $result && $result->num_rows > 0;
    }

    public function createCase($data, $files) {
        // Case creation is no longer allowed for clients
        return ["Error: Clients cannot create cases. Please contact your lawyer to create cases for you."];
    }

    public function getMyCases() {
        $cases = [];
        
        $stmt = $this->conn->prepare("SELECT c.*, u.full_name as lawyer_name 
            FROM case_tracker c 
            LEFT JOIN lawyers l ON c.lawyer_id = l.id 
            LEFT JOIN users u ON l.id = u.id AND u.role = 'lawyer'
            WHERE c.client_id = ? AND c.status != 'Hidden'
            ORDER BY c.created_at DESC");
        
        if ($stmt) {
            $stmt->bind_param('i', $this->client_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $cases[] = $row;
            }
            $stmt->close();
        }
        
        return $cases;
    }

    public function updateCase($case_id, $data, $files) {
        // Case editing is no longer allowed for clients
        return ["Error: Clients cannot edit cases. Please contact your lawyer for case modifications."];
    }
}
?>