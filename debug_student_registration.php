<?php
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Checking Student Registration Data</h3>";

// Check users table for students
echo "<h4>Users with role 'student':</h4>";
$result = $conn->query("SELECT id, full_name, email, role, created_at FROM users WHERE role = 'student' ORDER BY created_at DESC");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Created</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No students found in users table!</p>";
}

// Check students table
echo "<h4>Students table data:</h4>";
$result = $conn->query("SELECT s.id, s.university, s.faculty, s.degree_program, s.verification_status, s.created_at, u.full_name, u.email FROM students s LEFT JOIN users u ON s.id = u.id ORDER BY s.created_at DESC");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>University</th><th>Faculty</th><th>Degree</th><th>Status</th><th>Created</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['university'] . "</td>";
        echo "<td>" . $row['faculty'] . "</td>";
        echo "<td>" . $row['degree_program'] . "</td>";
        echo "<td>" . $row['verification_status'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No students found in students table!</p>";
}

// Check if the admin dashboard query works
echo "<h4>Testing Admin Dashboard Query:</h4>";
$admin_query = "
    SELECT 
        u.id, 
        u.full_name, 
        u.email, 
        u.created_at as registration_date,
        s.phone, 
        s.university, 
        s.faculty, 
        s.degree_program, 
        s.year_of_study, 
        s.expected_graduation_year,
        s.gpa, 
        s.areas_of_interest,
        s.verification_status,
        s.created_at as profile_created
    FROM users u 
    LEFT JOIN students s ON u.id = s.id 
    WHERE u.role = 'student' 
    ORDER BY u.created_at DESC
";

$result = $conn->query($admin_query);
if ($result->num_rows > 0) {
    echo "<p style='color: green;'>Admin query working! Found " . $result->num_rows . " students.</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>University</th><th>Status</th><th>Registered</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . ($row['university'] ?? 'Not set') . "</td>";
        echo "<td>" . ($row['verification_status'] ?? 'Not set') . "</td>";
        echo "<td>" . $row['registration_date'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>Admin query found no results!</p>";
}

echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li><a href='student_register.php'>Register a new student</a> to test the process</li>";
echo "<li><a href='admin_students.php'>Go to Admin Students page</a> to see if they appear</li>";
echo "<li><a href='login.php'>Login page</a> to test student login</li>";
echo "</ul>";
?>