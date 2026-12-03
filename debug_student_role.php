<?php
// Debug student role registration issue
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Debugging Student Role Registration Issue</h3>";

// Step 1: Check current users table for students
echo "<h4>Step 1: Check Users Table for Student Roles</h4>";
$users_query = $conn->query("SELECT id, full_name, email, role, created_at FROM users WHERE role = 'student' ORDER BY created_at DESC LIMIT 10");

if ($users_query->num_rows > 0) {
    echo "<p style='color: green;'>Found " . $users_query->num_rows . " users with role 'student':</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>";
    while ($row = $users_query->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td style='color: green;'>" . $row['role'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ No users found with role 'student'!</p>";
}

// Step 2: Check all roles in users table
echo "<h4>Step 2: All Roles in Users Table</h4>";
$roles_query = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role ORDER BY count DESC");

if ($roles_query->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Role</th><th>Count</th></tr>";
    while ($row = $roles_query->fetch_assoc()) {
        $color = ($row['role'] === 'student') ? 'green' : 'black';
        echo "<tr>";
        echo "<td style='color: $color;'>" . ($row['role'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No roles found.</p>";
}

// Step 3: Check students table
echo "<h4>Step 3: Check Students Table</h4>";
$students_query = $conn->query("SELECT COUNT(*) as count FROM students");
$students_row = $students_query->fetch_assoc();
echo "<p>Total records in students table: <strong>" . $students_row['count'] . "</strong></p>";

// Step 4: Check for orphaned students (students without corresponding users)
echo "<h4>Step 4: Check for Data Inconsistencies</h4>";

// Students without proper user role
$orphaned_query = $conn->query("
    SELECT s.id, u.full_name, u.email, u.role 
    FROM students s 
    LEFT JOIN users u ON s.id = u.id 
    WHERE u.role != 'student' OR u.role IS NULL
");

if ($orphaned_query->num_rows > 0) {
    echo "<p style='color: orange;'>⚠️ Found " . $orphaned_query->num_rows . " student records with incorrect user roles:</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Student ID</th><th>Name</th><th>Email</th><th>Current Role</th></tr>";
    while ($row = $orphaned_query->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['full_name'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($row['email'] ?? 'NULL') . "</td>";
        echo "<td style='color: red;'>" . ($row['role'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Offer fix button
    echo "<form method='POST' style='margin: 15px 0;'>";
    echo "<input type='hidden' name='action' value='fix_student_roles'>";
    echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>🔧 Fix Student Roles</button>";
    echo "</form>";
} else {
    echo "<p style='color: green;'>✅ All student records have correct user roles.</p>";
}

// Step 5: Test student registration process
echo "<h4>Step 5: Test Student Registration Process</h4>";

// Create a test student registration
if (isset($_POST['action']) && $_POST['action'] === 'test_student_registration') {
    require_once 'student_register.php';
    
    // Simulate POST data for student registration
    $_POST = [
        'role' => 'student',
        'full_name' => 'Test Student Role ' . date('His'),
        'gender' => 'Male',
        'nic' => '123456789V',
        'dob' => '2000-01-01',
        'phone' => '0771234567',
        'email' => 'test.student.role.' . date('His') . '@example.com',
        'address' => '123 Test Street',
        'city' => 'Colombo',
        'password' => 'password123',
        'confirm_password' => 'password123',
        'student_id' => 'ST' . date('His'),
        'university' => 'Test University',
        'faculty' => 'Faculty of Law',
        'year_of_study' => '2',
        'degree_program' => 'Bachelor of Laws (LLB)',
        'expected_graduation_year' => '2026',
        'gpa' => '3.75',
        'areas_of_interest' => 'Corporate Law',
        'academic_achievements' => 'Test achievements'
    ];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    
    echo "<p>Testing student registration with role='student'...</p>";
    
    $student_register = new StudentRegister($conn);
    $student_register->handlePost();
    
    if (!empty($student_register->errors)) {
        echo "<p style='color: red;'>Registration failed:</p>";
        foreach ($student_register->errors as $error) {
            echo "<p style='color: red;'>• " . htmlspecialchars($error) . "</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Test registration completed!</p>";
        
        // Check if user was created with correct role
        $check_user = $conn->prepare("SELECT id, full_name, email, role FROM users WHERE email = ?");
        $check_user->bind_param("s", $_POST['email']);
        $check_user->execute();
        $result = $check_user->get_result();
        
        if ($result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
            echo "<p>Created user:</p>";
            echo "<table border='1' cellpadding='5'>";
            echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th></tr>";
            echo "<tr>";
            echo "<td>" . $user_data['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user_data['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($user_data['email']) . "</td>";
            $role_color = ($user_data['role'] === 'student') ? 'green' : 'red';
            echo "<td style='color: $role_color;'><strong>" . $user_data['role'] . "</strong></td>";
            echo "</tr>";
            echo "</table>";
            
            if ($user_data['role'] === 'student') {
                echo "<p style='color: green;'>✅ Role set correctly to 'student'!</p>";
            } else {
                echo "<p style='color: red;'>❌ Role incorrect! Expected 'student', got '" . $user_data['role'] . "'</p>";
            }
            
            // Clean up test data
            $conn->query("DELETE FROM students WHERE id = " . $user_data['id']);
            $conn->query("DELETE FROM users WHERE id = " . $user_data['id']);
            echo "<p>Test data cleaned up.</p>";
        }
        $check_user->close();
    }
    
    // Reset POST data
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
}

// Handle fix action
if (isset($_POST['action']) && $_POST['action'] === 'fix_student_roles') {
    echo "<h4>Fixing Student Roles...</h4>";
    
    $fix_query = "
        UPDATE users u 
        INNER JOIN students s ON u.id = s.id 
        SET u.role = 'student' 
        WHERE u.role != 'student'
    ";
    
    $fix_result = $conn->query($fix_query);
    
    if ($fix_result) {
        $affected = $conn->affected_rows;
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>✅ Fix Applied Successfully!</h4>";
        echo "<p>Updated $affected user records to have role = 'student'</p>";
        echo "<p>Refresh this page to see the updated results.</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>❌ Fix Failed</h4>";
        echo "<p>Error: " . $conn->error . "</p>";
        echo "</div>";
    }
}

// Step 6: Test registration button
echo "<h4>Step 6: Test Student Registration</h4>";
echo "<form method='POST'>";
echo "<input type='hidden' name='action' value='test_student_registration'>";
echo "<button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>🧪 Test Student Registration Process</button>";
echo "</form>";

echo "<div style='margin-top: 30px;'>";
echo "<h4>Quick Actions:</h4>";
echo "<p>";
echo "<a href='register.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Register New Student</a>";
echo "<a href='admin_students.php' style='background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Admin Dashboard</a>";
echo "<a href='login.php' style='background: #ffc107; color: black; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Login Page</a>";
echo "</p>";
echo "</div>";

$conn->close();
?>