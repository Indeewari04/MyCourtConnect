<?php
// Simple debug page for student dashboard
if (session_status() === PHP_SESSION_NONE) session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<!DOCTYPE html><html><head><title>Student Debug</title></head><body>";
echo "<h1>Student Dashboard Debug</h1>";

echo "<h2>Session Information:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    echo "<p><strong>User ID:</strong> " . $_SESSION['user_id'] . "</p>";
    echo "<p><strong>Role:</strong> " . $_SESSION['role'] . "</p>";
    
    if ($_SESSION['role'] === 'student') {
        echo "<p style='color: green;'>✅ Student session is valid</p>";
        echo "<p><a href='student_dashboard.php'>Try Student Dashboard</a></p>";
    } else {
        echo "<p style='color: red;'>❌ Not a student role (role: " . $_SESSION['role'] . ")</p>";
    }
} else {
    echo "<p style='color: red;'>❌ No valid session found</p>";
    echo "<p><a href='login.php'>Please login first</a></p>";
}

// Check database connection
require_once __DIR__.'/classes/Database.php';
try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Check if user exists in database
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->bind_param('i', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        
        if ($user) {
            echo "<h3>User Database Record:</h3>";
            echo "<pre>";
            print_r($user);
            echo "</pre>";
        } else {
            echo "<p style='color: red;'>❌ User not found in database</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</body></html>";
?>