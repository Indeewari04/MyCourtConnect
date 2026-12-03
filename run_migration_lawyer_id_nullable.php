<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'classes/Database.php';

echo "<h2>Database Migration - Make lawyer_id Nullable</h2>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "<p>Connected to database successfully.</p>";
    
    // Check current state of lawyer_id column
    $result = $conn->query("DESCRIBE case_tracker");
    $columns = $result->fetch_all(MYSQLI_ASSOC);
    
    $lawyerIdColumn = null;
    foreach ($columns as $column) {
        if ($column['Field'] === 'lawyer_id') {
            $lawyerIdColumn = $column;
            break;
        }
    }
    
    if ($lawyerIdColumn) {
        echo "<p>Current lawyer_id column state: Null=" . $lawyerIdColumn['Null'] . "</p>";
        
        if ($lawyerIdColumn['Null'] === 'NO') {
            echo "<p>Making lawyer_id column nullable...</p>";
            
            $sql = "ALTER TABLE case_tracker MODIFY lawyer_id INT(11) NULL";
            
            if ($conn->query($sql)) {
                echo "<p style='color: green;'>✓ Successfully made lawyer_id column nullable!</p>";
                
                // Verify the change
                $result = $conn->query("DESCRIBE case_tracker");
                $columns = $result->fetch_all(MYSQLI_ASSOC);
                
                foreach ($columns as $column) {
                    if ($column['Field'] === 'lawyer_id') {
                        echo "<p>Updated lawyer_id column state: Null=" . $column['Null'] . "</p>";
                        break;
                    }
                }
            } else {
                echo "<p style='color: red;'>✗ Error making lawyer_id nullable: " . $conn->error . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ lawyer_id column is already nullable. No action needed.</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ lawyer_id column not found in case_tracker table!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='client_dashboard.php'>← Back to Client Dashboard</a>";
echo "<br><a href='lawyer_dashboard.php'>← Back to Lawyer Dashboard</a>";
?>