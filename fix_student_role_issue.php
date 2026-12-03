<?php
// Quick fix for student role issue
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Quick Fix: Student Role Not Updating</h3>";

// Step 1: Check current state
echo "<h4>Step 1: Current State Analysis</h4>";

$analysis_query = "
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'student') as users_with_student_role,
        (SELECT COUNT(*) FROM students) as total_students,
        (SELECT COUNT(*) 
         FROM students s 
         LEFT JOIN users u ON s.id = u.id 
         WHERE u.role != 'student' OR u.role IS NULL) as students_wrong_role
";

$analysis = $conn->query($analysis_query)->fetch_assoc();

echo "<table border='1' cellpadding='10' style='margin: 15px 0;'>";
echo "<tr><th>Metric</th><th>Count</th><th>Status</th></tr>";
echo "<tr>";
echo "<td>Users with role 'student'</td>";
echo "<td>" . $analysis['users_with_student_role'] . "</td>";
echo "<td>" . ($analysis['users_with_student_role'] > 0 ? '✅' : '❌') . "</td>";
echo "</tr>";
echo "<tr>";
echo "<td>Total student profiles</td>";
echo "<td>" . $analysis['total_students'] . "</td>";
echo "<td>" . ($analysis['total_students'] > 0 ? '✅' : '❌') . "</td>";
echo "</tr>";
echo "<tr>";
echo "<td>Students with wrong role</td>";
echo "<td>" . $analysis['students_wrong_role'] . "</td>";
echo "<td>" . ($analysis['students_wrong_role'] == 0 ? '✅' : '❌') . "</td>";
echo "</tr>";
echo "</table>";

// Step 2: Apply appropriate fixes
if ($analysis['total_students'] == 0) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>❌ Issue: No Students Found</h4>";
    echo "<p>There are no student records in the database. You need to register students first.</p>";
    echo "<p><strong>Solutions:</strong></p>";
    echo "<ul>";
    echo "<li><a href='register.php'>Register a new student</a></li>";
    echo "<li><a href='create_test_student.php'>Create a test student</a></li>";
    echo "</ul>";
    echo "</div>";
} elseif ($analysis['students_wrong_role'] > 0) {
    echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>⚠️ Issue: Students with Wrong Role</h4>";
    echo "<p>Found " . $analysis['students_wrong_role'] . " student records where the user role is not set to 'student'.</p>";
    echo "<p>This happens when:</p>";
    echo "<ul>";
    echo "<li>Students were registered with incorrect role</li>";
    echo "<li>Role was changed after registration</li>";
    echo "<li>Data was imported incorrectly</li>";
    echo "</ul>";
    echo "</div>";
    
    // Show the problematic records
    $problem_records = $conn->query("
        SELECT s.id, u.full_name, u.email, u.role, s.university 
        FROM students s 
        LEFT JOIN users u ON s.id = u.id 
        WHERE u.role != 'student' OR u.role IS NULL
        LIMIT 10
    ");
    
    if ($problem_records->num_rows > 0) {
        echo "<h5>Problematic Records:</h5>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Current Role</th><th>University</th></tr>";
        while ($row = $problem_records->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['full_name'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($row['email'] ?? 'NULL') . "</td>";
            echo "<td style='color: red;'>" . ($row['role'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($row['university'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Apply the fix
    echo "<h4>Step 2: Applying Fix</h4>";
    echo "<p>Updating all student records to have correct role...</p>";
    
    $fix_query = "
        UPDATE users u 
        INNER JOIN students s ON u.id = s.id 
        SET u.role = 'student' 
        WHERE u.role != 'student' OR u.role IS NULL
    ";
    
    $fix_result = $conn->query($fix_query);
    
    if ($fix_result) {
        $affected = $conn->affected_rows;
        echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>✅ Fix Applied Successfully!</h4>";
        echo "<p><strong>Results:</strong></p>";
        echo "<ul>";
        echo "<li>Updated $affected user records</li>";
        echo "<li>All student records now have role = 'student'</li>";
        echo "<li>Students should now appear in admin dashboard</li>";
        echo "</ul>";
        echo "</div>";
        
        // Verify the fix
        $verify_query = $conn->query("
            SELECT COUNT(*) as fixed_count 
            FROM users u 
            INNER JOIN students s ON u.id = s.id 
            WHERE u.role = 'student'
        ");
        $verify_result = $verify_query->fetch_assoc();
        
        echo "<p><strong>Verification:</strong> " . $verify_result['fixed_count'] . " students now have correct role.</p>";
        
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h4>❌ Fix Failed</h4>";
        echo "<p>Error updating roles: " . $conn->error . "</p>";
        echo "</div>";
    }
    
} else {
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>✅ Everything Looks Good!</h4>";
    echo "<p>All student records have the correct role = 'student'.</p>";
    echo "<p>If students still don't appear in the admin dashboard, the issue might be elsewhere.</p>";
    echo "</div>";
}

// Step 3: Final verification
echo "<h4>Step 3: Final Verification</h4>";

$final_check = $conn->query("
    SELECT u.id, u.full_name, u.email, u.role, s.university, s.degree_program 
    FROM users u 
    INNER JOIN students s ON u.id = s.id 
    WHERE u.role = 'student' 
    ORDER BY u.created_at DESC 
    LIMIT 5
");

if ($final_check->num_rows > 0) {
    echo "<p style='color: green;'>✅ Current students with correct role:</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>University</th><th>Degree</th></tr>";
    while ($row = $final_check->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td style='color: green; font-weight: bold;'>" . $row['role'] . "</td>";
        echo "<td>" . htmlspecialchars($row['university'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($row['degree_program'] ?? 'N/A') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>❌ Still no students with correct role found.</p>";
}

// Step 4: Test new registration
echo "<h4>Step 4: Prevention - Ensure Future Registrations Work</h4>";
echo "<p>To prevent this issue in the future:</p>";
echo "<ul>";
echo "<li>Always use the <strong>Student Registration</strong> tab in the registration form</li>";
echo "<li>Make sure the form has <code>role='student'</code> in the hidden field</li>";
echo "<li>Verify that the StudentRegister class is setting the role correctly</li>";
echo "</ul>";

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<h4>Next Steps:</h4>";
echo "<p>";
echo "<a href='admin_students.php' style='background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin-right: 15px;'>📊 Check Admin Dashboard</a>";
echo "<a href='register.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; margin-right: 15px;'>➕ Register New Student</a>";
echo "<a href='debug_admin_statistics.php' style='background: #ffc107; color: black; padding: 15px 30px; text-decoration: none; border-radius: 5px;'>🔍 Debug Statistics</a>";
echo "</p>";
echo "</div>";

$conn->close();
?>