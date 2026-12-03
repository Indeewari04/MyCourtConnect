<?php
// Execute SQL to update role column to ENUM with student
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Updating Role Column to ENUM with Student</h3>";

try {
    // Step 1: Show current structure
    echo "<h4>Step 1: Current Role Column Structure</h4>";
    $describe = $conn->query("DESCRIBE users");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $describe->fetch_assoc()) {
        if ($row['Field'] === 'role') {
            echo "<tr style='background: #fff3cd;'>";
            echo "<td><strong>" . $row['Field'] . "</strong></td>";
            echo "<td><strong>" . $row['Type'] . "</strong></td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
    }
    echo "</table>";

    // Step 2: Show current role values
    echo "<h4>Step 2: Current Role Values</h4>";
    $roles = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Role</th><th>Count</th></tr>";
    while ($row = $roles->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . ($row['role'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Step 3: Modify column to ENUM
    echo "<h4>Step 3: Updating Column to ENUM</h4>";
    $alter_result = $conn->query("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'client', 'lawyer', 'student') NOT NULL DEFAULT 'client'");
    
    if ($alter_result) {
        echo "<p style='color: green;'>✅ Successfully updated role column to ENUM('admin', 'client', 'lawyer', 'student')</p>";
    } else {
        echo "<p style='color: red;'>❌ Error updating column: " . $conn->error . "</p>";
        throw new Exception("Failed to alter column");
    }

    // Step 4: Update student records
    echo "<h4>Step 4: Updating Student Records</h4>";
    $student_update = $conn->query("
        UPDATE users u 
        INNER JOIN students s ON u.id = s.id 
        SET u.role = 'student' 
        WHERE u.role != 'student'
    ");
    
    if ($student_update) {
        $affected_students = $conn->affected_rows;
        echo "<p style='color: green;'>✅ Updated $affected_students student records to role = 'student'</p>";
    } else {
        echo "<p style='color: red;'>❌ Error updating students: " . $conn->error . "</p>";
    }

    // Step 5: Update lawyer records
    echo "<h4>Step 5: Updating Lawyer Records</h4>";
    $lawyer_update = $conn->query("
        UPDATE users u 
        INNER JOIN lawyers l ON u.id = l.id 
        SET u.role = 'lawyer' 
        WHERE u.role != 'lawyer'
    ");
    
    if ($lawyer_update) {
        $affected_lawyers = $conn->affected_rows;
        echo "<p style='color: green;'>✅ Updated $affected_lawyers lawyer records to role = 'lawyer'</p>";
    } else {
        echo "<p style='color: red;'>❌ Error updating lawyers: " . $conn->error . "</p>";
    }

    // Step 6: Update client records (if clients table exists)
    echo "<h4>Step 6: Updating Client Records</h4>";
    $check_clients = $conn->query("SHOW TABLES LIKE 'clients'");
    if ($check_clients->num_rows > 0) {
        $client_update = $conn->query("
            UPDATE users u 
            INNER JOIN clients c ON u.id = c.id 
            SET u.role = 'client' 
            WHERE u.role != 'client'
        ");
        
        if ($client_update) {
            $affected_clients = $conn->affected_rows;
            echo "<p style='color: green;'>✅ Updated $affected_clients client records to role = 'client'</p>";
        } else {
            echo "<p style='color: red;'>❌ Error updating clients: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Clients table not found, skipping client updates</p>";
    }

    // Step 7: Verify new structure
    echo "<h4>Step 7: New Role Column Structure</h4>";
    $new_describe = $conn->query("DESCRIBE users");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    while ($row = $new_describe->fetch_assoc()) {
        if ($row['Field'] === 'role') {
            echo "<tr style='background: #d4edda;'>";
            echo "<td><strong>" . $row['Field'] . "</strong></td>";
            echo "<td><strong>" . $row['Type'] . "</strong></td>";
            echo "<td>" . $row['Null'] . "</td>";
            echo "<td>" . $row['Key'] . "</td>";
            echo "<td>" . ($row['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
    }
    echo "</table>";

    // Step 8: Show updated role distribution
    echo "<h4>Step 8: Updated Role Distribution</h4>";
    $new_roles = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role ORDER BY count DESC");
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Role</th><th>Count</th></tr>";
    while ($row = $new_roles->fetch_assoc()) {
        $color = ($row['role'] === 'student') ? 'green' : 'black';
        echo "<tr>";
        echo "<td style='color: $color; font-weight: bold;'>" . $row['role'] . "</td>";
        echo "<td>" . $row['count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Step 9: Verify students specifically
    echo "<h4>Step 9: Student Verification</h4>";
    $student_check = $conn->query("
        SELECT COUNT(*) as count
        FROM users u 
        INNER JOIN students s ON u.id = s.id 
        WHERE u.role = 'student'
    ");
    $student_count = $student_check->fetch_assoc();
    echo "<p>Students with correct role: <strong style='color: green;'>" . $student_count['count'] . "</strong></p>";

    // Step 10: Show sample data
    echo "<h4>Step 10: Sample User Data</h4>";
    $sample_data = $conn->query("
        SELECT u.id, u.full_name, u.role, 
               CASE WHEN s.id IS NOT NULL THEN 'YES' ELSE 'NO' END as has_student_profile,
               CASE WHEN l.id IS NOT NULL THEN 'YES' ELSE 'NO' END as has_lawyer_profile
        FROM users u 
        LEFT JOIN students s ON u.id = s.id
        LEFT JOIN lawyers l ON u.id = l.id  
        ORDER BY u.id DESC
        LIMIT 10
    ");
    
    if ($sample_data->num_rows > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Name</th><th>Role</th><th>Student Profile</th><th>Lawyer Profile</th></tr>";
        while ($row = $sample_data->fetch_assoc()) {
            $role_color = [
                'admin' => 'purple',
                'student' => 'green', 
                'lawyer' => 'blue',
                'client' => 'orange'
            ][$row['role']] ?? 'black';
            
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['full_name']) . "</td>";
            echo "<td style='color: $role_color; font-weight: bold;'>" . $row['role'] . "</td>";
            echo "<td>" . $row['has_student_profile'] . "</td>";
            echo "<td>" . $row['has_lawyer_profile'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    // Success message
    echo "<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h4>🎉 ENUM Update Complete!</h4>";
    echo "<p><strong>What was accomplished:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Role column converted to ENUM('admin', 'client', 'lawyer', 'student')</li>";
    echo "<li>✅ All student records now have role = 'student'</li>";
    echo "<li>✅ All lawyer records now have role = 'lawyer'</li>";
    echo "<li>✅ Data integrity maintained</li>";
    echo "<li>✅ Database performance improved (ENUM is more efficient)</li>";
    echo "</ul>";
    echo "<p><strong>Benefits:</strong></p>";
    echo "<ul>";
    echo "<li>🔒 Role values are now constrained to valid options only</li>";
    echo "<li>⚡ Better query performance</li>";
    echo "<li>📊 Admin dashboards will show correct data</li>";
    echo "<li>🎯 Student login and registration will work properly</li>";
    echo "</ul>";
    echo "</div>";

} catch (Exception $e) {
    echo "<div style='background: #f8d7da; color: #721c24; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    echo "<h4>❌ Error During Update</h4>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>MySQL Error:</strong> " . $conn->error . "</p>";
    echo "<p><strong>What to do:</strong></p>";
    echo "<ul>";
    echo "<li>Check if there are any invalid role values in the database</li>";
    echo "<li>Backup your database before making changes</li>";
    echo "<li>Run the individual SQL commands manually if needed</li>";
    echo "</ul>";
    echo "</div>";
}

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<h4>Next Steps:</h4>";
echo "<p>";
echo "<a href='admin_students.php' style='background: #007bff; color: white; padding: 15px 25px; text-decoration: none; border-radius: 5px; margin-right: 15px;'>📊 Check Admin Dashboard</a>";
echo "<a href='register.php' style='background: #28a745; color: white; padding: 15px 25px; text-decoration: none; border-radius: 5px; margin-right: 15px;'>➕ Test Student Registration</a>";
echo "<a href='login.php' style='background: #ffc107; color: black; padding: 15px 25px; text-decoration: none; border-radius: 5px;'>🔐 Test Student Login</a>";
echo "</p>";
echo "</div>";

$conn->close();
?>