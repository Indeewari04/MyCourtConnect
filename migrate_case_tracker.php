<?php
// Database migration helper for client case tracker
require_once __DIR__ . '/classes/Database.php';

function addCaseTrackerColumns() {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if case_tracker table exists
    $result = $conn->query("SHOW TABLES LIKE 'case_tracker'");
    if ($result->num_rows == 0) {
        echo "case_tracker table doesn't exist. Please create it first.\n";
        return false;
    }
    
    // Check and add columns if they don't exist
    $columns_to_add = [
        'case_type' => "ALTER TABLE case_tracker ADD COLUMN case_type VARCHAR(100) DEFAULT NULL",
        'court_name' => "ALTER TABLE case_tracker ADD COLUMN court_name VARCHAR(255) DEFAULT NULL",
        'created_by' => "ALTER TABLE case_tracker ADD COLUMN created_by ENUM('lawyer', 'client') DEFAULT 'lawyer'"
    ];
    
    foreach ($columns_to_add as $column => $sql) {
        // Check if column exists
        $result = $conn->query("SHOW COLUMNS FROM case_tracker LIKE '$column'");
        if ($result->num_rows == 0) {
            // Column doesn't exist, add it
            if ($conn->query($sql)) {
                echo "Added column: $column\n";
            } else {
                echo "Error adding column $column: " . $conn->error . "\n";
            }
        } else {
            echo "Column $column already exists\n";
        }
    }
    
    return true;
}

// Run the migration
if (php_sapi_name() === 'cli') {
    addCaseTrackerColumns();
} else {
    echo "This script should be run from command line or you can call addCaseTrackerColumns() function manually.";
}
?>