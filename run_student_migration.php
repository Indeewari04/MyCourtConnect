<?php
// run_student_migration.php
// Script to update the users table to include 'student' role and create students table

require_once __DIR__ . "/classes/Database.php";

echo "Starting Student Migration...\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Step 1: Create students table
    echo "Creating students table...\n";
    $createStudentsTable = "
    CREATE TABLE IF NOT EXISTS students (
        id INT PRIMARY KEY,
        nic VARCHAR(20) NOT NULL,
        dob DATE NOT NULL,
        gender ENUM('Male', 'Female', 'Other') NOT NULL,
        phone VARCHAR(20) NOT NULL,
        address VARCHAR(255) NOT NULL,
        city VARCHAR(100) NOT NULL,
        
        -- Student-specific fields
        student_id VARCHAR(50) NOT NULL UNIQUE,
        university VARCHAR(255) NOT NULL,
        faculty VARCHAR(255) DEFAULT 'Faculty of Law',
        year_of_study ENUM('1', '2', '3', '4', '5') NOT NULL,
        degree_program VARCHAR(100) DEFAULT 'LL.B (Hons)',
        expected_graduation_year YEAR NOT NULL,
        gpa DECIMAL(3,2) NULL,
        
        -- Document fields
        student_id_card VARCHAR(255) NULL,
        profile_image VARCHAR(255) NULL,
        
        -- Academic interests and specializations
        areas_of_interest TEXT NULL,
        academic_achievements TEXT NULL,
        
        -- Status and timestamps
        verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        -- Foreign key constraint
        CONSTRAINT fk_student_user FOREIGN KEY (id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
    )";
    
    if ($conn->query($createStudentsTable)) {
        echo "✓ Students table created successfully\n";
    } else {
        echo "✗ Error creating students table: " . $conn->error . "\n";
    }
    
    // Step 2: Add indexes
    echo "Adding indexes...\n";
    $indexes = [
        "CREATE INDEX IF NOT EXISTS idx_students_student_id ON students(student_id)",
        "CREATE INDEX IF NOT EXISTS idx_students_university ON students(university)",
        "CREATE INDEX IF NOT EXISTS idx_students_year_of_study ON students(year_of_study)",
        "CREATE INDEX IF NOT EXISTS idx_students_verification_status ON students(verification_status)"
    ];
    
    foreach ($indexes as $index) {
        if ($conn->query($index)) {
            echo "✓ Index created\n";
        } else {
            echo "✗ Error creating index: " . $conn->error . "\n";
        }
    }
    
    // Step 3: Update users table to include 'student' role
    echo "Updating users table role enum...\n";
    
    // First, check current enum values
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($result) {
        $row = $result->fetch_assoc();
        $currentType = $row['Type'];
        echo "Current role enum: " . $currentType . "\n";
        
        // Check if 'student' is already in the enum
        if (strpos($currentType, 'student') === false) {
            $alterUserTable = "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'client', 'lawyer', 'student') NOT NULL";
            if ($conn->query($alterUserTable)) {
                echo "✓ Users table updated to include 'student' role\n";
            } else {
                echo "✗ Error updating users table: " . $conn->error . "\n";
            }
        } else {
            echo "✓ 'student' role already exists in users table\n";
        }
    }
    
    // Step 4: Test data insertion (optional)
    echo "\nTesting student registration...\n";
    
    // Create a test student user
    $testEmail = "test.student@example.com";
    
    // Check if test user already exists
    $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->bind_param("s", $testEmail);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows == 0) {
        $fullName = "Test Student";
        $hashedPassword = password_hash("student123", PASSWORD_DEFAULT);
        $insertUser = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'student')");
        $insertUser->bind_param("sss", $fullName, $testEmail, $hashedPassword);
        
        if ($insertUser->execute()) {
            $userId = $conn->insert_id;
            echo "✓ Test student user created with ID: $userId\n";
            
            // Create student profile
            $nic = "199512345678";
            $dob = "1995-06-15";
            $gender = "Male";
            $phone = "0771234567";
            $address = "123 Test Street";
            $city = "Colombo";
            $studentId = "STU2025001";
            $university = "University of Colombo";
            $yearOfStudy = "2";
            $expectedGradYear = 2026;
            
            $insertStudent = $conn->prepare("INSERT INTO students (id, nic, dob, gender, phone, address, city, student_id, university, year_of_study, expected_graduation_year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insertStudent->bind_param("issssssssis", $userId, $nic, $dob, $gender, $phone, $address, $city, $studentId, $university, $yearOfStudy, $expectedGradYear);
            
            if ($insertStudent->execute()) {
                echo "✓ Test student profile created\n";
            } else {
                echo "✗ Error creating test student profile: " . $conn->error . "\n";
            }
        } else {
            echo "✗ Error creating test student user: " . $conn->error . "\n";
        }
    } else {
        echo "✓ Test student user already exists\n";
    }
    
    echo "\n🎓 Student migration completed successfully!\n";
    echo "\nYou can now:\n";
    echo "1. Register new law students through register.php\n";
    echo "2. Login as test student: test.student@example.com / student123\n";
    echo "3. Access the student dashboard\n";
    echo "4. Remove test data when ready for production\n\n";
    
} catch (Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
}
?>