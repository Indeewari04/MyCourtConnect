<?php
/**
 * Practical Examples: Writing User Data to Related Tables
 * Common scenarios for updating user information across tables
 */

require_once 'classes/DatabasePDO.php';
require_once 'classes/Client.php';
require_once 'classes/Lawyer.php';

// Function to demonstrate client data writing
function demonstrateClientDataWriting($db) {
    echo "<h2>Client Data Writing Examples</h2>\n";
    
    // Find or create a test client
    $stmt = $db->prepare("SELECT id FROM users WHERE role = 'client' LIMIT 1");
    $stmt->execute();
    $clientRow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$clientRow) {
        echo "<p>No clients found. Creating test client first...</p>\n";
        
        $client = new Client($db);
        $userData = [
            'full_name' => 'Test Client User',
            'email' => 'testclient_' . time() . '@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT)
        ];
        $clientData = [
            'nic' => '199012345678',
            'dob' => '1990-05-15',
            'gender' => 'Male',
            'phone' => '0771234567',
            'address' => '123 Test Street',
            'city' => 'Colombo'
        ];
        
        if ($client->createClient($userData, $clientData)) {
            echo "<p style='color: green;'>✅ Test client created with ID: {$client->id}</p>\n";
            $clientId = $client->id;
        } else {
            echo "<p style='color: red;'>❌ Failed to create test client</p>\n";
            return;
        }
    } else {
        $clientId = $clientRow['id'];
    }
    
    // Load the client
    $client = new Client($db, $clientId);
    
    echo "<h3>Scenario 1: Update Client Profile (Users + Clients Tables)</h3>\n";
    echo "<p><strong>Before Update:</strong></p>\n";
    $beforeProfile = $client->getProfile();
    echo "<pre>" . json_encode($beforeProfile, JSON_PRETTY_PRINT) . "</pre>\n";
    
    // Update client profile
    $updateData = [
        'full_name' => 'Updated Client Name ' . date('H:i:s'),
        'email' => 'updated_' . time() . '@newdomain.com',
        'phone' => '0779876543',
        'city' => 'Kandy',
        'address' => '456 New Address',
        'gender' => 'Female'
    ];
    
    $result = $client->updateProfileEnhanced($updateData);
    
    if ($result['success']) {
        echo "<p style='color: green;'>✅ {$result['message']}</p>\n";
        echo "<p><strong>After Update:</strong></p>\n";
        $afterProfile = $client->getProfile();
        echo "<pre>" . json_encode($afterProfile, JSON_PRETTY_PRINT) . "</pre>\n";
        
        // Show what changed
        echo "<h4>Changes Made:</h4>\n";
        echo "<ul>\n";
        foreach ($updateData as $field => $newValue) {
            $oldValue = $beforeProfile[$field] ?? 'NULL';
            if ($oldValue != $newValue) {
                echo "<li><strong>$field:</strong> '$oldValue' → '$newValue'</li>\n";
            }
        }
        echo "</ul>\n";
    } else {
        echo "<p style='color: red;'>❌ {$result['message']}</p>\n";
    }
}

// Function to demonstrate lawyer data writing
function demonstrateLawyerDataWriting($db) {
    echo "<h2>Lawyer Data Writing Examples</h2>\n";
    
    // Find or create a test lawyer
    $stmt = $db->prepare("SELECT id FROM users WHERE role = 'lawyer' LIMIT 1");
    $stmt->execute();
    $lawyerRow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$lawyerRow) {
        echo "<p>No lawyers found. Creating test lawyer first...</p>\n";
        
        $lawyer = new Lawyer($db);
        $userData = [
            'full_name' => 'Test Lawyer User',
            'email' => 'testlawyer_' . time() . '@lawfirm.com',
            'password' => password_hash('lawyerpass123', PASSWORD_DEFAULT)
        ];
        $lawyerData = [
            'gender' => 'Male',
            'nic' => '198512345678',
            'dob' => '1985-03-20',
            'phone' => '0112345678',
            'bar_membership_no' => 'BAR' . rand(1000, 9999),
            'practice_type' => 'Criminal Law',
            'primary_courts' => 'High Court Colombo',
            'approved' => 0
        ];
        
        if ($lawyer->createLawyer($userData, $lawyerData)) {
            echo "<p style='color: green;'>✅ Test lawyer created with ID: {$lawyer->id}</p>\n";
            $lawyerId = $lawyer->id;
        } else {
            echo "<p style='color: red;'>❌ Failed to create test lawyer</p>\n";
            return;
        }
    } else {
        $lawyerId = $lawyerRow['id'];
    }
    
    // Load the lawyer
    $lawyer = new Lawyer($db, $lawyerId);
    
    echo "<h3>Scenario 1: Update Lawyer Profile (Users + Lawyers Tables)</h3>\n";
    echo "<p><strong>Before Update:</strong></p>\n";
    $beforeProfile = $lawyer->getProfile();
    echo "<pre>" . json_encode($beforeProfile, JSON_PRETTY_PRINT) . "</pre>\n";
    
    // Update lawyer profile
    $updateData = [
        'full_name' => 'Updated Lawyer Name ' . date('H:i:s'),
        'email' => 'updatedlawyer_' . time() . '@lawfirm.com',
        'phone' => '0117654321',
        'practice_type' => 'Corporate & Commercial Law',
        'primary_courts' => 'Commercial High Court',
        'approved' => 1
    ];
    
    if ($lawyer->updateProfile($updateData)) {
        echo "<p style='color: green;'>✅ Lawyer profile updated successfully</p>\n";
        echo "<p><strong>After Update:</strong></p>\n";
        $afterProfile = $lawyer->getProfile();
        echo "<pre>" . json_encode($afterProfile, JSON_PRETTY_PRINT) . "</pre>\n";
        
        // Show what changed
        echo "<h4>Changes Made:</h4>\n";
        echo "<ul>\n";
        foreach ($updateData as $field => $newValue) {
            $oldValue = $beforeProfile[$field] ?? 'NULL';
            if ($oldValue != $newValue) {
                echo "<li><strong>$field:</strong> '$oldValue' → '$newValue'</li>\n";
            }
        }
        echo "</ul>\n";
    } else {
        echo "<p style='color: red;'>❌ Failed to update lawyer profile</p>\n";
    }
    
    echo "<h3>Scenario 2: Update Lawyer Approval Status</h3>\n";
    $approvalResult = $lawyer->updateApprovalStatus(1);
    if ($approvalResult) {
        echo "<p style='color: green;'>✅ Lawyer approval status updated</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Failed to update approval status</p>\n";
    }
}

// Function to show data relationships
function showDataRelationships($db) {
    echo "<h2>Current Data Relationships</h2>\n";
    
    echo "<h3>Users Table with Related Data</h3>\n";
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.full_name,
            u.email,
            u.role,
            u.created_at,
            CASE 
                WHEN u.role = 'client' THEN c.phone
                WHEN u.role = 'lawyer' THEN l.phone
                ELSE NULL
            END as phone,
            CASE 
                WHEN u.role = 'client' THEN c.city
                WHEN u.role = 'lawyer' THEN l.bar_membership_no
                ELSE NULL
            END as role_specific_info
        FROM users u
        LEFT JOIN clients c ON u.id = c.id AND u.role = 'client'
        LEFT JOIN lawyers l ON u.id = l.id AND u.role = 'lawyer'
        ORDER BY u.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='5' style='width: 100%; border-collapse: collapse;'>\n";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Phone</th><th>Role-Specific Info</th><th>Created</th>";
    echo "</tr>\n";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>" . ucfirst($user['role']) . "</td>";
        echo "<td>{$user['phone']}</td>";
        echo "<td>";
        if ($user['role'] == 'client') {
            echo "City: {$user['role_specific_info']}";
        } elseif ($user['role'] == 'lawyer') {
            echo "Bar No: {$user['role_specific_info']}";
        }
        echo "</td>";
        echo "<td>{$user['created_at']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
}

try {
    // Initialize database
    $database = new DatabasePDO();
    $db = $database->getConnection();

    echo "<!DOCTYPE html>\n<html><head><title>User Data Writing Examples</title></head><body>\n";
    echo "<h1>User Data Writing to Related Tables - Practical Examples</h1>\n";

    // Run demonstrations
    demonstrateClientDataWriting($db);
    echo "<hr>\n";
    
    demonstrateLawyerDataWriting($db);
    echo "<hr>\n";
    
    showDataRelationships($db);
    
    echo "<hr>\n";
    echo "<h2>Summary</h2>\n";
    echo "<p>This demonstration shows how the inheritance pattern allows you to:</p>\n";
    echo "<ul>\n";
    echo "<li><strong>Store base user data</strong> in the <code>users</code> table</li>\n";
    echo "<li><strong>Store role-specific data</strong> in <code>clients</code> and <code>lawyers</code> tables</li>\n";
    echo "<li><strong>Update both tables</strong> simultaneously using transactions</li>\n";
    echo "<li><strong>Query combined data</strong> using JOINs for complete profiles</li>\n";
    echo "</ul>\n";
    
    echo "<p><em>All operations maintain data integrity and referential consistency.</em></p>\n";
    
    echo "</body></html>\n";

} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error</h2>\n";
    echo "<p>Database Error: " . $e->getMessage() . "</p>\n";
    echo "<p>Stack Trace:</p><pre>" . $e->getTraceAsString() . "</pre>\n";
}
?>