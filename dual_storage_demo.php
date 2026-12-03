<?php
/**
 * Demonstration: Dual Storage Strategy
 * 1. Store data in users table FIRST
 * 2. Store ALL data (including user data) in clients/lawyers tables
 */

require_once 'classes/DatabasePDO.php';
require_once 'classes/User.php';
require_once 'classes/Client.php';
require_once 'classes/Lawyer.php';

try {
    $database = new DatabasePDO();
    $db = $database->getConnection();

    echo "<!DOCTYPE html><html><head><title>Dual Storage Strategy Demo</title></head><body>\n";
    echo "<h1>Dual Storage Strategy: Users Table First, Then Related Tables</h1>\n";

    // Check if the required columns exist in clients and lawyers tables
    echo "<h2>1. Table Structure Check</h2>\n";
    
    // Check clients table structure
    echo "<h3>Clients Table Structure:</h3>\n";
    $stmt = $db->prepare("DESCRIBE clients");
    $stmt->execute();
    $clientsColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>\n";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>\n";
    foreach ($clientsColumns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    // Check if user columns exist in clients table
    $hasUserColumns = false;
    foreach ($clientsColumns as $column) {
        if (in_array($column['Field'], ['full_name', 'email', 'password'])) {
            $hasUserColumns = true;
            break;
        }
    }
    
    if (!$hasUserColumns) {
        echo "<p style='color: red;'>⚠️ User columns (full_name, email, password) not found in clients table.</p>\n";
        echo "<p>Run the SQL script: <code>add_user_columns_to_related_tables.sql</code></p>\n";
    } else {
        echo "<p style='color: green;'>✅ User columns found in clients table.</p>\n";
    }

    echo "<hr>\n";

    // Demo 1: Create new client with dual storage
    echo "<h2>2. Create New Client - Dual Storage Demo</h2>\n";
    
    $client = new Client($db);
    
    $userData = [
        'full_name' => 'Dual Storage Client ' . date('H:i:s'),
        'email' => 'dualclient_' . time() . '@example.com',
        'password' => password_hash('password123', PASSWORD_DEFAULT)
    ];
    
    $clientData = [
        'nic' => '199' . rand(1000000, 9999999) . 'V',
        'dob' => '1990-06-15',
        'gender' => 'Male',
        'phone' => '077' . rand(1000000, 9999999),
        'address' => '456 Dual Storage Street',
        'city' => 'Galle'
    ];
    
    echo "<h3>Data to be stored:</h3>\n";
    echo "<p><strong>User Data (goes to users table first):</strong></p>\n";
    echo "<pre>" . json_encode($userData, JSON_PRETTY_PRINT) . "</pre>\n";
    echo "<p><strong>Client Data (goes to clients table with user data copied):</strong></p>\n";
    echo "<pre>" . json_encode($clientData, JSON_PRETTY_PRINT) . "</pre>\n";
    
    if ($hasUserColumns && $client->createClient($userData, $clientData)) {
        echo "<p style='color: green;'>✅ Client created successfully with dual storage!</p>\n";
        echo "<p>Client ID: {$client->id}</p>\n";
        
        // Show data in users table
        echo "<h4>Data in Users Table:</h4>\n";
        $userStmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $userStmt->execute([':id' => $client->id]);
        $userRow = $userStmt->fetch(PDO::FETCH_ASSOC);
        echo "<pre>" . json_encode($userRow, JSON_PRETTY_PRINT) . "</pre>\n";
        
        // Show data in clients table
        echo "<h4>Data in Clients Table (includes copied user data):</h4>\n";
        $clientStmt = $db->prepare("SELECT * FROM clients WHERE id = :id");
        $clientStmt->execute([':id' => $client->id]);
        $clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);
        echo "<pre>" . json_encode($clientRow, JSON_PRETTY_PRINT) . "</pre>\n";
        
        // Demonstrate update with dual storage
        echo "<h3>Update Client Profile - Dual Storage Update</h3>\n";
        
        $updateData = [
            'full_name' => 'Updated Dual Client ' . date('H:i:s'),
            'email' => 'updated_dual_' . time() . '@example.com',
            'phone' => '078' . rand(1000000, 9999999),
            'city' => 'Kandy Updated'
        ];
        
        echo "<p><strong>Update Data:</strong></p>\n";
        echo "<pre>" . json_encode($updateData, JSON_PRETTY_PRINT) . "</pre>\n";
        
        $result = $client->updateProfileEnhanced($updateData);
        
        if ($result['success']) {
            echo "<p style='color: green;'>✅ {$result['message']}</p>\n";
            
            // Show updated data in users table
            echo "<h4>Updated Data in Users Table:</h4>\n";
            $userStmt = $db->prepare("SELECT * FROM users WHERE id = :id");
            $userStmt->execute([':id' => $client->id]);
            $updatedUserRow = $userStmt->fetch(PDO::FETCH_ASSOC);
            echo "<pre>" . json_encode($updatedUserRow, JSON_PRETTY_PRINT) . "</pre>\n";
            
            // Show updated data in clients table
            echo "<h4>Updated Data in Clients Table (user data copied):</h4>\n";
            $clientStmt = $db->prepare("SELECT * FROM clients WHERE id = :id");
            $clientStmt->execute([':id' => $client->id]);
            $updatedClientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);
            echo "<pre>" . json_encode($updatedClientRow, JSON_PRETTY_PRINT) . "</pre>\n";
            
        } else {
            echo "<p style='color: red;'>❌ {$result['message']}</p>\n";
        }
        
    } else {
        if (!$hasUserColumns) {
            echo "<p style='color: red;'>❌ Cannot create client - missing user columns in clients table</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Failed to create client</p>\n";
        }
    }
    
    echo "<hr>\n";

    // Demo 2: Show comparison of data access methods
    echo "<h2>3. Data Access Comparison</h2>\n";
    
    if ($hasUserColumns) {
        echo "<h3>Method 1: Query Users Table Only</h3>\n";
        $stmt = $db->prepare("SELECT * FROM users WHERE role = 'client' ORDER BY created_at DESC LIMIT 3");
        $stmt->execute();
        $usersOnly = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . json_encode($usersOnly, JSON_PRETTY_PRINT) . "</pre>\n";
        
        echo "<h3>Method 2: Query Clients Table Only (has all data)</h3>\n";
        $stmt = $db->prepare("SELECT * FROM clients ORDER BY created_at DESC LIMIT 3");
        $stmt->execute();
        $clientsOnly = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . json_encode($clientsOnly, JSON_PRETTY_PRINT) . "</pre>\n";
        
        echo "<h3>Method 3: JOIN Query (traditional approach)</h3>\n";
        $stmt = $db->prepare("
            SELECT u.*, c.nic, c.dob, c.gender, c.phone, c.address, c.city
            FROM users u 
            INNER JOIN clients c ON u.id = c.id 
            WHERE u.role = 'client' 
            ORDER BY u.created_at DESC 
            LIMIT 3
        ");
        $stmt->execute();
        $joinedData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<pre>" . json_encode($joinedData, JSON_PRETTY_PRINT) . "</pre>\n";
    }

    echo "<hr>\n";

    echo "<h2>4. Benefits of Dual Storage Strategy</h2>\n";
    echo "<ul>\n";
    echo "<li><strong>Faster Queries:</strong> No need for JOINs when querying client/lawyer data</li>\n";
    echo "<li><strong>Data Redundancy:</strong> User data available in both tables for backup</li>\n";
    echo "<li><strong>Simplified Queries:</strong> Can query clients table directly for all data</li>\n";
    echo "<li><strong>Backward Compatibility:</strong> Existing code can still work with JOINs</li>\n";
    echo "<li><strong>Data Integrity:</strong> Users table remains the authoritative source</li>\n";
    echo "</ul>\n";

    echo "<h2>5. Storage Process Summary</h2>\n";
    echo "<ol>\n";
    echo "<li><strong>Step 1:</strong> Insert user data into <code>users</code> table</li>\n";
    echo "<li><strong>Step 2:</strong> Copy user data + add role-specific data to <code>clients</code>/<code>lawyers</code> table</li>\n";
    echo "<li><strong>Step 3:</strong> Updates modify both tables to keep data synchronized</li>\n";
    echo "</ol>\n";

    echo "</body></html>\n";

} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error</h2>\n";
    echo "<p>Database Error: " . $e->getMessage() . "</p>\n";
    echo "<p>Make sure to run the SQL script to add user columns to clients and lawyers tables.</p>\n";
}
?>