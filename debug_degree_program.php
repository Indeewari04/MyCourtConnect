<?php
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "<h3>Checking degree_program Field Issue</h3>";

// Check the students table structure
echo "<h4>Students Table Structure:</h4>";
$result = $conn->query("DESCRIBE students");
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td style='color: " . (strpos($row['Type'], 'varchar') !== false ? 'green' : 'red') . ";'>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// Check current student data
echo "<h4>Current Student degree_program Values:</h4>";
$result = $conn->query("SELECT id, degree_program, faculty, university FROM students ORDER BY id DESC LIMIT 10");
if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>degree_program</th><th>faculty</th><th>university</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td style='color: " . ($row['degree_program'] == '0' || empty($row['degree_program']) ? 'red' : 'green') . ";'>" . ($row['degree_program'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['faculty'] ?? 'NULL') . "</td>";
        echo "<td>" . ($row['university'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No student records found.</p>";
}

echo "<h4>Test Update Query:</h4>";
// Test if we can update the field manually
$test_result = $conn->query("SELECT id FROM students LIMIT 1");
if ($test_result->num_rows > 0) {
    $test_row = $test_result->fetch_assoc();
    $test_id = $test_row['id'];
    
    $update_stmt = $conn->prepare("UPDATE students SET degree_program = ? WHERE id = ?");
    $test_degree = "Bachelor of Laws (LLB) - Test Update";
    $update_stmt->bind_param("si", $test_degree, $test_id);
    
    if ($update_stmt->execute()) {
        echo "<p style='color: green;'>✅ Manual update successful for ID $test_id</p>";
        
        // Check if it was actually updated
        $check_stmt = $conn->prepare("SELECT degree_program FROM students WHERE id = ?");
        $check_stmt->bind_param("i", $test_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $updated_row = $result->fetch_assoc();
        
        echo "<p>Updated value: <strong>" . ($updated_row['degree_program'] ?? 'NULL') . "</strong></p>";
        $check_stmt->close();
    } else {
        echo "<p style='color: red;'>❌ Manual update failed: " . $conn->error . "</p>";
    }
    $update_stmt->close();
}

$conn->close();
?>