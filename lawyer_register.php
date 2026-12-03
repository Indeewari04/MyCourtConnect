<?php
// lawyer_register.php
class LawyerRegister {
    public $fields = [
        'full_name' => '',
        'gender' => '',
        'nic' => '',
        'dob' => '',
        'phone' => '',
        'email' => '',
        'bar_membership_no' => '',
        'admission_year' => '',
        'practice_type' => ''
    ];
    public $errors = [];
    public $success = '';

    private $mysqli;

    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['role'] ?? '') === 'lawyer') {
            foreach ($this->fields as $key => $val) {
               $value = $_POST[$key] ?? '';

if ($key === 'practice_type' && is_array($value)) {
    $choices = array_filter($value, 'is_string');
    $value = implode(', ', array_map('trim', $choices));
}

$this->fields[$key] = is_string($value) ? trim($value) : '';
            }
        }
    }

    public function handlePost() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['role'] ?? '') === 'lawyer') {
            $this->validate();
            if (empty($this->errors)) {
                $this->register();
            }
        }
    }

    private function validate() {
        foreach ($this->fields as $key => $val) {
            if (empty($this->fields[$key])) {
                $this->errors[] = ucfirst(str_replace('_', ' ', $key)) . " is required.";
            }
        }
        if (empty($_POST['primary_courts']) || !is_array($_POST['primary_courts'])) {
            $this->errors[] = "Select at least one Primary Court of Practice.";
        }
        if (empty($_POST['jurisdictions']) || !is_array($_POST['jurisdictions'])) {
            $this->errors[] = "Select at least one Geographical Jurisdiction.";
        }
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        if (empty($password) || strlen($password) < 6) {
            $this->errors[] = "Password must be at least 6 characters.";
        }
        if ($password !== $confirm_password) {
            $this->errors[] = "Passwords do not match.";
        }
        if (!filter_var($this->fields['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "A valid email address is required.";
        }
        // Check if email already exists in users table
        if (empty($this->errors)) {
            $stmt = $this->mysqli->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $this->fields['email']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $this->errors[] = "Email is already registered.";
            }
            $stmt->close();
        }
        // File validation
        if (!isset($_FILES['bar_id_scan']) || $_FILES['bar_id_scan']['error'] !== 0) {
            $this->errors[] = "Bar Association ID Card scan is required.";
        }
        // Profile image validation
        if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== 0) {
            $this->errors[] = "Profile image is required.";
        } else {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($_FILES['profile_image']['type'], $allowedTypes)) {
                $this->errors[] = "Profile image must be a JPG, PNG, GIF, or WEBP file.";
            }
        }
    }

    private function register() {
        // Handle Bar ID scan upload
        $bar_id_scan = "";
        if (isset($_FILES["bar_id_scan"]) && $_FILES["bar_id_scan"]["error"] == 0) {
            $uploadDir = __DIR__ . "/uploads/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $filename = time() . "_" . basename($_FILES["bar_id_scan"]["name"]);
            $target = $uploadDir . $filename;
            if (move_uploaded_file($_FILES["bar_id_scan"]["tmp_name"], $target)) {
                $bar_id_scan = "uploads/" . $filename;
            }
        }

        // Handle profile image upload
        $profile_image = "";
        if (isset($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] == 0) {
            $uploadDir = __DIR__ . "/uploads/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $imgFilename = time() . "_profile_" . basename($_FILES["profile_image"]["name"]);
            $imgTarget = $uploadDir . $imgFilename;
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $imgTarget)) {
                $profile_image = "uploads/" . $imgFilename;
            }
        }

        $primary_courts = implode(",", $_POST["primary_courts"] ?? []);
        if (!empty($_POST["other_court"])) {
            $primary_courts .= "," . trim($_POST["other_court"]);
        }
        $jurisdictions = implode(",", $_POST["jurisdictions"] ?? []);
        $passwordHash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $approved = 'pending'; // Set default approval status

        // Start transaction
        $this->mysqli->begin_transaction();
        
        try {
            // Step 1: Insert into users table first
            $stmt = $this->mysqli->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'lawyer')");
            if (!$stmt) {
                throw new Exception("Database error: " . $this->mysqli->error);
            }
            $stmt->bind_param("sss", $this->fields['full_name'], $this->fields['email'], $passwordHash);
            if (!$stmt->execute()) {
                throw new Exception("Failed to create user account.");
            }
            
            // Get the inserted user ID
            $user_id = $this->mysqli->insert_id;
            $stmt->close();
            
            // Step 2: Insert into lawyers table with the same ID
            $stmt = $this->mysqli->prepare("INSERT INTO lawyers (id, gender, nic, dob, phone, bar_membership_no, bar_id_scan, profile_image, admission_year, practice_type, primary_courts, geographical_jurisdictions, approved) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                throw new Exception("Database error: " . $this->mysqli->error);
            }
            $stmt->bind_param(
                "issssssssssss",
                $user_id,
                $this->fields['gender'],
                $this->fields['nic'],
                $this->fields['dob'],
                $this->fields['phone'],
                $this->fields['bar_membership_no'],
                $bar_id_scan,
                $profile_image,
                $this->fields['admission_year'],
                $this->fields['practice_type'],
                $primary_courts,
                $jurisdictions,
                $approved
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create lawyer profile.");
            }
            $stmt->close();
            
            // Commit transaction
            $this->mysqli->commit();
            
            // Create notification for admin
            $this->createAdminNotification($user_id);
            
            // Store success message in session for display on login page
            session_start();
            $_SESSION['registration_success'] = "Lawyer registration submitted! Your account is pending approval. Please login once approved.";
            
            // Redirect to login page
            header("Location: login.php");
            exit();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $this->mysqli->rollback();
            $this->errors[] = $e->getMessage();
        }
    }

    private function createAdminNotification($lawyer_id) {
        $message = "New lawyer registration: " . $this->fields['full_name'] . " (" . $this->fields['email'] . ") is waiting for approval.";
        $type = "lawyer_approval";
        
        // Insert into notifications table
        $stmt = $this->mysqli->prepare("INSERT INTO notifications (user_id, user_role, message, type, related_id) VALUES (0, 'admin', ?, ?, ?)");
        $stmt->bind_param("ssi", $message, $type, $lawyer_id);
        $stmt->execute();
        $stmt->close();
    }
}
?>