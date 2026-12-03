<?php
// Debug appointments functionality
require_once 'classes/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== Appointments Table Structure ===\n";
$result = $conn->query("DESCRIBE appointments");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "Column: {$row['Field']}, Type: {$row['Type']}, Null: {$row['Null']}, Key: {$row['Key']}, Default: {$row['Default']}\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

echo "\n=== Current Appointments ===\n";
$result = $conn->query("SELECT * FROM appointments LIMIT 10");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

echo "\n=== Students who could make appointments ===\n";
$result = $conn->query("SELECT id, full_name, email FROM users WHERE role = 'student' LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "Student ID: {$row['id']}, Name: {$row['full_name']}, Email: {$row['email']}\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

echo "\n=== Lawyers who could receive appointments ===\n";
$result = $conn->query("SELECT id, full_name, email FROM users WHERE role = 'lawyer' LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "Lawyer ID: {$row['id']}, Name: {$row['full_name']}, Email: {$row['email']}\n";
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

echo "\n=== Check if apprenticeship_requests table exists ===\n";
$result = $conn->query("SHOW TABLES LIKE 'apprenticeship_requests'");
if ($result && $result->num_rows > 0) {
    echo "apprenticeship_requests table exists\n";
    
    $result = $conn->query("SELECT * FROM apprenticeship_requests LIMIT 10");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            print_r($row);
        }
    }
} else {
    echo "apprenticeship_requests table does not exist\n";
}
?>