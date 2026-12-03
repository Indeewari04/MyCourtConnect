<?php
// classes/CaseFile.php
class CaseFile {
    private $conn;
    private $table = "cases";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Get all cases by lawyer
    public function getAllCasesByLawyer(int $lawyer_id): array {
        $sql = "SELECT * FROM {$this->table} WHERE lawyer_id = ? ORDER BY status DESC, next_date ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $lawyer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // Get one case
    public function getCaseById(int $case_id, int $lawyer_id): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE id = ? AND lawyer_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ii", $case_id, $lawyer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc() ?: null;
    }

    // Update case description + next date
    public function updateCase(int $case_id, ?string $description, ?string $next_date): bool {
        $sql = "UPDATE {$this->table} SET description=?, next_date=? WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssi", $description, $next_date, $case_id);
        return $stmt->execute();
    }

    // Upload file (evidence/docs)
    public function uploadFile(int $case_id, string $type, string $path): bool {
        $sql = "INSERT INTO case_files (case_id, file_type, file_path) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iss", $case_id, $type, $path);
        return $stmt->execute();
    }

    // Archive case
    public function archiveCase(int $case_id): bool {
        $sql = "UPDATE {$this->table} SET status='Archived' WHERE id=?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $case_id);
        return $stmt->execute();
    }
}
