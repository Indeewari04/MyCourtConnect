<?php
require_once "Database.php";

class User {
    public int $id;
    public string $fullName;
    public string $email;
    public string $role;
    protected $conn;

    public function __construct(int $id, string $fullName, string $role, string $email = '') {
        $this->id = $id;
        $this->fullName = $fullName;
        $this->role = $role;
        $this->email = $email;
        
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    // Get user by ID from users table
    public static function getById(int $id): ?User {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT id, full_name, email, role FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if ($row = $res->fetch_assoc()) {
            return new User($row['id'], $row['full_name'], $row['role'], $row['email']);
        }
        $stmt->close();
        return null;
    }

    // Authenticate user login
    public static function authenticate(string $email, string $password): ?User {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT id, full_name, email, password, role FROM users WHERE LOWER(email) = LOWER(?)");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();
            if (password_verify($password, $row["password"])) {
                return new User($row["id"], $row["full_name"], $row["role"], $row["email"]);
            }
        }
        $stmt->close();
        return null;
    }
}
