<?php
/**
 * Simple example showing how to use users table data with related tables
 * This demonstrates the inheritance pattern implementation
 */

require_once 'classes/DatabasePDO.php';

try {
    // Get PDO connection
    $database = new DatabasePDO();
    $db = $database->getConnection();

    echo "<h1>MyCourtConnect - Users Table with Related Data</h1>\n";

    // 1. Show all users from users table
    echo "<h2>1. All Users (from users table)</h2>\n";
    $stmt = $db->prepare("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC");
    $stmt->execute();
    $users = $stmt->fetchAll();

    echo "<table border='1' cellpadding='5'>\n";
    echo "<tr><th>ID</th><th>Full Name</th><th>Email</th><th>Role</th><th>Created At</th></tr>\n";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>" . ucfirst($user['role']) . "</td>";
        echo "<td>{$user['created_at']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n\n";

    // 2. Show clients with their related data (users + clients tables)
    echo "<h2>2. Clients with Related Data (users JOIN clients)</h2>\n";
    $stmt = $db->prepare("
        SELECT 
            u.id, u.full_name, u.email, u.created_at,
            c.nic, c.dob, c.gender, c.phone, c.address, c.city
        FROM users u
        INNER JOIN clients c ON u.id = c.id
        WHERE u.role = 'client'
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $clients = $stmt->fetchAll();

    echo "<table border='1' cellpadding='5'>\n";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>NIC</th><th>Phone</th><th>City</th><th>Gender</th></tr>\n";
    foreach ($clients as $client) {
        echo "<tr>";
        echo "<td>{$client['id']}</td>";
        echo "<td>{$client['full_name']}</td>";
        echo "<td>{$client['email']}</td>";
        echo "<td>{$client['nic']}</td>";
        echo "<td>{$client['phone']}</td>";
        echo "<td>{$client['city']}</td>";
        echo "<td>{$client['gender']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n\n";

    // 3. Show lawyers with their related data (users + lawyers tables)
    echo "<h2>3. Lawyers with Related Data (users JOIN lawyers)</h2>\n";
    $stmt = $db->prepare("
        SELECT 
            u.id, u.full_name, u.email, u.created_at,
            l.gender, l.nic, l.phone, l.bar_membership_no, l.approved, l.practice_type
        FROM users u
        INNER JOIN lawyers l ON u.id = l.id
        WHERE u.role = 'lawyer'
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $lawyers = $stmt->fetchAll();

    echo "<table border='1' cellpadding='5'>\n";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Bar Number</th><th>Phone</th><th>Practice Type</th><th>Status</th></tr>\n";
    foreach ($lawyers as $lawyer) {
        $status = $lawyer['approved'] ? 'Approved' : 'Pending';
        echo "<tr>";
        echo "<td>{$lawyer['id']}</td>";
        echo "<td>{$lawyer['full_name']}</td>";
        echo "<td>{$lawyer['email']}</td>";
        echo "<td>{$lawyer['bar_membership_no']}</td>";
        echo "<td>{$lawyer['phone']}</td>";
        echo "<td>{$lawyer['practice_type']}</td>";
        echo "<td>{$status}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n\n";

    // 4. Show all users with their role-specific data in one query
    echo "<h2>4. All Users with Role-Specific Data (LEFT JOIN approach)</h2>\n";
    $stmt = $db->prepare("
        SELECT 
            u.id,
            u.full_name,
            u.email,
            u.role,
            u.created_at,
            -- Client-specific fields (will be NULL for non-clients)
            c.nic as client_nic,
            c.phone as client_phone,
            c.city as client_city,
            -- Lawyer-specific fields (will be NULL for non-lawyers)
            l.bar_membership_no as lawyer_bar_no,
            l.phone as lawyer_phone,
            l.approved as lawyer_approved
        FROM users u
        LEFT JOIN clients c ON u.id = c.id AND u.role = 'client'
        LEFT JOIN lawyers l ON u.id = l.id AND u.role = 'lawyer'
        ORDER BY u.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $allUsersWithData = $stmt->fetchAll();

    echo "<table border='1' cellpadding='5'>\n";
    echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Role-Specific Info</th></tr>\n";
    foreach ($allUsersWithData as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['full_name']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>" . ucfirst($user['role']) . "</td>";
        echo "<td>";
        
        if ($user['role'] == 'client') {
            echo "NIC: {$user['client_nic']}, Phone: {$user['client_phone']}, City: {$user['client_city']}";
        } elseif ($user['role'] == 'lawyer') {
            $status = $user['lawyer_approved'] ? 'Approved' : 'Pending';
            echo "Bar No: {$user['lawyer_bar_no']}, Phone: {$user['lawyer_phone']}, Status: {$status}";
        } else {
            echo "Admin user";
        }
        
        echo "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n\n";

    // 5. Statistics
    echo "<h2>5. Database Statistics</h2>\n";
    
    // Count users by role
    $stmt = $db->prepare("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $stmt->execute();
    $roleStats = $stmt->fetchAll();
    
    echo "<p><strong>User Count by Role:</strong></p>\n";
    echo "<ul>\n";
    foreach ($roleStats as $stat) {
        echo "<li>" . ucfirst($stat['role']) . ": {$stat['count']} users</li>\n";
    }
    echo "</ul>\n";

    // Show total records in each table
    $tables = ['users', 'clients', 'lawyers'];
    echo "<p><strong>Table Record Counts:</strong></p>\n";
    echo "<ul>\n";
    foreach ($tables as $table) {
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM $table");
        $stmt->execute();
        $count = $stmt->fetch()['count'];
        echo "<li>$table: $count records</li>\n";
    }
    echo "</ul>\n";

    echo "<hr>\n";
    echo "<p><em>This demonstrates how the inheritance pattern uses the 'users' table as the base table with role-specific data in 'clients' and 'lawyers' tables.</em></p>\n";

} catch (Exception $e) {
    echo "<h2>Error:</h2>\n";
    echo "<p style='color: red;'>Database Error: " . $e->getMessage() . "</p>\n";
    echo "<p>Make sure:</p>\n";
    echo "<ul>\n";
    echo "<li>Your database server is running</li>\n";
    echo "<li>Database configuration in DatabasePDO.php is correct</li>\n";
    echo "<li>The inheritance migration scripts have been executed</li>\n";
    echo "<li>Tables 'users', 'clients', and 'lawyers' exist</li>\n";
    echo "</ul>\n";
}
?>