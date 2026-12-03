<?php
// ==================================
// User Data Helper Functions for Dashboards
// ==================================

/**
 * Get complete user data for a client from both clients and users tables
 * Tries clients table first (with duplicated data), falls back to users table
 */
function getCompleteClientInfo(mysqli $conn, int $clientId): array {
    $out = [];
    
    // First, try to get complete data from clients table (with duplicated user data)
    $stmt = $conn->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $clientId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $out = $row;
            
            // If we have complete user data in clients table, return it
            if (!empty($out['full_name']) && !empty($out['email'])) {
                $stmt->close();
                return $out;
            }
        }
        $stmt->close();
    }
    
    // If clients table doesn't have complete user data, get it from users table
    $userStmt = $conn->prepare("SELECT id, full_name, email, password, role, created_at FROM users WHERE id = ? AND role = 'client' LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param('i', $clientId);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        if ($userData = $userRes->fetch_assoc()) {
            // Merge user data with client data (user data takes priority for core fields)
            $out['id'] = $userData['id'];
            $out['full_name'] = $userData['full_name'];
            $out['email'] = $userData['email'];
            $out['password'] = $userData['password'];
            $out['role'] = $userData['role'];
            if (empty($out['created_at'])) {
                $out['created_at'] = $userData['created_at'];
            }
        }
        $userStmt->close();
    }
    
    return $out;
}

/**
 * Get complete user data for a lawyer from both lawyers and users tables
 * Tries lawyers table first (with duplicated data), falls back to users table
 */
function getCompleteLawyerInfo(mysqli $conn, int $lawyerId): array {
    $out = [];
    
    // First, try to get complete data from lawyers table (with duplicated user data)
    $stmt = $conn->prepare("SELECT * FROM lawyers WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $lawyerId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $out = $row;
            
            // If we have complete user data in lawyers table, return it
            if (!empty($out['full_name']) && !empty($out['email'])) {
                $stmt->close();
                return $out;
            }
        }
        $stmt->close();
    }
    
    // If lawyers table doesn't have complete user data, get it from users table
    $userStmt = $conn->prepare("SELECT id, full_name, email, password, role, created_at FROM users WHERE id = ? AND role = 'lawyer' LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param('i', $lawyerId);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        if ($userData = $userRes->fetch_assoc()) {
            // Merge user data with lawyer data (user data takes priority for core fields)
            $out['id'] = $userData['id'];
            $out['full_name'] = $userData['full_name'];
            $out['email'] = $userData['email'];
            $out['password'] = $userData['password'];
            $out['role'] = $userData['role'];
            if (empty($out['created_at'])) {
                $out['created_at'] = $userData['created_at'];
            }
        }
        $userStmt->close();
    }
    
    return $out;
}

/**
 * Get user's full name from either role-specific table or users table
 */
function getUserFullName(mysqli $conn, int $userId, string $role): string {
    $tableName = ($role === 'client') ? 'clients' : 'lawyers';
    
    // Try role-specific table first
    $stmt = $conn->prepare("SELECT full_name FROM $tableName WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $row = $res->fetch_assoc();
            if ($row && !empty($row['full_name'])) {
                $stmt->close();
                return $row['full_name'];
            }
        }
        $stmt->close();
    }
    
    // Fall back to users table
    $userStmt = $conn->prepare("SELECT full_name FROM users WHERE id = ? AND role = ? LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param('is', $userId, $role);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        if ($userRes) {
            $userRow = $userRes->fetch_assoc();
            if ($userRow && !empty($userRow['full_name'])) {
                $userStmt->close();
                return $userRow['full_name'];
            }
        }
        $userStmt->close();
    }
    
    return ucfirst($role) . " #$userId";
}

/**
 * Get user's email from either role-specific table or users table
 */
function getUserEmail(mysqli $conn, int $userId, string $role): string {
    $tableName = ($role === 'client') ? 'clients' : 'lawyers';
    
    // Try role-specific table first
    $stmt = $conn->prepare("SELECT email FROM $tableName WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res) {
            $row = $res->fetch_assoc();
            if ($row && !empty($row['email'])) {
                $stmt->close();
                return $row['email'];
            }
        }
        $stmt->close();
    }
    
    // Fall back to users table
    $userStmt = $conn->prepare("SELECT email FROM users WHERE id = ? AND role = ? LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param('is', $userId, $role);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        if ($userRes) {
            $userRow = $userRes->fetch_assoc();
            if ($userRow && !empty($userRow['email'])) {
                $userStmt->close();
                return $userRow['email'];
            }
        }
        $userStmt->close();
    }
    
    return '';
}

/**
 * Check if user data exists in role-specific table, if not get from users table
 * This helps identify if data duplication is working properly
 */
function getUserDataStatus(mysqli $conn, int $userId, string $role): array {
    $tableName = ($role === 'client') ? 'clients' : 'lawyers';
    $status = [
        'has_role_table_data' => false,
        'has_user_table_data' => false,
        'data_duplicated' => false,
        'full_name_source' => null,
        'email_source' => null
    ];
    
    // Check role-specific table
    $stmt = $conn->prepare("SELECT full_name, email FROM $tableName WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $status['has_role_table_data'] = true;
            if (!empty($row['full_name'])) $status['full_name_source'] = $tableName;
            if (!empty($row['email'])) $status['email_source'] = $tableName;
        }
        $stmt->close();
    }
    
    // Check users table
    $userStmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ? AND role = ? LIMIT 1");
    if ($userStmt) {
        $userStmt->bind_param('is', $userId, $role);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        if ($userRow = $userRes->fetch_assoc()) {
            $status['has_user_table_data'] = true;
            if (!$status['full_name_source'] && !empty($userRow['full_name'])) {
                $status['full_name_source'] = 'users';
            }
            if (!$status['email_source'] && !empty($userRow['email'])) {
                $status['email_source'] = 'users';
            }
        }
        $userStmt->close();
    }
    
    $status['data_duplicated'] = ($status['full_name_source'] === $tableName && $status['email_source'] === $tableName);
    
    return $status;
}

?>