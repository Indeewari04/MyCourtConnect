<?php
// student_register.php
class StudentRegister {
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
        'confirm_password' => '',
        'student_id' => '',
        'university' => '',
        'faculty' => '',
        'year_of_study' => '',
        'degree_program' => '',
        'expected_graduation_year' => '',
        'gpa' => '',
        'areas_of_interest' => '',
        'academic_achievements' => ''
    ];
    public $errors = [];
    public $success = '';

    private $mysqli;

    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['role'] ?? '') === 'student') {
            foreach ($this->fields as $key => $val) {
                $this->fields[$key] = isset($_POST[$key]) ? trim($_POST[$key]) : '';
            }
        }
    }

    public function handlePost() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['role'] ?? '') === 'student') {
            $this->validate();
            if (empty($this->errors)) {
                if ($this->register()) {
                    // Store success message in session for display on login page
                    session_start();
                    $_SESSION['registration_success'] = "Student registration successful! Your account is pending verification. Please login to access your dashboard.";
                    
                    // Redirect to login page
                    header("Location: login.php");
                    exit();
                }
            }
        }
    }

    private function validate() {
        // Required fields
        foreach (['full_name', 'gender', 'nic', 'dob', 'phone', 'email', 'address', 'city', 'password', 'confirm_password', 'student_id', 'university', 'year_of_study', 'expected_graduation_year'] as $field) {
            if (empty($this->fields[$field])) {
                $this->errors[] = ucfirst(str_replace('_', ' ', $field)) . " is required.";
            }
        }

        // Gender validation
        if (!in_array($this->fields['gender'], ['Male', 'Female', 'Other'], true)) {
            $this->errors[] = "Please select a valid gender.";
        }

        // Year of study validation
        if (!in_array($this->fields['year_of_study'], ['1', '2', '3', '4', '5'], true)) {
            $this->errors[] = "Please select a valid year of study.";
        }

        // Email format
        if (!filter_var($this->fields['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "Invalid email format.";
        }

        // Password validation
        if (strlen($this->fields['password']) < 6) {
            $this->errors[] = "Password must be at least 6 characters long.";
        }

        if ($this->fields['password'] !== $this->fields['confirm_password']) {
            $this->errors[] = "Passwords do not match.";
        }

        // Phone validation
        if (!preg_match('/^\d{10}$/', $this->fields['phone'])) {
            $this->errors[] = "Phone number must be exactly 10 digits.";
        }

        // NIC validation (basic Sri Lankan NIC format)
        if (!preg_match('/^(\d{9}[vVxX]|\d{12})$/', $this->fields['nic'])) {
            $this->errors[] = "Invalid NIC format. Please enter a valid Sri Lankan NIC.";
        }

        // Student ID validation
        if (empty($this->fields['student_id'])) {
            $this->errors[] = "Student ID is required.";
        } else {
            // Check if student ID already exists
            $stmt = $this->mysqli->prepare("SELECT id FROM students WHERE student_id = ?");
            if ($stmt) {
                $stmt->bind_param("s", $this->fields['student_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $this->errors[] = "Student ID already exists. Please use a different Student ID.";
                }
                $stmt->close();
            }
        }

        // GPA validation (optional)
        if (!empty($this->fields['gpa'])) {
            $gpa = floatval($this->fields['gpa']);
            if ($gpa < 0 || $gpa > 4.0) {
                $this->errors[] = "GPA must be between 0.00 and 4.00.";
            }
        }

        // Graduation year validation
        $currentYear = date('Y');
        $gradYear = intval($this->fields['expected_graduation_year']);
        if ($gradYear < $currentYear || $gradYear > ($currentYear + 10)) {
            $this->errors[] = "Expected graduation year must be between {$currentYear} and " . ($currentYear + 10) . ".";
        }

        // Check if email already exists
        $stmt = $this->mysqli->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
        if ($stmt) {
            $stmt->bind_param("s", $this->fields['email']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $this->errors[] = "Email address is already registered. Please use a different email.";
            }
            $stmt->close();
        }

        // File validation for profile image and college ID card
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($_FILES['profile_image']['type'], $allowedTypes)) {
                $this->errors[] = "Profile image must be a JPG, PNG, GIF, or WEBP file.";
            }
        }

        if (isset($_FILES['student_id_card']) && $_FILES['student_id_card']['error'] === 0) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
            if (!in_array($_FILES['student_id_card']['type'], $allowedTypes)) {
                $this->errors[] = "College ID card must be an image (JPG, PNG, GIF, WEBP) or PDF file.";
            }
        }
    }

    private function register() {
        try {
            // Begin transaction
            $this->mysqli->begin_transaction();

            // Handle file uploads
            $profile_image = "";
            $student_id_card = "";

            // Upload profile image
            if (isset($_FILES["profile_image"]) && $_FILES["profile_image"]["error"] == 0) {
                $uploadDir = __DIR__ . "/uploads/";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $filename = time() . "_" . basename($_FILES["profile_image"]["name"]);
                $target = $uploadDir . $filename;

                if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target)) {
                    $profile_image = $filename;
                } else {
                    throw new Exception("Failed to upload profile image.");
                }
            }

            // Upload college ID card
            if (isset($_FILES["student_id_card"]) && $_FILES["student_id_card"]["error"] == 0) {
                $uploadDir = __DIR__ . "/uploads/";
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $filename = time() . "_" . basename($_FILES["student_id_card"]["name"]);
                $target = $uploadDir . $filename;

                if (move_uploaded_file($_FILES["student_id_card"]["tmp_name"], $target)) {
                    $student_id_card = $filename;
                } else {
                    throw new Exception("Failed to upload college ID card.");
                }
            }

            // Step 1: Insert into users table
            $stmt = $this->mysqli->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'student')");
            if (!$stmt) {
                throw new Exception("Database error: " . $this->mysqli->error);
            }

            $hashedPassword = password_hash($this->fields['password'], PASSWORD_DEFAULT);
            $stmt->bind_param(
                "sss",
                $this->fields['full_name'],
                $this->fields['email'],
                $hashedPassword
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to create user account.");
            }

            $user_id = $this->mysqli->insert_id;
            $stmt->close();

            // Step 2: Insert into students table with the same ID
            $stmt = $this->mysqli->prepare("INSERT INTO students (id, nic, dob, gender, phone, address, city, student_id, university, faculty, year_of_study, degree_program, expected_graduation_year, gpa, student_id_card, profile_image, areas_of_interest, academic_achievements, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                throw new Exception("Database error: " . $this->mysqli->error);
            }

            $gpa = !empty($this->fields['gpa']) ? floatval($this->fields['gpa']) : null;
            $faculty = !empty($this->fields['faculty']) ? $this->fields['faculty'] : 'Faculty of Law';
            $degree_program = !empty($this->fields['degree_program']) ? $this->fields['degree_program'] : 'LL.B (Hons)';
            $verification_status = 'pending';

            $stmt->bind_param(
                "issssssssssiissssss",
                $user_id,
                $this->fields['nic'],
                $this->fields['dob'],
                $this->fields['gender'],
                $this->fields['phone'],
                $this->fields['address'],
                $this->fields['city'],
                $this->fields['student_id'],
                $this->fields['university'],
                $faculty,
                $this->fields['year_of_study'],
                $degree_program,
                $this->fields['expected_graduation_year'],
                $gpa,
                $student_id_card,
                $profile_image,
                $this->fields['areas_of_interest'],
                $this->fields['academic_achievements'],
                $verification_status
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to create student profile.");
            }
            $stmt->close();

            // Commit transaction
            $this->mysqli->commit();

            // Create notification for admin
            $this->createAdminNotification($user_id);

            return true;

        } catch (Exception $e) {
            // Rollback transaction on error
            $this->mysqli->rollback();
            $this->errors[] = $e->getMessage();
            return false;
        }
    }

    private function createAdminNotification($student_id) {
        try {
            $message = "New law student registration: " . $this->fields['full_name'] . " (" . $this->fields['email'] . ") from " . $this->fields['university'] . " is waiting for verification.";
            $type = "student_verification";

            // Insert into notifications table (if it exists)
            $stmt = $this->mysqli->prepare("INSERT INTO notifications (user_id, message, type, created_at) VALUES (?, ?, ?, NOW())");
            if ($stmt) {
                $admin_id = 1; // Assuming admin ID is 1
                $stmt->bind_param("iss", $admin_id, $message, $type);
                $stmt->execute();
                $stmt->close();
            }
        } catch (Exception $e) {
            // Log error but don't fail the registration
            error_log("Failed to create admin notification: " . $e->getMessage());
        }
    }
}
?>