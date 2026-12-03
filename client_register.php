<?php
// filepath: c:\xampp\htdocs\MyCourtConnect\client_register.php

class ClientRegister {
    public $fields = [
        'full_name' => '',
        'gender' => '',
        'nic' => '',
        'dob' => '',
        'phone' => '',
        'email' => '',
        'address' => '',
        'city' => '',
        'password' => '',
        'confirm_password' => ''
    ];
    public $errors = [];
    public $success = '';

    private $mysqli;

    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
        // Pre-fill fields from POST if available
        foreach ($this->fields as $key => $val) {
            if (isset($_POST[$key])) {
                $this->fields[$key] = trim($_POST[$key]);
            }
        }
    }

    public function handlePost() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['role'] ?? '') === 'client') {
            $this->validate();
            if (empty($this->errors)) {
                if ($this->register()) {
                    // Store success message in session for display on login page
                    session_start();
                    $_SESSION['registration_success'] = "Client registration successful! You can now login to access your dashboard.";
                    
                    // Redirect to login page
                    header("Location: login.php");
                    exit();
                }
            }
        }
    }

    private function validate() {
        // Required fields
        foreach (['full_name','gender','nic','dob','phone','email','address','city','password','confirm_password'] as $field) {
            if (empty($this->fields[$field])) {
                $this->errors[] = ucfirst(str_replace('_',' ',$field)) . " is required.";
            }
        }
        // Gender validation
        if (!in_array($this->fields['gender'], ['Male','Female','Other'], true)) {
            $this->errors[] = "Please select a valid gender.";
        }
        // Email format
        if (!filter_var($this->fields['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "Invalid email format.";
        }
        // Phone validation
        if (!preg_match('/^\d{10}$/', $this->fields['phone'])) {
            $this->errors[] = "Phone number must be exactly 10 digits.";
        }
        // Password match
        if ($this->fields['password'] !== $this->fields['confirm_password']) {
            $this->errors[] = "Passwords do not match.";
        }
        // Password length
        if (strlen($this->fields['password']) < 6) {
            $this->errors[] = "Password must be at least 6 characters.";
        }
        // Check for duplicate email in users table
        $stmt = $this->mysqli->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $this->fields['email']);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $this->errors[] = "Email is already registered.";
        }
        $stmt->close();
    }

    private function register() {
        $passwordHash = password_hash($this->fields['password'], PASSWORD_DEFAULT);
        
        // Start transaction
        $this->mysqli->begin_transaction();
        
        try {
            // Step 1: Insert into users table first
            $stmt = $this->mysqli->prepare(
                "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'client')"
            );
            if (!$stmt) {
                throw new Exception("Database error: " . $this->mysqli->error);
            }
            $stmt->bind_param(
                "sss",
                $this->fields['full_name'],
                $this->fields['email'],
                $passwordHash
            );
            if (!$stmt->execute()) {
                throw new Exception("Failed to create user account.");
            }
            
            // Get the inserted user ID
            $user_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Step 2: Insert into clients table with the same ID
            $stmt = $this->mysqli->prepare(
                "INSERT INTO clients (id, nic, dob, gender, phone, address, city) VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmt) {
                throw new Exception("Database error: " . $this->mysqli->error);
            }
            $stmt->bind_param(
                "issssss",
                $user_id,
                $this->fields['nic'],
                $this->fields['dob'],
                $this->fields['gender'],
                $this->fields['phone'],
                $this->fields['address'],
                $this->fields['city']
            );
            if (!$stmt->execute()) {
                throw new Exception("Failed to create client profile.");
            }
            $stmt->close();
            
            // Commit transaction
            $this->mysqli->commit();
            return true;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->mysqli->rollback();
            $this->errors[] = $e->getMessage();
            return false;
        }
    }
}
?>