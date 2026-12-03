<?php
// Simple web-based database migration for case tracker
require_once __DIR__ . '/classes/Database.php';

echo "<h2>Database Migration for Case Tracker</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if case_tracker table exists
    $result = $conn->query("SHOW TABLES LIKE 'case_tracker'");
    if ($result->num_rows == 0) {
        echo "<p style='color: red;'>Error: case_tracker table doesn't exist. Please create it first.</p>";
        exit;
    }
    
    echo "<p>✓ case_tracker table exists</p>";
    
    // Check and add columns if they don't exist
    $columns_to_add = [
        'case_type' => [
            'sql' => "ALTER TABLE case_tracker ADD COLUMN case_type VARCHAR(100) DEFAULT NULL",
            'check' => "SHOW COLUMNS FROM case_tracker LIKE 'case_type'"
        ],
        'court_name' => [
            'sql' => "ALTER TABLE case_tracker ADD COLUMN court_name VARCHAR(255) DEFAULT NULL", 
            'check' => "SHOW COLUMNS FROM case_tracker LIKE 'court_name'"
        ],
        'created_by' => [
            'sql' => "ALTER TABLE case_tracker ADD COLUMN created_by ENUM('lawyer', 'client') DEFAULT 'lawyer'",
            'check' => "SHOW COLUMNS FROM case_tracker LIKE 'created_by'"
        ]
    ];
    
    foreach ($columns_to_add as $column => $info) {
        // Check if column exists
        $result = $conn->query($info['check']);
        if ($result->num_rows == 0) {
            // Column doesn't exist, add it
            if ($conn->query($info['sql'])) {
                echo "<p style='color: green;'>✓ Added column: $column</p>";
            } else {
                echo "<p style='color: red;'>✗ Error adding column $column: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>✓ Column $column already exists</p>";
        }
    }
    
    echo "<h3>Migration Complete!</h3>";
    echo "<p><a href='client_dashboard.php'>Go to Client Dashboard</a></p>";
    echo "<p><a href='lawyer_dashboard.php'>Go to Lawyer Dashboard</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>