<?php
/**
 * Demonstration: Writing User Table Data to Related Tables
 * This shows how to sync and write specific user data to clients/lawyers tables
 */

require_once 'classes/DatabasePDO.php';
require_once 'classes/User.php';
require_once 'classes/Client.php';
require_once 'classes/Lawyer.php';

try {
    // Get PDO connection
    $database = new DatabasePDO();
    $db = $database->getConnection();

    echo "<h1>User Table Data Writing to Related Tables</h1>\n";

    // Example 1: Update user data and sync to related table
    echo "<h2>1. Update User Profile and Sync to Related Table</h2>\n";
    
    // Find first client
    $stmt = $db->prepare("SELECT id FROM users WHERE role = 'client' LIMIT 1");
    $stmt->execute();
    $clientRow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($clientRow) {
        $client = new Client($db, $clientRow['id']);
        
        echo "<p><strong>Before Update:</strong></p>\n";
        $profileBefore = $client->getProfile();
        echo "<pre>" . json_encode($profileBefore, JSON_PRETTY_PRINT) . "</pre>\n";
        
        // Update client profile (writes to both users and clients tables)
        $updateData = [
            'full_name' => 'Updated Client Name ' . date('H:i:s'),
            'email' => 'updated_client_' . time() . '@example.com',
            'phone' => '0771234567',
            'city' => 'Updated City',
            'gender' => 'Male'
        ];
        
        $result = $client->updateProfileEnhanced($updateData);
        
        if ($result['success']) {
            echo "<p style='color: green;'>✅ {$result['message']}</p>\n";
            
            echo "<p><strong>After Update:</strong></p>\n";
            $profileAfter = $client->getProfile();
            echo "<pre>" . json_encode($profileAfter, JSON_PRETTY_PRINT) . "</pre>\n";
        } else {
            echo "<p style='color: red;'>❌ {$result['message']}</p>\n";
        }
    }

    echo "<hr>\n";

    // Example 2: Write specific user columns to related table columns
    echo "<h2>2. Map User Columns to Related Table Columns</h2>\n";
    
    // Find first lawyer
    $stmt = $db->prepare("SELECT id FROM users WHERE role = 'lawyer' LIMIT 1");
    $stmt->execute();
    $lawyerRow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($lawyerRow) {
        $lawyer = new Lawyer($db, $lawyerRow['id']);
        
        echo "<p><strong>Lawyer Before Column Mapping:</strong></p>\n";
        $lawyerBefore = $lawyer->getProfile();
        echo "<pre>" . json_encode($lawyerBefore, JSON_PRETTY_PRINT) . "</pre>\n";
        
        // Define column mapping: user_table_column => lawyer_table_column
        $columnMapping = [
            'full_name' => 'full_name_copy',  // This would need to exist in lawyers table
            'email' => 'email_copy',          // This would need to exist in lawyers table
            'created_at' => 'user_created_at' // This would need to exist in lawyers table
        ];
        
        // Note: This would only work if these columns exist in lawyers table
        echo "<p><em>Note: Column mapping demonstration (would need additional columns in lawyers table)</em></p>\n";
        echo "<p>Column mapping would be: " . json_encode($columnMapping, JSON_PRETTY_PRINT) . "</p>\n";
    }

    echo "<hr>\n";

    // Example 3: Show actual data synchronization methods
    echo "<h2>3. Data Synchronization Examples</h2>\n";
    
    echo "<h3>A. Update Lawyer with Multiple Data Points</h3>\n";
    
    if ($lawyerRow) {
        $lawyer = new Lawyer($db, $lawyerRow['id']);
        
        // Update lawyer with comprehensive data
        $lawyerUpdateData = [
            'full_name' => 'Updated Lawyer ' . date('H:i:s'),
            'email' => 'lawyer_' . time() . '@lawfirm.com',
            'phone' => '0112345678',
            'bar_membership_no' => 'BAR' . rand(1000, 9999),
            'practice_type' => 'Corporate Law',
            'approved' => 1
        ];
        
        if ($lawyer->updateProfile($lawyerUpdateData)) {
            echo "<p style='color: green;'>✅ Lawyer profile updated successfully</p>\n";
            
            $updatedProfile = $lawyer->getProfile();
            echo "<p><strong>Updated Lawyer Profile:</strong></p>\n";
            echo "<pre>" . json_encode($updatedProfile, JSON_PRETTY_PRINT) . "</pre>\n";
        } else {
            echo "<p style='color: red;'>❌ Failed to update lawyer profile</p>\n";
        }
    }

    echo "<hr>\n";

    // Example 4: Show complete data flow
    echo "<h2>4. Complete Data Flow Example</h2>\n";
    
    echo "<h3>Data Flow Process:</h3>\n";
    echo "<ol>\n";
    echo "<li><strong>User Table</strong> - Primary data (id, full_name, email, role, created_at)</li>\n";
    echo "<li><strong>Related Tables</strong> - Role-specific data (clients: nic, phone, city | lawyers: bar_no, approved)</li>\n";
    echo "<li><strong>Updates</strong> - Both tables updated in transactions</li>\n";
    echo "<li><strong>Queries</strong> - JOINs provide complete user profiles</li>\n";
    echo "</ol>\n";

    // Show current table relationships
    echo "<h3>Current Table Data Relationships:</h3>\n";
    
    $stmt = $db->prepare("
        SELECT 
            'Client' as user_type,
            u.id,
            u.full_name as user_name,
            u.email as user_email,
            c.phone as specific_phone,
            c.city as specific_city
        FROM users u
        INNER JOIN clients c ON u.id = c.id
        WHERE u.role = 'client'
        LIMIT 3
        
        UNION ALL
        
        SELECT 
            'Lawyer' as user_type,
            u.id,
            u.full_name as user_name,
            u.email as user_email,
            l.phone as specific_phone,
            l.bar_membership_no as specific_city
        FROM users u
        INNER JOIN lawyers l ON u.id = l.id
        WHERE u.role = 'lawyer'
        LIMIT 3
    ");
    $stmt->execute();
    $relationships = $stmt->fetchAll();
    
    echo "<table border='1' cellpadding='5'>\n";
    echo "<tr><th>User Type</th><th>ID</th><th>Name (from users)</th><th>Email (from users)</th><th>Phone (from related)</th><th>Other Data (from related)</th></tr>\n";
    foreach ($relationships as $rel) {
        echo "<tr>";
        echo "<td>{$rel['user_type']}</td>";
        echo "<td>{$rel['id']}</td>";
        echo "<td>{$rel['user_name']}</td>";
        echo "<td>{$rel['user_email']}</td>";
        echo "<td>{$rel['specific_phone']}</td>";
        echo "<td>{$rel['specific_city']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";

    echo "<hr>\n";
    echo "<h2>5. Methods Available for Data Writing</h2>\n";
    
    echo "<h3>Client Class Methods:</h3>\n";
    echo "<ul>\n";
    echo "<li><code>updateProfileEnhanced()</code> - Updates both users and clients tables</li>\n";
    echo "<li><code>syncUserDataToClientTable()</code> - Syncs user data timestamps</li>\n";
    echo "<li><code>writeUserDataToColumns()</code> - Maps user columns to client columns</li>\n";
    echo "</ul>\n";

    echo "<h3>Lawyer Class Methods:</h3>\n";
    echo "<ul>\n";
    echo "<li><code>updateProfile()</code> - Updates both users and lawyers tables</li>\n";
    echo "<li><code>syncUserDataToLawyerTable()</code> - Syncs user data timestamps</li>\n";
    echo "<li><code>writeUserDataToColumns()</code> - Maps user columns to lawyer columns</li>\n";
    echo "</ul>\n";

    echo "<p><em>All methods maintain data integrity using database transactions.</em></p>\n";

} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error</h2>\n";
    echo "<p>Database Error: " . $e->getMessage() . "</p>\n";
}
?>