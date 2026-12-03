<?php
require_once 'classes/Database.php';
$db = new Database();
$conn = $db->getConnection();

echo "=== Checking users table ===\n";
$result = $conn->query("SELECT id, full_name, email, role FROM users WHERE role = 'client' LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "User ID: {$row['id']}, Name: {$row['full_name']}, Email: {$row['email']}, Role: {$row['role']}\n";
    }
} else {
    echo "Error checking users: " . $conn->error . "\n";
}

echo "\n=== Checking clients table ===\n";
// Check if clients table exists and structure
$result = $conn->query("DESCRIBE clients");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "Column: {$row['Field']}, Type: {$row['Type']}, Key: {$row['Key']}\n";
    }
    
    // Check actual client records
    echo "\nActual client records:\n";
    $result2 = $conn->query("SELECT * FROM clients LIMIT 5");
    if ($result2) {
        while ($row = $result2->fetch_assoc()) {
            echo "Client ID: {$row['id']}\n";
        }
    }
} else {
    echo "Clients table might not exist or error: " . $conn->error . "\n";
}

echo "\n=== Checking appointments table foreign key ===\n";
$result = $conn->query("SHOW CREATE TABLE appointments");
if ($result) {
    $row = $result->fetch_assoc();
    echo $row['Create Table'] . "\n";
} else {
    echo "Error checking appointments table: " . $conn->error . "\n";
}
?>