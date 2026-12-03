<?php
// Migration to add student_id to appointments table
require_once 'classes/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== Adding student_id column to appointments table ===\n";

// First check if student_id column already exists
$result = $conn->query("SHOW COLUMNS FROM appointments LIKE 'student_id'");
if ($result && $result->num_rows > 0) {
    echo "student_id column already exists!\n";
} else {
    // Add student_id column - nullable since existing appointments are client appointments
    $sql = "ALTER TABLE appointments ADD COLUMN student_id INT(11) NULL AFTER client_id";
    if ($conn->query($sql)) {
        echo "Successfully added student_id column\n";
        
        // Add foreign key constraint
        $fk_sql = "ALTER TABLE appointments ADD CONSTRAINT fk_appointments_student 
                   FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE";
        if ($conn->query($fk_sql)) {
            echo "Successfully added foreign key constraint for student_id\n";
        } else {
            echo "Error adding foreign key: " . $conn->error . "\n";
        }
        
        // Modify client_id to be nullable too for consistency
        $modify_sql = "ALTER TABLE appointments MODIFY client_id INT(11) NULL";
        if ($conn->query($modify_sql)) {
            echo "Successfully modified client_id to be nullable\n";
        } else {
            echo "Error modifying client_id: " . $conn->error . "\n";
        }
        
    } else {
        echo "Error adding column: " . $conn->error . "\n";
    }
}

echo "\n=== Updated appointments table structure ===\n";
$result = $conn->query("DESCRIBE appointments");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "Column: {$row['Field']}, Type: {$row['Type']}, Null: {$row['Null']}, Key: {$row['Key']}\n";
    }
}

echo "\n=== Migration complete ===\n";
?>