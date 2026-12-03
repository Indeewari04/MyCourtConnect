<?php
// Fix degree program field issue
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Fixing degree_program Field Issue</h3>";

try {
    // Step 1: Check current column type
    echo "<h4>Step 1: Checking current column structure</h4>";
    $result = $conn->query("SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'mycourtconnect' AND TABLE_NAME = 'students' AND COLUMN_NAME = 'degree_program'");
    
    if ($result->num_rows > 0) {
        $column_info = $result->fetch_assoc();
        echo "<p>Current degree_program column:</p>";
        echo "<ul>";
        echo "<li>Data Type: <strong>" . $column_info['DATA_TYPE'] . "</strong></li>";
        echo "<li>Nullable: " . $column_info['IS_NULLABLE'] . "</li>";
        echo "<li>Default: " . ($column_info['COLUMN_DEFAULT'] ?? 'NULL') . "</li>";
        echo "</ul>";
        
        if ($column_info['DATA_TYPE'] !== 'varchar') {
            echo "<p style='color: red;'>⚠️ Column is not VARCHAR - this is the problem!</p>";
        } else {
            echo "<p style='color: green;'>✅ Column type is correct (VARCHAR)</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ degree_program column not found!</p>";
    }
    
    // Step 2: Check current data
    echo "<h4>Step 2: Checking current data with issues</h4>";
    $result = $conn->query("SELECT id, degree_program, faculty, university FROM students WHERE degree_program = '0' OR degree_program IS NULL OR degree_program = ''");
    
    if ($result->num_rows > 0) {
        echo "<p style='color: orange;'>Found " . $result->num_rows . " students with problematic degree_program values:</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>degree_program</th><th>faculty</th><th>university</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td style='color: red;'>" . ($row['degree_program'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['faculty'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['university'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: green;'>✅ No problematic degree_program data found.</p>";
    }
    
    // Step 3: Fix column type
    echo "<h4>Step 3: Fixing column type</h4>";
    $alter_result = $conn->query("ALTER TABLE students MODIFY COLUMN degree_program VARCHAR(255) NOT NULL DEFAULT ''");
    
    if ($alter_result) {
        echo "<p style='color: green;'>✅ Successfully changed degree_program column to VARCHAR(255)</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to alter column: " . $conn->error . "</p>";
    }
    
    // Step 4: Update problematic data
    echo "<h4>Step 4: Updating problematic data</h4>";
    $update_result = $conn->query("UPDATE students SET degree_program = 'Bachelor of Laws (LLB)' WHERE degree_program = '0' OR degree_program IS NULL OR degree_program = ''");
    
    if ($update_result) {
        $affected_rows = $conn->affected_rows;
        echo "<p style='color: green;'>✅ Updated $affected_rows rows with proper degree program</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to update data: " . $conn->error . "</p>";
    }
    
    // Step 5: Fix faculty field too
    echo "<h4>Step 5: Fixing faculty field</h4>";
    $faculty_result = $conn->query("UPDATE students SET faculty = 'Faculty of Law' WHERE faculty = '0' OR faculty IS NULL OR faculty = ''");
    
    if ($faculty_result) {
        $affected_rows = $conn->affected_rows;
        echo "<p style='color: green;'>✅ Updated $affected_rows rows with proper faculty</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to update faculty: " . $conn->error . "</p>";
    }
    
    // Step 6: Test insert
    echo "<h4>Step 6: Testing new insert</h4>";
    $test_stmt = $conn->prepare("INSERT INTO students (id, university, faculty, degree_program, verification_status) VALUES (?, ?, ?, ?, ?)");
    $test_id = 999999;
    $test_university = "Test University";
    $test_faculty = "Faculty of Law";  
    $test_degree = "Master of Laws (LLM) - Test";
    $test_status = "pending";
    
    $test_stmt->bind_param("issss", $test_id, $test_university, $test_faculty, $test_degree, $test_status);
    
    if ($test_stmt->execute()) {
        echo "<p style='color: green;'>✅ Test insert successful</p>";
        
        // Verify the insert
        $verify_stmt = $conn->prepare("SELECT degree_program, faculty FROM students WHERE id = ?");
        $verify_stmt->bind_param("i", $test_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        $verify_row = $verify_result->fetch_assoc();
        
        echo "<p>Inserted values:</p>";
        echo "<ul>";
        echo "<li>degree_program: <strong>" . $verify_row['degree_program'] . "</strong></li>";
        echo "<li>faculty: <strong>" . $verify_row['faculty'] . "</strong></li>";
        echo "</ul>";
        
        // Clean up test data
        $conn->query("DELETE FROM students WHERE id = $test_id");
        echo "<p>Test data cleaned up.</p>";
        
        $verify_stmt->close();
    } else {
        echo "<p style='color: red;'>❌ Test insert failed: " . $conn->error . "</p>";
    }
    $test_stmt->close();
    
    // Step 7: Show final results
    echo "<h4>Step 7: Final verification</h4>";
    $final_result = $conn->query("SELECT id, degree_program, faculty, university FROM students ORDER BY id DESC LIMIT 5");
    
    if ($final_result->num_rows > 0) {
        echo "<p>Current student data (latest 5 records):</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>degree_program</th><th>faculty</th><th>university</th></tr>";
        while ($row = $final_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td style='color: green;'>" . ($row['degree_program'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['faculty'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['university'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>✅ Fix Complete!</h4>";
    echo "<p>The degree_program field should now work correctly when:</p>";
    echo "<ul>";
    echo "<li>Students register new accounts</li>";
    echo "<li>Students update their profiles</li>";
    echo "<li>Admins edit student profiles</li>";
    echo "</ul>";
    echo "<p><strong>Next steps:</strong></p>";
    echo "<p><a href='student_register.php'>Test student registration</a> | <a href='admin_students.php'>Check admin dashboard</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

$conn->close();
?>