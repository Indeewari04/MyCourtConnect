<?php
// Create test student for admin dashboard testing
require_once 'classes/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "<h3>Creating Test Student</h3>";

try {
    // Begin transaction
    $conn->begin_transaction();
    
    // Create test user
    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'student')");
    $test_name = "Test Student " . date('Hi');
    $test_email = "test.student." . date('Hi') . "@example.com";
    $test_password = password_hash("password123", PASSWORD_DEFAULT);
    
    $stmt->bind_param("sss", $test_name, $test_email, $test_password);
    $stmt->execute();
    $user_id = $conn->insert_id;
    $stmt->close();
    
    echo "<p>✅ Created user: $test_name ($test_email) with ID: $user_id</p>";
    
    // Create student profile
    $stmt = $conn->prepare("INSERT INTO students (id, university, faculty, degree_program, year_of_study, gpa, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $university = "Test University";
    $faculty = "Faculty of Law";
    $degree_program = "Bachelor of Laws (LLB)";
    $year_of_study = "2";
    $gpa = 3.75;
    $status = "pending";
    
    $stmt->bind_param("issssds", $user_id, $university, $faculty, $degree_program, $year_of_study, $gpa, $status);
    $stmt->execute();
    $stmt->close();
    
    echo "<p>✅ Created student profile for user ID: $user_id</p>";
    
    // Commit transaction
    $conn->commit();
    
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>✅ Test Student Created Successfully!</h4>";
    echo "<p><strong>Login Details:</strong></p>";
    echo "<p>Email: $test_email</p>";
    echo "<p>Password: password123</p>";
    echo "</div>";
    
    echo "<p><a href='admin_students.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔗 Go to Admin Students Dashboard</a></p>";
    echo "<p><a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔗 Test Student Login</a></p>";
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<p style='color: red;'>❌ Error creating test student: " . $e->getMessage() . "</p>";
}

$conn->close();
?>