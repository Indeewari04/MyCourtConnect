<?php
// lawyer_dashboard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "mycourtconnect";
$port       = 3307; // Use the same port as Database.php

$conn = new mysqli($servername, $username, $password, $dbname, $port);
if ($conn->connect_errno) die("Database connection failed: " . $conn->connect_error);

// Include CaseTracker
require_once __DIR__ . '/classes/CaseTracker.php';

// Check login role first
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

// Get lawyer_id early for use in POST handling
$lawyer_id = isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
if (!$lawyer_id) die("Invalid user session.");

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['claim_case'])) {
        $case_id = (int)$_POST['case_id'];
        $caseTracker = new CaseTracker($lawyer_id);
        
        if ($caseTracker->claimCase($case_id)) {
            $_SESSION['success_message'] = "Case claimed successfully! You can now manage this case.";
        } else {
            $_SESSION['error_message'] = "Failed to claim case. It may have been claimed by another lawyer.";
        }
        header("Location: lawyer_dashboard.php");
        exit;
    }
    
    // Handle case creation
    if (isset($_POST['create_case'])) {
        $caseTracker = new CaseTracker($lawyer_id);
        $result = $caseTracker->createCase($_POST, $_FILES);
        
        if ($result === true) {
            $_SESSION['success_message'] = "Case created successfully!";
        } else {
            $_SESSION['error_message'] = is_array($result) ? implode('<br>', $result) : $result;
        }
        header("Location: lawyer_dashboard.php");
        exit;
    }
    
    // Handle apprenticeship request approval/rejection
    if (isset($_POST['apprenticeship_action'])) {
        $request_id = (int)$_POST['request_id'];
        $action = $_POST['apprenticeship_action']; // 'approve' or 'reject'
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        // Verify the request belongs to this lawyer before updating
        $verify_stmt = $conn->prepare("SELECT student_id FROM apprenticeship_requests WHERE id = ? AND lawyer_id = ? AND status = 'pending'");
        $verify_stmt->bind_param("ii", $request_id, $lawyer_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        
        if ($verify_result && $verify_row = $verify_result->fetch_assoc()) {
            $student_id = $verify_row['student_id'];
            
            // Update apprenticeship request status
            $update_stmt = $conn->prepare("UPDATE apprenticeship_requests SET status = ?, updated_at = NOW() WHERE id = ? AND lawyer_id = ?");
            $update_stmt->bind_param("sii", $status, $request_id, $lawyer_id);
            
            if ($update_stmt->execute() && $update_stmt->affected_rows > 0) {
                // Create notification for student
                $message = $status === 'approved' 
                    ? "Congratulations! Your apprenticeship request has been approved by the lawyer."
                    : "Your apprenticeship request has been rejected. Don't give up, try applying to other lawyers.";
                
                $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'student', ?, 0, NOW())");
                $notify_stmt->bind_param("is", $student_id, $message);
                $notify_stmt->execute();
                $notify_stmt->close();
                
                $success_msg = $status === 'approved' 
                    ? "Apprenticeship request approved successfully!" 
                    : "Apprenticeship request rejected successfully.";
                $_SESSION['success_message'] = $success_msg;
            } else {
                $_SESSION['error_message'] = "Failed to update apprenticeship request. Please try again.";
            }
            $update_stmt->close();
        } else {
            $_SESSION['error_message'] = "Invalid request or you don't have permission to modify this request.";
        }
        $verify_stmt->close();
        
        // Redirect with cache-busting parameter
        header("Location: lawyer_dashboard.php?t=" . time());
        exit;
    }
}

// Get lawyer name from database
$full_name = "Lawyer";
$stmt = $conn->prepare("SELECT full_name FROM users WHERE id = ? AND role = 'lawyer'");
$stmt->bind_param("i", $lawyer_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $row = $res->fetch_assoc();
    if ($row && !empty($row['full_name'])) {
        $full_name = $row['full_name'];
    }
}
$stmt->close();

// Function to get complete lawyer info from users table
function getLawyerInfo(mysqli $conn, int $lawyerId): array {
    $out = [];
    
    // Get lawyer data from users table (full_name, email, password)
    $stmt = $conn->prepare("SELECT id, full_name, email, password, role, created_at FROM users WHERE id = ? AND role = 'lawyer' LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $lawyerId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($userData = $res->fetch_assoc()) {
            $out = $userData;
        }
        $stmt->close();
    }
    
    // Also get lawyer-specific data from lawyers table
    $lawyerStmt = $conn->prepare("SELECT gender, nic, dob, phone, bar_membership_no, approved, practice_type FROM lawyers WHERE id = ? LIMIT 1");
    if ($lawyerStmt) {
        $lawyerStmt->bind_param('i', $lawyerId);
        $lawyerStmt->execute();
        $lawyerRes = $lawyerStmt->get_result();
        if ($lawyerData = $lawyerRes->fetch_assoc()) {
            // Merge lawyer-specific data with user data
            $out = array_merge($out, $lawyerData);
        }
        $lawyerStmt->close();
    }
    
    return $out;
}

// Ratings summary
$avg_rating = 0; $total_ratings = 0;
$stmt = $conn->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM ratings WHERE lawyer_id = ?");
$stmt->bind_param("i", $lawyer_id); 
$stmt->execute(); 
$res = $stmt->get_result();
if ($res && ($row = $res->fetch_assoc())) {
    $avg_rating = $row['avg_rating'] ? round($row['avg_rating'],1) : 0;
    $total_ratings = (int)$row['total'];
}
$stmt->close();
$rating_percentage = $avg_rating ? round(($avg_rating / 5) * 100) : 0;

// Feedback (latest 20)
$feedbacks = [];
$stmt = $conn->prepare("SELECT rating, review, DATE_FORMAT(created_at, '%Y-%m-%d') as created_at FROM ratings WHERE lawyer_id = ? ORDER BY id DESC LIMIT 20");
$stmt->bind_param("i", $lawyer_id); 
$stmt->execute(); 
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $feedbacks[] = $row;
$stmt->close();

// Clients & appointments - get both client and student appointments
$appointments_all = [];
$stmt = $conn->prepare("SELECT 
    a.appointment_id, 
    a.date, 
    a.time, 
    a.message, 
    a.status, 
    a.client_id, 
    a.student_id,
    CASE 
        WHEN a.client_id IS NOT NULL THEN uc.full_name
        WHEN a.student_id IS NOT NULL THEN us.full_name
    END as full_name,
    CASE 
        WHEN a.client_id IS NOT NULL THEN uc.email
        WHEN a.student_id IS NOT NULL THEN us.email
    END as email,
    CASE 
        WHEN a.client_id IS NOT NULL THEN 'Client'
        WHEN a.student_id IS NOT NULL THEN 'Student'
    END as user_type
FROM appointments a
LEFT JOIN users uc ON a.client_id = uc.id AND uc.role = 'client'
LEFT JOIN users us ON a.student_id = us.id AND us.role = 'student'
WHERE a.lawyer_id = ? AND a.status != 'Rejected'
ORDER BY a.date DESC, a.time DESC");
$stmt->bind_param("i", $lawyer_id); 
$stmt->execute(); 
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $appointments_all[] = $row;
$stmt->close();

// Keep legacy clients array for backward compatibility
$clients = array_filter($appointments_all, function($appointment) {
    return $appointment['user_type'] === 'Client';
});

// Get unassigned client-created cases
$unassigned_cases = CaseTracker::getUnassignedCases($conn);

// Get claimed cases for this lawyer (view-only)
$claimed_cases = [];
$stmt = $conn->prepare("SELECT c.*, u.full_name as client_name, u.email as client_email 
    FROM case_tracker c 
    LEFT JOIN users u ON c.client_id = u.id 
    WHERE c.lawyer_id = ? AND c.status != 'Hidden'
    ORDER BY c.created_at DESC");
$stmt->bind_param('i', $lawyer_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $claimed_cases = $res->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

// Get apprenticeship requests for this lawyer
$apprenticeship_requests = [];
$stmt = $conn->prepare("SELECT ar.*, u.full_name as student_name, u.email as student_email 
    FROM apprenticeship_requests ar 
    JOIN users u ON ar.student_id = u.id 
    WHERE ar.lawyer_id = ? AND ar.status = 'pending'
    ORDER BY ar.created_at DESC");
$stmt->bind_param('i', $lawyer_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $apprenticeship_requests = $res->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

// Get all clients for case creation form
$all_clients = [];
$stmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE role = 'client' ORDER BY full_name");
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $all_clients = $res->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

// Get unread notifications count
$unread_notifications = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND user_role = 'lawyer' AND is_read = 0");
$stmt->bind_param("i", $lawyer_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && ($row = $res->fetch_assoc())) {
    $unread_notifications = (int)$row['count'];
}
$stmt->close();

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Lawyer Dashboard — MyCourtConnect</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
    --bg-primary: #0f172a;
    --bg-secondary: #1e293b;
    --bg-tertiary: #334155;
    --accent-primary: #6366f1;
    --accent-secondary: #818cf8;
    --text-primary: #f1f5f9;
    --text-secondary: #cbd5e1;
    --text-muted: #94a3b8;
    --success: #10b981;
    --warning: #f59e0b;
    --danger: #ef4444;
    --border-radius: 12px;
    --transition: all 0.3s ease;
    --card-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: var(--bg-primary);
    color: var(--text-primary);
    line-height: 1.6;
}

/* Layout */
.dashboard-container {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
.sidebar {
    width: 260px;
    background: var(--bg-secondary);
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.3);
    padding: 1.5rem 1rem;
    position: fixed;
    height: 100vh;
    z-index: 100;
    transition: var(--transition);
    border-right: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar-header {
    display: flex;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar-header img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    margin-right: 12px;
    object-fit: cover;
}

.sidebar-header h4 {
    font-weight: 600;
    font-size: 1.1rem;
    color: var(--text-primary);
    margin: 0;
}

.sidebar-nav {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-nav li {
    margin-bottom: 0.5rem;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    padding: 0.75rem 1rem;
    color: var(--text-secondary);
    text-decoration: none;
    border-radius: 8px;
    transition: var(--transition);
    font-weight: 500;
}

.sidebar-nav a:hover, .sidebar-nav a.active {
    background: var(--accent-primary);
    color: white;
}

.sidebar-nav i {
    margin-right: 12px;
    font-size: 1.1rem;
    width: 24px;
    text-align: center;
}

/* Main Content */
.main-content {
    flex: 1;
    margin-left: 260px;
    padding: 2rem;
    background: var(--bg-primary);
}

/* Header */
.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.dashboard-header h1 {
    font-weight: 700;
    font-size: 1.8rem;
    color: var(--text-primary);
    margin: 0;
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

/* Notification */
.notification-btn {
    position: relative;
    background: none;
    border: none;
    font-size: 1.25rem;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 50%;
    transition: var(--transition);
}

.notification-btn:hover {
    background: var(--bg-tertiary);
    color: var(--accent-primary);
}

.notification-badge {
    position: absolute;
    top: 0;
    right: 0;
    background: var(--danger);
    color: white;
    font-size: 0.7rem;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* User Menu */
.user-menu {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 8px;
    transition: var(--transition);
}

.user-menu:hover {
    background: var(--bg-tertiary);
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.user-info small {
    color: var(--text-muted);
    font-size: 0.85rem;
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    transition: var(--transition);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
    border-color: var(--accent-primary);
}

.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    background: rgba(99, 102, 241, 0.2);
    color: var(--accent-primary);
}

.stat-value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.stat-label {
    color: var(--text-muted);
    font-size: 0.9rem;
}

/* Rating Card */
.rating-card {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    margin-bottom: 2rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.rating-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.rating-header h3 {
    font-weight: 600;
    color: var(--text-primary);
    margin: 0;
}

.rating-stars {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
}

.stars {
    color: var(--warning);
    font-size: 1.5rem;
}

.rating-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-right: 1rem;
}

.rating-details {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.rating-progress {
    flex: 1;
}

.progress {
    height: 8px;
    background: var(--bg-tertiary);
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 0.5rem;
}

.progress-bar {
    background: var(--warning);
}

.rating-label {
    font-size: 0.9rem;
    color: var(--text-muted);
    display: flex;
    justify-content: space-between;
}

/* Action Cards */
.action-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.action-card {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.action-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
    border-color: var(--accent-primary);
}

.action-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    background: rgba(99, 102, 241, 0.2);
    color: var(--accent-primary);
    margin-bottom: 1rem;
}

.action-card h3 {
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.action-card p {
    color: var(--text-muted);
    margin-bottom: 1.5rem;
    flex: 1;
}

.action-btn {
    background: var(--accent-primary);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    transition: var(--transition);
    text-align: center;
    text-decoration: none;
    display: inline-block;
}

.action-btn:hover {
    background: var(--accent-secondary);
    color: white;
    transform: translateY(-2px);
}

/* Clients Section */
.clients-section {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    margin-bottom: 2rem;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.section-header h2 {
    font-weight: 600;
    color: var(--text-primary);
    margin: 0;
}

.clients-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
}

.client-card {
    background: var(--bg-tertiary);
    border-radius: var(--border-radius);
    padding: 1.25rem;
    transition: var(--transition);
    border-left: 4px solid var(--accent-primary);
}

.client-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
}

.client-name {
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.client-status {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
    margin-bottom: 1rem;
}

.status-pending {
    background: rgba(245, 158, 11, 0.2);
    color: #f59e0b;
}

/* Apprenticeship Requests Section */
.apprenticeship-section {
    margin-bottom: 3rem;
}

.requests-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.request-card {
    background: var(--bg-tertiary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    transition: var(--transition);
    border-left: 4px solid #6c63ff;
    border: 1px solid rgba(108, 99, 255, 0.2);
}

.request-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(108, 99, 255, 0.2);
    border-color: #6c63ff;
}

.student-info h5 {
    color: var(--text-primary);
    font-weight: 600;
}

.request-message {
    background: rgba(108, 99, 255, 0.1);
    padding: 1rem;
    border-radius: 8px;
    border-left: 3px solid #6c63ff;
}

.request-message p {
    color: var(--text-secondary);
    line-height: 1.5;
}

.request-actions {
    display: flex;
    gap: 0.5rem;
}

.request-actions .btn {
    transition: all 0.3s ease;
}

.request-actions .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

/* Cases Section */
.cases-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.case-card {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: var(--transition);
}

.case-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    border-color: var(--accent-primary);
}

.case-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.case-header h4 {
    color: var(--accent-primary);
    font-weight: 600;
    margin: 0;
}

.case-status {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
}

.status-available {
    background: rgba(34, 197, 94, 0.2);
    color: #22c55e;
}

.case-details {
    margin-bottom: 1.5rem;
}

.detail-row {
    margin-bottom: 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.detail-row strong {
    color: var(--text-primary);
    font-weight: 600;
    font-size: 0.9rem;
}

.detail-row p {
    color: var(--text-secondary);
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.5;
}

.case-actions {
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding-top: 1rem;
}

.case-files {
    margin-top: 0.5rem;
}

.case-files .btn {
    margin-right: 0.5rem;
    font-size: 0.8rem;
}

/* Alert Styles */
.alert {
    padding: 1rem 1.25rem;
    border-radius: var(--border-radius);
    border: none;
    margin-bottom: 1.5rem;
}

.alert-success {
    background-color: rgba(34, 197, 94, 0.15);
    color: #22c55e;
    border-left: 4px solid #22c55e;
}

.alert-danger {
    background-color: rgba(239, 68, 68, 0.15);
    color: #ef4444;
    border-left: 4px solid #ef4444;
}

.btn-close {
    background: none;
    border: none;
    color: inherit;
    opacity: 0.7;
}

.btn-close:hover {
    opacity: 1;
}

.status-accepted {
    background: rgba(16, 185, 129, 0.2);
    color: #10b981;
}

.client-actions {
    display: flex;
    gap: 0.75rem;
}

.btn {
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-weight: 500;
    font-size: 0.9rem;
    transition: var(--transition);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-sm {
    padding: 0.4rem 0.8rem;
    font-size: 0.8rem;
}

.btn-primary {
    background: var(--accent-primary);
    color: white;
    border: none;
}

.btn-primary:hover {
    background: var(--accent-secondary);
    color: white;
}

.btn-outline {
    background: transparent;
    border: 1px solid var(--accent-primary);
    color: var(--accent-primary);
}

.btn-outline:hover {
    background: var(--accent-primary);
    color: white;
}

/* Feedback Section */
.feedback-section {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.feedback-list {
    max-height: 400px;
    overflow-y: auto;
}

.feedback-item {
    padding: 1rem;
    border-radius: 8px;
    background: var(--bg-tertiary);
    margin-bottom: 1rem;
    transition: var(--transition);
}

.feedback-item:hover {
    background: rgba(99, 102, 241, 0.1);
}

.feedback-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}

.feedback-stars {
    color: var(--warning);
}

.feedback-date {
    color: var(--text-muted);
    font-size: 0.85rem;
}

.feedback-content {
    color: var(--text-secondary);
    font-style: italic;
}

/* Responsive */
@media (max-width: 992px) {
    .sidebar {
        width: 80px;
        padding: 1rem 0.5rem;
    }
    
    .sidebar-header h4, .sidebar-nav span {
        display: none;
    }
    
    .sidebar-nav i {
        margin-right: 0;
    }
    
    .main-content {
        margin-left: 80px;
    }
    
    .stats-grid, .action-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .sidebar {
        display: none;
    }
    
    .main-content {
        margin-left: 0;
        padding: 1rem;
    }
    
    .dashboard-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .header-actions {
        width: 100%;
        justify-content: space-between;
    }
}

/* Utilities */
.text-center { text-align: center; }
.mb-0 { margin-bottom: 0; }
.mb-1 { margin-bottom: 0.5rem; }
.mb-2 { margin-bottom: 1rem; }
.mb-3 { margin-bottom: 1.5rem; }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }

/* Notification dropdown */
.dropdown-menu {
    border: none;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    border-radius: var(--border-radius);
    padding: 0.5rem;
    min-width: 300px;
    background: var(--bg-secondary);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.dropdown-header {
    color: var(--text-muted);
}

.dropdown-item {
    color: var(--text-primary);
    border-radius: 6px;
    transition: var(--transition);
}

.dropdown-item:hover {
    background: var(--accent-primary);
    color: white;
}

.notification-item {
    padding: 0.75rem;
    border-radius: 8px;
    margin-bottom: 0.5rem;
    transition: var(--transition);
    background: var(--bg-tertiary);
}

.notification-item:hover {
    background: rgba(99, 102, 241, 0.1);
}

.notification-item.unread {
    background: rgba(99, 102, 241, 0.2);
}

.notification-content {
    font-size: 0.9rem;
    margin-bottom: 0.25rem;
    color: var(--text-primary);
}

.notification-time {
    font-size: 0.75rem;
    color: var(--text-muted);
}

/* Scrollbar styling */
.feedback-list::-webkit-scrollbar {
    width: 8px;
}

.feedback-list::-webkit-scrollbar-track {
    background: var(--bg-tertiary);
    border-radius: 4px;
}

.feedback-list::-webkit-scrollbar-thumb {
    background: var(--accent-primary);
    border-radius: 4px;
}

.feedback-list::-webkit-scrollbar-thumb:hover {
    background: var(--accent-secondary);
}
</style>
</head>
<body>
<div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($full_name) ?>&background=6366f1&color=fff" alt="Avatar">
            <h4><?= e($full_name) ?></h4>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="#" class="active"><i class="fas fa-home"></i> <span>Dashboard</span></a></li>
            <li><a href="edit_lawyer_profile.php"><i class="fas fa-user-edit"></i> <span>Edit Profile</span></a></li>
            <li><a href="manage_appoinments.php"><i class="fas fa-calendar-check"></i> <span>Appointments</span></a></li>
            <li><a href="reports.php"><i class="fas fa-chart-line"></i> <span>Reports</span></a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Logout</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="dashboard-header">
            <h1>Dashboard Overview</h1>
            <div class="header-actions">
                <div class="dropdown">
                    <button class="notification-btn" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false" onclick="markNotificationsAsRead()">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_notifications > 0): ?>
                            <span class="notification-badge" id="notificationBadge"><?= $unread_notifications ?></span>
                        <?php endif; ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown">
                        <li><h6 class="dropdown-header">Notifications</h6></li>
                        <li class="notification-item">
                            <div class="notification-content">Loading notifications...</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center" href="#">View all</a></li>
                    </ul>
                </div>
                
                <div class="user-menu">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($full_name) ?>&background=6366f1&color=fff" alt="Avatar" class="user-avatar">
                    <div class="user-info">
                        <div class="user-name"><?= e($full_name) ?></div>
                        <small>Lawyer</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['success_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_SESSION['error_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Clients</h3>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?= count($clients) ?></div>
                <div class="stat-label">Total Clients</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <h3>Rating</h3>
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $avg_rating ?>/5</div>
                <div class="stat-label">Based on <?= $total_ratings ?> reviews</div>
            </div>
        </div>

        <!-- Unassigned Cases Section -->
        <?php if (!empty($unassigned_cases)): ?>
        <div class="section-header">
            <h2><i class="fas fa-gavel me-2"></i>Available Cases</h2>
            <p>Client-created cases waiting for lawyer assignment</p>
        </div>
        
        <div class="cases-grid">
            <?php foreach ($unassigned_cases as $case): ?>
            <div class="case-card">
                <div class="case-header">
                    <h4>Case #<?= htmlspecialchars($case['case_no']) ?></h4>
                    <span class="case-status status-available">Available</span>
                </div>
                <div class="case-details">
                    <div class="detail-row">
                        <strong>Client:</strong> <?= htmlspecialchars($case['client_name'] ?? 'Unknown') ?>
                    </div>
                    <div class="detail-row">
                        <strong>Type:</strong> <?= htmlspecialchars($case['case_type'] ?? 'Not specified') ?>
                    </div>
                    <div class="detail-row">
                        <strong>Plaintiff:</strong> <?= htmlspecialchars($case['plaintiff']) ?>
                    </div>
                    <div class="detail-row">
                        <strong>Defendant:</strong> <?= htmlspecialchars($case['defendant']) ?>
                    </div>
                    <?php if (!empty($case['court_name'])): ?>
                    <div class="detail-row">
                        <strong>Court:</strong> <?= htmlspecialchars($case['court_name']) ?>
                    </div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <strong>Description:</strong>
                        <p><?= htmlspecialchars(substr($case['description'], 0, 150)) ?><?= strlen($case['description']) > 150 ? '...' : '' ?></p>
                    </div>
                    <div class="detail-row">
                        <strong>Created:</strong> <?= date('M j, Y', strtotime($case['created_at'])) ?>
                    </div>
                </div>
                <div class="case-actions">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="case_id" value="<?= $case['id'] ?>">
                        <button type="submit" name="claim_case" class="btn btn-primary" onclick="return confirm('Are you sure you want to claim this case?')">
                            <i class="fas fa-handshake me-1"></i>Claim Case
                        </button>
                    </form>
                    <?php if ($case['evidence_file'] || $case['document_file']): ?>
                        <div class="case-files mt-2">
                            <?php if ($case['evidence_file']): ?>
                                <a href="<?= htmlspecialchars($case['evidence_file']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-file-pdf"></i> Evidence
                                </a>
                            <?php endif; ?>
                            <?php if ($case['document_file']): ?>
                                <a href="<?= htmlspecialchars($case['document_file']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-file-pdf"></i> Document
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- My Claimed Cases Section -->
        <?php if (!empty($claimed_cases)): ?>
        <div class="section-header">
            <h2><i class="fas fa-briefcase me-2"></i>My Claimed Cases</h2>
            <p>Cases you have claimed from clients (view-only)</p>
        </div>
        
        <div class="cases-grid">
            <?php foreach ($claimed_cases as $case): ?>
            <div class="case-card" style="border-left: 4px solid #28a745;">
                <div class="case-header">
                    <h4>Case #<?= htmlspecialchars($case['case_no']) ?></h4>
                    <span class="case-status status-claimed" style="background: rgba(40, 167, 69, 0.2); color: #28a745;">Claimed</span>
                </div>
                <div class="case-details">
                    <div class="detail-row">
                        <strong>Client:</strong> <?= htmlspecialchars($case['client_name'] ?? 'Unknown') ?>
                    </div>
                    <div class="detail-row">
                        <strong>Type:</strong> <?= htmlspecialchars($case['case_type'] ?? 'Not specified') ?>
                    </div>
                    <div class="detail-row">
                        <strong>Plaintiff:</strong> <?= htmlspecialchars($case['plaintiff']) ?>
                    </div>
                    <div class="detail-row">
                        <strong>Defendant:</strong> <?= htmlspecialchars($case['defendant']) ?>
                    </div>
                    <?php if (!empty($case['court_name'])): ?>
                    <div class="detail-row">
                        <strong>Court:</strong> <?= htmlspecialchars($case['court_name']) ?>
                    </div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <strong>Description:</strong>
                        <p><?= htmlspecialchars(substr($case['description'], 0, 150)) ?><?= strlen($case['description']) > 150 ? '...' : '' ?></p>
                    </div>
                    <div class="detail-row">
                        <strong>Claimed:</strong> <?= date('M j, Y', strtotime($case['created_at'])) ?>
                    </div>
                </div>
                <div class="case-actions">
                    <!-- View-only: No edit/update buttons for lawyers -->
                    <div class="alert alert-info" style="margin: 10px 0; padding: 8px 12px; font-size: 0.85rem; background: rgba(13, 202, 240, 0.1); color: #0dcaf0; border: 1px solid rgba(13, 202, 240, 0.3);">
                        <i class="fas fa-info-circle me-1"></i>View-only access - Contact client to request changes
                    </div>
                    <?php if ($case['evidence_file'] || $case['document_file']): ?>
                        <div class="case-files mt-2">
                            <?php if ($case['evidence_file']): ?>
                                <a href="<?= htmlspecialchars($case['evidence_file']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-file-pdf"></i> Evidence
                                </a>
                            <?php endif; ?>
                            <?php if ($case['document_file']): ?>
                                <a href="<?= htmlspecialchars($case['document_file']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-file-pdf"></i> Document
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Action Cards -->
        <div class="action-grid">
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-edit"></i>
                </div>
                <h3>Edit Profile</h3>
                <p>Update your professional information, practice areas, and contact details.</p>
                <a href="edit_lawyer_profile.php" class="action-btn">Update Profile</a>
            </div>
            
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h3>Manage Appointments</h3>
                <p>View, accept, or reject appointment requests from your clients.</p>
                <a href="manage_appoinments.php" class="action-btn">View Appointments</a>
            </div>
            
            <div class="action-card">
                <div class="action-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Reports & Analytics</h3>
                <p>Access detailed reports about your practice, earnings, and client interactions.</p>
                <a href="reports.php" class="action-btn">View Reports</a>
            </div>
        </div>

        <!-- Apprenticeship Requests Section -->
        <?php if (!empty($apprenticeship_requests)): ?>
        <section class="apprenticeship-section">
            <div class="section-header">
                <h2><i class="fas fa-graduation-cap me-2"></i>Apprenticeship Requests</h2>
                <span class="badge bg-primary"><?= count($apprenticeship_requests) ?> Pending</span>
            </div>
            
            <div class="requests-grid">
                <?php foreach($apprenticeship_requests as $request): ?>
                    <div class="request-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="student-info">
                                <h5 class="mb-1"><?= htmlspecialchars($request['student_name']) ?></h5>
                                <small class="text-muted"><?= htmlspecialchars($request['student_email']) ?></small>
                            </div>
                            <small class="text-muted">
                                <?= date('M j, Y', strtotime($request['created_at'])) ?>
                            </small>
                        </div>
                        
                        <div class="request-message mb-3">
                            <p class="mb-0"><?= nl2br(htmlspecialchars($request['message'])) ?></p>
                        </div>
                        
                        <div class="request-actions">
                            <form method="POST" style="display: inline-block;">
                                <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                <input type="hidden" name="apprenticeship_action" value="approve">
                                <button type="submit" class="btn btn-success btn-sm" 
                                        onclick="return confirm('Approve this apprenticeship request?')">
                                    <i class="fas fa-check me-1"></i>Approve
                                </button>
                            </form>
                            
                            <form method="POST" style="display: inline-block; margin-left: 5px;">
                                <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                <input type="hidden" name="apprenticeship_action" value="reject">
                                <button type="submit" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Reject this apprenticeship request?')">
                                    <i class="fas fa-times me-1"></i>Reject
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Clients & Students Section -->
        <section class="clients-section">
            <div class="section-header">
                <h2>Your Appointments</h2>
            </div>
            
            <?php if (!empty($appointments_all)): ?>
                <div class="clients-grid">
                    <?php foreach($appointments_all as $appointment): ?>
                        <div class="client-card">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h4 class="client-name"><?= e($appointment['full_name']) ?></h4>
                                <span class="badge bg-<?= $appointment['user_type'] === 'Student' ? 'info' : 'primary' ?>">
                                    <?= e($appointment['user_type']) ?>
                                </span>
                            </div>
                            
                            <div class="appointment-details">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-calendar me-2"></i>
                                    <span><?= date('M j, Y', strtotime($appointment['date'])) ?></span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-clock me-2"></i>
                                    <span><?= date('h:i A', strtotime($appointment['time'])) ?></span>
                                </div>
                                <?php if (!empty($appointment['message'])): ?>
                                    <div class="d-flex align-items-start mb-2">
                                        <i class="fas fa-comment me-2 mt-1"></i>
                                        <span class="text-muted"><?= e($appointment['message']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <span class="client-status <?= $appointment['status'] === 'Accepted' ? 'status-accepted' : 'status-pending' ?>">
                                <?= e($appointment['status']) ?>
                            </span>
                            
                            <div class="client-actions">
                                <?php if($appointment['status'] === 'Pending'): ?>
                                    <a href="accept_appointment.php?id=<?= (int)$appointment['appointment_id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-check"></i> Accept
                                    </a>
                                    <a href="reject_appointment.php?id=<?= (int)$appointment['appointment_id'] ?>" class="btn btn-danger btn-sm">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                <?php endif; ?>
                                
                                <?php if($appointment['status'] === 'Accepted'): ?>
                                    <?php
                                    $chat_to_id = $appointment['user_type'] === 'Client' ? $appointment['client_id'] : $appointment['student_id'];
                                    ?>
                                    <a href="chat_page.php?to=<?= (int)$chat_to_id ?>" class="btn btn-outline btn-sm">
                                        <i class="fas fa-comment"></i> Message
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                    <h4>No appointments yet</h4>
                    <p class="text-muted">Your appointments from clients and students will appear here.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Feedback Section -->
        <section class="feedback-section">
            <div class="section-header">
                <h2>Recent Feedback</h2>
                <button class="btn btn-outline btn-sm" onclick="toggleFeedbacks()">
                    <i class="fas fa-comments"></i> View All
                </button>
            </div>
            
            <div class="feedback-list">
                <?php if(!empty($feedbacks)): ?>
                    <?php foreach(array_slice($feedbacks, 0, 5) as $fb): ?>
                        <div class="feedback-item">
                            <div class="feedback-header">
                                <div class="feedback-stars">
                                    <?php for($i=1;$i<=5;$i++): ?>
                                        <i class="fas fa-star <?= $i <= $fb['rating'] ? '' : 'text-muted' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="feedback-date"><?= e($fb['created_at']) ?></span>
                            </div>
                            <p class="feedback-content">"<?= e($fb['review'] ?: 'No review text provided') ?>"</p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-star fa-3x text-muted mb-3"></i>
                        <h4>No feedback yet</h4>
                        <p class="text-muted">Your feedback will appear here once clients rate your services.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleFeedbacks() {
    // This would typically show a modal or navigate to a full feedback page
    alert('This would show all feedback in a detailed view');
}

// Mark notifications as read when clicking the notification icon
function markNotificationsAsRead() {
    fetch('notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'clear_all=1'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the notification badge
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                badge.style.display = 'none';
            }
            
            // Load the updated notifications
            loadNotifications();
        }
    })
    .catch(error => {
        console.error('Error marking notifications as read:', error);
    });
}

// Load notifications
function loadNotifications() {
    fetch('notifications.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const notificationDropdown = document.querySelector('.dropdown-menu');
                let html = '<li><h6 class="dropdown-header">Notifications</h6></li>';
                
                if (data.notifications && data.notifications.length > 0) {
                    data.notifications.forEach(n => {
                        html += `
                            <li class="notification-item ${n.is_read === 0 ? 'unread' : ''}">
                                <div class="notification-content">${n.message}</div>
                                <div class="notification-time">${n.created_at}</div>
                            </li>
                        `;
                    });
                } else {
                    html += '<li class="notification-item"><div class="notification-content">No notifications</div></li>';
                }
                
                html += '<li><hr class="dropdown-divider"></li>';
                html += '<li><a class="dropdown-item text-center" href="#">View all</a></li>';
                
                notificationDropdown.innerHTML = html;
            }
        });
}

// Load notifications on page load
document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    setInterval(loadNotifications, 30000); // Refresh every 30 seconds
});
</script>

</body>
</html>