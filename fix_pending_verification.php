<?php
// Quick fix for pending verification count
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Quick Fix: Pending Verification Count</h3>";

// Check current state
$current_stats = $conn->query("
    SELECT 
        COUNT(*) as total_students,
        SUM(CASE WHEN s.verification_status = 'pending' THEN 1 ELSE 0 END) as pending_students,
        SUM(CASE WHEN s.verification_status IS NULL OR s.verification_status = '' THEN 1 ELSE 0 END) as null_status
    FROM users u 
    LEFT JOIN students s ON u.id = s.id 
    WHERE u.role = 'student'
");

$stats = $current_stats->fetch_assoc();

echo "<h4>Current Status:</h4>";
echo "<p>Total Students: " . $stats['total_students'] . "</p>";
echo "<p>Pending Students: " . $stats['pending_students'] . "</p>";
echo "<p>Students with NULL/empty status: " . $stats['null_status'] . "</p>";

if ($stats['total_students'] == 0) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>❌ No Students Found</h4>";
    echo "<p>You need to register some students first!</p>";
    echo "<p><a href='register.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Register New Student</a></p>";
    echo "</div>";
} elseif ($stats['null_status'] > 0) {
    echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>⚠️ Found Students with Missing Verification Status</h4>";
    echo "<p>There are " . $stats['null_status'] . " students with NULL or empty verification_status.</p>";
    echo "<p>Fixing this will make them appear in 'Pending Verification'...</p>";
    
    // Fix the NULL statuses
    $fix_result = $conn->query("UPDATE students SET verification_status = 'pending' WHERE verification_status IS NULL OR verification_status = ''");
    
    if ($fix_result) {
        $affected = $conn->affected_rows;
        echo "<p style='color: green;'>✅ Successfully updated $affected student records to 'pending' status!</p>";
        
        // Check new stats
        $new_stats = $conn->query("
            SELECT 
                SUM(CASE WHEN s.verification_status = 'pending' THEN 1 ELSE 0 END) as pending_students
            FROM users u 
            LEFT JOIN students s ON u.id = s.id 
            WHERE u.role = 'student'
        ");
        $new_data = $new_stats->fetch_assoc();
        
        echo "<p><strong>New Pending Verification Count: " . $new_data['pending_students'] . "</strong></p>";
        echo "</div>";
    } else {
        echo "<p style='color: red;'>❌ Error updating records: " . $conn->error . "</p>";
        echo "</div>";
    }
} elseif ($stats['pending_students'] == 0) {
    echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>ℹ️ All Students Already Processed</h4>";
    echo "<p>All existing students have been approved or rejected. No pending verifications.</p>";
    echo "<p>To see pending verifications, you need to:</p>";
    echo "<ul>";
    echo "<li>Register new students, or</li>";
    echo "<li>Change some approved/rejected students back to pending</li>";
    echo "</ul>";
    
    echo "<p><strong>Quick Actions:</strong></p>";
    echo "<p>";
    echo "<a href='register.php' style='background: #28a745; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; margin-right: 10px;'>Register New Student</a>";
    echo "<a href='create_test_student.php' style='background: #ffc107; color: black; padding: 10px 15px; text-decoration: none; border-radius: 5px;'>Create Test Student</a>";
    echo "</p>";
    echo "</div>";
} else {
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h4>✅ Everything Looks Good!</h4>";
    echo "<p>You have " . $stats['pending_students'] . " students pending verification.</p>";
    echo "<p>If the admin dashboard still shows 0, try refreshing the page or clearing browser cache.</p>";
    echo "</div>";
}

// Show current pending students
if ($stats['pending_students'] > 0) {
    echo "<h4>Current Pending Students:</h4>";
    $pending_list = $conn->query("
        SELECT u.full_name, u.email, s.university, s.degree_program
        FROM users u 
        LEFT JOIN students s ON u.id = s.id 
        WHERE u.role = 'student' AND s.verification_status = 'pending'
        ORDER BY u.created_at DESC
    ");
    
    if ($pending_list->num_rows > 0) {
        echo "<table border='1' cellpadding='5' style='width: 100%;'>";
        echo "<tr><th>Name</th><th>Email</th><th>University</th><th>Degree Program</th></tr>";
        while ($row = $pending_list->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['email']) . "</td>";
            echo "<td>" . htmlspecialchars($row['university'] ?? 'Not specified') . "</td>";
            echo "<td>" . htmlspecialchars($row['degree_program'] ?? 'Not specified') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<a href='admin_students.php' style='background: #007bff; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-size: 18px;'>🔗 Go to Admin Students Dashboard</a>";
echo "</div>";

$conn->close();
?>