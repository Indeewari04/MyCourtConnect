<?php
require_once __DIR__ . '/Database.php';

class CaseTracker {
    private $conn;
    private $lawyer_id;

    public function __construct($lawyer_id) {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->lawyer_id = $lawyer_id;
    }

    public function createCase($data, $files) {
        // Allow lawyers to create cases - this is now lawyer functionality
        $errors = [];
        $client_id = intval($data['client_id'] ?? 0);
        $case_no = trim($data['case_no'] ?? '');
        $plaintiff = trim($data['plaintiff'] ?? '');
        $defendant = trim($data['defendant'] ?? '');
        $description = trim($data['description'] ?? '');
        $case_type = trim($data['case_type'] ?? '');
        $court_name = trim($data['court_name'] ?? '');
        $next_date = $data['next_date'] ?? '';

        if (!$client_id) $errors[] = "Client is required.";
        if (!$case_no) $errors[] = "Case number is required.";
        if (!$plaintiff) $errors[] = "Plaintiff is required.";
        if (!$defendant) $errors[] = "Defendant is required.";
        if (!$description) $errors[] = "Description is required.";
        if (!$case_type) $errors[] = "Case type is required.";
        if (!$court_name) $errors[] = "Court name is required.";
        if (!$next_date) $errors[] = "Next hearing date is required.";

        if (!empty($errors)) return $errors;

        // File uploads
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        $evidence_file = null;
        $document_file = null;

        if (!empty($files['evidence_file']['name'])) {
            if (!in_array($files['evidence_file']['type'], $allowedTypes)) {
                return ["Evidence file must be a PDF or image file."];
            }
            $evidence_file = "uploads/evidence_" . time() . "_" . basename($files['evidence_file']['name']);
            if (!move_uploaded_file($files['evidence_file']['tmp_name'], $evidence_file)) {
                return ["Failed to upload evidence file."];
            }
        }

        if (!empty($files['document_file']['name'])) {
            if (!in_array($files['document_file']['type'], $allowedTypes)) {
                return ["Document file must be a PDF or image file."];
            }
            $document_file = "uploads/document_" . time() . "_" . basename($files['document_file']['name']);
            if (!move_uploaded_file($files['document_file']['tmp_name'], $document_file)) {
                return ["Failed to upload document file."];
            }
        }

        $stmt = $this->conn->prepare("INSERT INTO case_tracker 
            (lawyer_id, client_id, case_no, plaintiff, defendant, description, case_type, court_name, next_date, evidence_file, document_file, status, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', 'lawyer')");
        $stmt->bind_param("iisssssssss", $this->lawyer_id, $client_id, $case_no, $plaintiff, $defendant, $description, $case_type, $court_name, $next_date, $evidence_file, $document_file);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    public function updateCase($data, $files) {
        // Allow lawyers to edit only their own created cases
        $errors = [];
        $case_id = intval($data['case_id'] ?? 0);
        $description = trim($data['description'] ?? '');
        $case_type = trim($data['case_type'] ?? '');
        $court_name = trim($data['court_name'] ?? '');
        $next_date = $data['next_date'] ?? '';

        if (!$case_id) $errors[] = "Invalid case ID.";
        if (!$description) $errors[] = "Description is required.";
        if (!$case_type) $errors[] = "Case type is required.";
        if (!$court_name) $errors[] = "Court name is required.";
        if (!$next_date) $errors[] = "Next hearing date is required.";

        if (!empty($errors)) return $errors;

        // File uploads
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        $evidence_file = null;
        $document_file = null;

        if (!empty($files['evidence_file']['name'])) {
            if (!in_array($files['evidence_file']['type'], $allowedTypes)) {
                return ["Evidence file must be a PDF or image file."];
            }
            $evidence_file = "uploads/evidence_" . time() . "_" . basename($files['evidence_file']['name']);
            if (!move_uploaded_file($files['evidence_file']['tmp_name'], $evidence_file)) {
                return ["Failed to upload evidence file."];
            }
        }

        if (!empty($files['document_file']['name'])) {
            if (!in_array($files['document_file']['type'], $allowedTypes)) {
                return ["Document file must be a PDF or image file."];
            }
            $document_file = "uploads/document_" . time() . "_" . basename($files['document_file']['name']);
            if (!move_uploaded_file($files['document_file']['tmp_name'], $document_file)) {
                return ["Failed to upload document file."];
            }
        }

        // Update only lawyer-created cases
        $stmt = $this->conn->prepare("UPDATE case_tracker 
            SET description=?, case_type=?, court_name=?, next_date=? 
            WHERE id=? AND lawyer_id=? AND created_by='lawyer'");
        $stmt->bind_param("ssssii", $description, $case_type, $court_name, $next_date, $case_id, $this->lawyer_id);
        $result = $stmt->execute();
        $stmt->close();

        if ($evidence_file) {
            $stmt = $this->conn->prepare("UPDATE case_tracker SET evidence_file=? WHERE id=? AND lawyer_id=? AND created_by='lawyer'");
            $stmt->bind_param("sii", $evidence_file, $case_id, $this->lawyer_id);
            $stmt->execute();
            $stmt->close();
        }

        if ($document_file) {
            $stmt = $this->conn->prepare("UPDATE case_tracker SET document_file=? WHERE id=? AND lawyer_id=? AND created_by='lawyer'");
            $stmt->bind_param("sii", $document_file, $case_id, $this->lawyer_id);
            $stmt->execute();
            $stmt->close();
        }

        return $result;
    }

    public function hideCase($id) {
        // Security: Lawyers cannot hide cases - this is client-only functionality
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'lawyer') {
            return false; // Fail silently for security
        }
        
        $stmt = $this->conn->prepare("UPDATE case_tracker SET status='Hidden' WHERE id=? AND lawyer_id=?");
        $stmt->bind_param("ii", $id, $this->lawyer_id);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    public function deleteCase($id) {
        // Security: Lawyers cannot delete cases - this is client-only functionality
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'lawyer') {
            return false; // Fail silently for security
        }
        
        $stmt = $this->conn->prepare("DELETE FROM case_tracker WHERE id=? AND lawyer_id=?");
        $stmt->bind_param("ii", $id, $this->lawyer_id);
        $stmt->execute();
        $stmt->close();
        return true;
    }

    public function getCases($search = null) {
        $cases = [];
        if ($search) {
            $stmt = $this->conn->prepare("SELECT c.*, u.full_name as client_name 
                FROM case_tracker c 
                LEFT JOIN clients cl ON c.client_id=cl.id 
                LEFT JOIN users u ON cl.id = u.id AND u.role = 'client'
                WHERE c.lawyer_id=? AND (c.case_no LIKE ? OR c.plaintiff LIKE ? OR c.defendant LIKE ?)
                ORDER BY c.created_at DESC");
            $searchTerm = "%$search%";
            $stmt->bind_param("isss", $this->lawyer_id, $searchTerm, $searchTerm, $searchTerm);
        } else {
            $stmt = $this->conn->prepare("SELECT c.*, u.full_name as client_name 
                FROM case_tracker c 
                LEFT JOIN clients cl ON c.client_id=cl.id 
                LEFT JOIN users u ON cl.id = u.id AND u.role = 'client'
                WHERE c.lawyer_id=?
                ORDER BY c.created_at DESC");
            $stmt->bind_param("i", $this->lawyer_id);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result) {
            $cases = $result->fetch_all(MYSQLI_ASSOC);
        }
        $stmt->close();
        return $cases;
    }

    // Get all unassigned client-created cases (for lawyers to claim)
    public static function getUnassignedCases($conn) {
        $cases = [];
        
        // Check if created_by column exists
        $result = $conn->query("SHOW COLUMNS FROM case_tracker LIKE 'created_by'");
        $hasCreatedBy = $result && $result->num_rows > 0;
        
        if ($hasCreatedBy) {
            $stmt = $conn->prepare("SELECT c.*, u.full_name as client_name, u.email as client_email 
                FROM case_tracker c 
                LEFT JOIN clients cl ON c.client_id=cl.id 
                LEFT JOIN users u ON cl.id = u.id AND u.role = 'client'
                WHERE c.lawyer_id IS NULL AND c.created_by = 'client' AND c.status = 'Client Created'
                ORDER BY c.created_at DESC");
        } else {
            // Fallback - get cases with no lawyer assigned and status 'Client Created'
            $stmt = $conn->prepare("SELECT c.*, u.full_name as client_name, u.email as client_email 
                FROM case_tracker c 
                LEFT JOIN clients cl ON c.client_id=cl.id 
                LEFT JOIN users u ON cl.id = u.id AND u.role = 'client'
                WHERE c.lawyer_id IS NULL AND c.status = 'Client Created'
                ORDER BY c.created_at DESC");
        }
        
        if ($stmt) {
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                $cases = $result->fetch_all(MYSQLI_ASSOC);
            }
            $stmt->close();
        }
        return $cases;
    }

    // Claim/Accept a client-created case
    public function claimCase($case_id) {
        // Check if created_by column exists
        $result = $this->conn->query("SHOW COLUMNS FROM case_tracker LIKE 'created_by'");
        $hasCreatedBy = $result && $result->num_rows > 0;
        
        if ($hasCreatedBy) {
            $stmt = $this->conn->prepare("UPDATE case_tracker 
                SET lawyer_id = ?, status = 'Active' 
                WHERE id = ? AND lawyer_id IS NULL AND created_by = 'client'");
        } else {
            // Fallback - update any case with no lawyer assigned
            $stmt = $this->conn->prepare("UPDATE case_tracker 
                SET lawyer_id = ?, status = 'Active' 
                WHERE id = ? AND lawyer_id IS NULL");
        }
        
        if ($stmt) {
            $stmt->bind_param("ii", $this->lawyer_id, $case_id);
            $success = $stmt->execute();
            $stmt->close();
            
            if ($success) {
                // Send notification to client
                $case_stmt = $this->conn->prepare("SELECT client_id, case_no FROM case_tracker WHERE id = ?");
                $case_stmt->bind_param("i", $case_id);
                $case_stmt->execute();
                $case_result = $case_stmt->get_result();
                
                if ($case_data = $case_result->fetch_assoc()) {
                    $client_id = $case_data['client_id'];
                    $case_no = $case_data['case_no'];
                    
                    // Insert notification for client
                    $notif_stmt = $this->conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'client', ?, 0, NOW())");
                    $message = "Your case #{$case_no} has been accepted by a lawyer and is now active.";
                    $notif_stmt->bind_param("is", $client_id, $message);
                    $notif_stmt->execute();
                    $notif_stmt->close();
                }
                $case_stmt->close();
            }
            
            return $success;
        }
        return false;
    }
}
