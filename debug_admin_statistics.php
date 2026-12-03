<?php
// Debug admin statistics issue
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Debugging Admin Statistics - Pending Verification Issue</h3>";

// Step 1: Check if we have any students at all
echo "<h4>Step 1: Check Total Students</h4>";
$total_check = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$total_row = $total_check->fetch_assoc();
echo "<p>Total students in users table: <strong>" . $total_row['count'] . "</strong></p>";

// Step 2: Check students table
echo "<h4>Step 2: Check Students Table</h4>";
$students_check = $conn->query("SELECT COUNT(*) as count FROM students");
$students_row = $students_check->fetch_assoc();
echo "<p>Total records in students table: <strong>" . $students_row['count'] . "</strong></p>";

// Step 3: Check verification statuses
echo "<h4>Step 3: Check Verification Statuses</h4>";
$status_check = $conn->query("
    SELECT 
        s.verification_status, 
        COUNT(*) as count 
    FROM students s 
    GROUP BY s.verification_status
");

if ($status_check->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Verification Status</th><th>Count</th></tr>";
    while ($row = $status_check->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . ($row['verification_status'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No verification status data found!</p>";
}

// Step 4: Run the exact same query as admin dashboard
echo "<h4>Step 4: Testing Admin Dashboard Statistics Query</h4>";
$stats_query = "
    SELECT 
        COUNT(*) as total_students,
        SUM(CASE WHEN s.verification_status = 'approved' THEN 1 ELSE 0 END) as approved_students,
        SUM(CASE WHEN s.verification_status = 'pending' THEN 1 ELSE 0 END) as pending_students,
        SUM(CASE WHEN s.verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected_students,
        AVG(s.gpa) as avg_gpa
    FROM users u 
    LEFT JOIN students s ON u.id = s.id 
    WHERE u.role = 'student'
";

$stats_result = $conn->query($stats_query);
if ($stats_result) {
    $stats = $stats_result->fetch_assoc();
    echo "<p>Admin dashboard query results:</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Statistic</th><th>Value</th></tr>";
    echo "<tr><td>Total Students</td><td>" . ($stats['total_students'] ?? '0') . "</td></tr>";
    echo "<tr><td>Approved Students</td><td>" . ($stats['approved_students'] ?? '0') . "</td></tr>";
    echo "<tr><td>Pending Students</td><td style='color: " . (($stats['pending_students'] ?? 0) > 0 ? 'green' : 'red') . ";'>" . ($stats['pending_students'] ?? '0') . "</td></tr>";
    echo "<tr><td>Rejected Students</td><td>" . ($stats['rejected_students'] ?? '0') . "</td></tr>";
    echo "<tr><td>Average GPA</td><td>" . number_format($stats['avg_gpa'] ?? 0, 2) . "</td></tr>";
    echo "</table>";
} else {
    echo "<p style='color: red;'>Error running stats query: " . $conn->error . "</p>";
}

// Step 5: Check for orphaned records
echo "<h4>Step 5: Check for Data Inconsistencies</h4>";

// Users without student records
$orphaned_users = $conn->query("
    SELECT u.id, u.full_name, u.email 
    FROM users u 
    LEFT JOIN students s ON u.id = s.id 
    WHERE u.role = 'student' AND s.id IS NULL
");

if ($orphaned_users->num_rows > 0) {
    echo "<p style='color: orange;'>⚠️ Found " . $orphaned_users->num_rows . " users with role 'student' but no student profile:</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>User ID</th><th>Name</th><th>Email</th></tr>";
    while ($row = $orphaned_users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: green;'>✅ No orphaned user records found.</p>";
}

// Students without user records
$orphaned_students = $conn->query("
    SELECT s.id 
    FROM students s 
    LEFT JOIN users u ON s.id = u.id 
    WHERE u.id IS NULL
");

if ($orphaned_students->num_rows > 0) {
    echo "<p style='color: orange;'>⚠️ Found " . $orphaned_students->num_rows . " student records without corresponding user records.</p>";
} else {
    echo "<p style='color: green;'>✅ No orphaned student records found.</p>";
}

// Step 6: Show detailed student data
echo "<h4>Step 6: Detailed Student Records</h4>";
$detailed_query = $conn->query("
    SELECT 
        u.id, 
        u.full_name, 
        u.email, 
        u.role,
        s.verification_status,
        s.university,
        s.degree_program,
        u.created_at
    FROM users u 
    LEFT JOIN students s ON u.id = s.id 
    WHERE u.role = 'student' 
    ORDER BY u.created_at DESC 
    LIMIT 10
");

if ($detailed_query->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Verification</th><th>University</th><th>Degree</th><th>Created</th></tr>";
    while ($row = $detailed_query->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>" . $row['role'] . "</td>";
        echo "<td style='color: " . (($row['verification_status'] === 'pending') ? 'orange' : (($row['verification_status'] === 'approved') ? 'green' : 'red')) . ";'>" . ($row['verification_status'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['university'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['degree_program'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>No detailed student records found.</p>";
}

// Step 7: Quick fix suggestions
echo "<h4>Step 7: Quick Fix Actions</h4>";
echo "<p><strong>Possible Issues & Solutions:</strong></p>";

if (($stats['total_students'] ?? 0) == 0) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>Issue:</strong> No students found at all<br>";
    echo "<strong>Solution:</strong> <a href='create_test_student.php'>Create test student</a> or <a href='register.php'>register new student</a>";
    echo "</div>";
} elseif (($stats['pending_students'] ?? 0) == 0) {
    echo "<div style='background: #fff3cd; color: #856404; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "<strong>Issue:</strong> No pending students found<br>";
    echo "<strong>Possible causes:</strong><br>";
    echo "• All students are already approved/rejected<br>";
    echo "• Student records have NULL verification_status<br>";
    echo "• Registration process not setting verification_status correctly<br>";
    echo "<strong>Solutions:</strong><br>";
    echo "• <a href='register.php'>Register new student</a><br>";
    echo "• Run fix query below to set missing verification_status";
    echo "</div>";
    
    echo "<p><strong>Fix Query (click to run):</strong></p>";
    echo "<form method='POST' style='margin: 10px 0;'>";
    echo "<input type='hidden' name='action' value='fix_null_status'>";
    echo "<button type='submit' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px;'>Update NULL verification_status to 'pending'</button>";
    echo "</form>";
}

// Handle fix action
if ($_POST['action'] ?? '' === 'fix_null_status') {
    $fix_result = $conn->query("UPDATE students SET verification_status = 'pending' WHERE verification_status IS NULL OR verification_status = ''");
    if ($fix_result) {
        $affected = $conn->affected_rows;
        echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "✅ Fixed $affected student records with NULL/empty verification_status";
        echo "</div>";
        echo "<p><a href='admin_students.php'>🔗 Check Admin Dashboard Now</a></p>";
    } else {
        echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "❌ Error fixing verification_status: " . $conn->error;
        echo "</div>";
    }
}

echo "<p><strong>Quick Links:</strong></p>";
echo "<p>";
echo "<a href='admin_students.php' style='background: #007bff; color: white; padding: 8px 16px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Admin Dashboard</a>";
echo "<a href='register.php' style='background: #28a745; color: white; padding: 8px 16px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Register Student</a>";
echo "<a href='create_test_student.php' style='background: #ffc107; color: black; padding: 8px 16px; text-decoration: none; border-radius: 5px;'>Create Test Student</a>";
echo "</p>";

$conn->close();
?>