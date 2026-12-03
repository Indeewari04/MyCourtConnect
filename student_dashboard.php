<?php
// filepath: c:\xampp\htdocs\3\student_dashboard.php
if (session_status() === PHP_SESSION_NONE) session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/DatabasePDO.php';
require_once __DIR__ . '/classes/Student.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = (int)$_SESSION['user_id'];
error_log("Student dashboard loaded for user_id: $student_id");

try {
    $db = new Database();
    $conn = $db->getConnection();
    $dbPDO = new DatabasePDO();
    $student = new Student($dbPDO->getConnection(), $student_id);
    $profile = $student->getProfile();
    
    // If profile is empty, it might mean student record doesn't exist
    if (empty($profile['full_name'])) {
        throw new Exception("Student profile could not be loaded. Student record may not exist in students table.");
    }
    
} catch (Exception $e) {
    error_log("Student dashboard error: " . $e->getMessage());
    
    // Show user-friendly error page instead of white screen
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard Error - MyCourtConnect</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card border-danger">
                        <div class="card-header bg-danger text-white">
                            <h4><i class="fas fa-exclamation-triangle"></i> Dashboard Loading Error</h4>
                        </div>
                        <div class="card-body">
                            <p><strong>Error:</strong> <?= htmlspecialchars($e->getMessage()) ?></p>
                            <p>This usually happens when:</p>
                            <ul>
                                <li>Your student profile hasn't been fully set up</li>
                                <li>Database connection issues</li>
                                <li>Missing student record in the database</li>
                            </ul>
                            
                            <div class="mt-4">
                                <a href="debug_student.php" class="btn btn-info me-2">
                                    <i class="fas fa-bug"></i> Run Debug Check
                                </a>
                                <a href="login.php" class="btn btn-secondary me-2">
                                    <i class="fas fa-sign-out-alt"></i> Login Again
                                </a>
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'send_apprenticeship_request':
            $lawyer_id = (int)($_POST['lawyer_id'] ?? 0);
            $message = trim($_POST['message'] ?? '');
            
            if ($lawyer_id > 0 && !empty($message)) {
                $stmt = $conn->prepare("INSERT INTO apprenticeship_requests (student_id, lawyer_id, message, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
                $stmt->bind_param("iis", $student_id, $lawyer_id, $message);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Apprenticeship request sent successfully!";
                } else {
                    $_SESSION['error_message'] = "Failed to send request. Please try again.";
                }
                $stmt->close();
            }
            header("Location: student_dashboard.php#apprenticeship");
            exit;
            
        case 'book_appointment':
            $lawyer_id = (int)($_POST['lawyer_id'] ?? 0);
            $appointment_date = $_POST['appointment_date'] ?? '';
            $appointment_time = $_POST['appointment_time'] ?? '';
            $message = trim($_POST['appointment_message'] ?? '');
            
            if ($lawyer_id > 0 && !empty($appointment_date) && !empty($appointment_time)) {
                // Check if appointment slot is already taken
                $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM appointments WHERE lawyer_id = ? AND date = ? AND time = ?");
                $check_stmt->bind_param("iss", $lawyer_id, $appointment_date, $appointment_time);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                $count = $result->fetch_assoc()['count'];
                $check_stmt->close();
                
                if ($count == 0) {
                    // Use student_id instead of client_id for student appointments
                    $stmt = $conn->prepare("INSERT INTO appointments (student_id, lawyer_id, date, time, message, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
                    $stmt->bind_param("iisss", $student_id, $lawyer_id, $appointment_date, $appointment_time, $message);
                    
                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = "Appointment request sent successfully!";
                        
                        // Notify lawyer
                        $notify_stmt = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'lawyer', ?, 0, NOW())");
                        $msg = "New appointment request from student: " . ($profile['full_name'] ?? 'Student');
                        $notify_stmt->bind_param("is", $lawyer_id, $msg);
                        $notify_stmt->execute();
                        $notify_stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Failed to book appointment. Please try again.";
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error_message'] = "This time slot is already taken. Please choose another time.";
                }
            } else {
                $_SESSION['error_message'] = "Please fill in all required fields.";
            }
            header("Location: student_dashboard.php");
            exit;
            
        case 'update_profile':
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $university = trim($_POST['university'] ?? '');
            $faculty = trim($_POST['faculty'] ?? '');
            $year_of_study = trim($_POST['year_of_study'] ?? '');
            $degree_program = trim($_POST['degree_program'] ?? '');
            $expected_graduation_year = trim($_POST['expected_graduation_year'] ?? '');
            $gpa = floatval($_POST['gpa'] ?? 0);
            $areas_of_interest = trim($_POST['areas_of_interest'] ?? '');
            $academic_achievements = trim($_POST['academic_achievements'] ?? '');
            
            // Update users table
            $userStmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $userStmt->bind_param("ssi", $full_name, $email, $student_id);
            $userResult = $userStmt->execute();
            $userStmt->close();
            
            // Update students table
            $studentStmt = $conn->prepare("
                UPDATE students SET 
                phone = ?, address = ?, city = ?, university = ?, faculty = ?, 
                year_of_study = ?, degree_program = ?, expected_graduation_year = ?, 
                gpa = ?, areas_of_interest = ?, academic_achievements = ?
                WHERE id = ?
            ");
            $studentStmt->bind_param("sssssssiissi", 
                $phone, $address, $city, $university, $faculty, 
                $year_of_study, $degree_program, $expected_graduation_year, 
                $gpa, $areas_of_interest, $academic_achievements, $student_id
            );
            $studentResult = $studentStmt->execute();
            $studentStmt->close();
            
            if ($userResult && $studentResult) {
                $_SESSION['success_message'] = "Profile updated successfully!";
                $_SESSION['name'] = $full_name; // Update session
            } else {
                $_SESSION['error_message'] = "Failed to update profile. Please try again.";
            }
            
            header("Location: student_dashboard.php#profile");
            exit;
            
        case 'mark_task_complete':
            $task_id = (int)($_POST['task_id'] ?? 0);
            if ($task_id > 0) {
                $stmt = $conn->prepare("UPDATE student_tasks SET status = 'completed', completed_at = NOW() WHERE id = ? AND student_id = ?");
                $stmt->bind_param("ii", $task_id, $student_id);
                $stmt->execute();
                $stmt->close();
            }
            header("Location: student_dashboard.php#tasks");
            exit;
    }
}

// Get student statistics
function getStudentStats($conn, $student_id) {
    $stats = [
        'active_apprenticeships' => 0,
        'completed_tasks' => 0,
        'pending_requests' => 0,
        'total_tasks' => 0
    ];
    
    // Active apprenticeships
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE student_id = ? AND status = 'approved'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['active_apprenticeships'] = $row['count'];
    }
    $stmt->close();
    
    // Pending requests
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM apprenticeship_requests WHERE student_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $stats['pending_requests'] = $row['count'];
    }
    $stmt->close();
    
    // Task statistics
    $stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM student_tasks WHERE student_id = ? GROUP BY status");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        if ($row['status'] === 'completed') {
            $stats['completed_tasks'] = $row['count'];
        }
        $stats['total_tasks'] += $row['count'];
    }
    $stmt->close();
    
    return $stats;
}

// Get available lawyers for apprenticeship
function getAvailableLawyers($conn) {
    $stmt = $conn->prepare("
        SELECT u.id, u.full_name, l.practice_type as practice_areas, l.admission_year as experience_years, l.primary_courts as city 
        FROM users u 
        JOIN lawyers l ON u.id = l.id 
        WHERE u.role = 'lawyer' AND l.approved = 'approved'
        ORDER BY u.full_name
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get student's apprenticeship requests
function getApprenticeshipRequests($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT ar.*, u.full_name as lawyer_name 
        FROM apprenticeship_requests ar
        JOIN users u ON ar.lawyer_id = u.id
        WHERE ar.student_id = ?
        ORDER BY ar.created_at DESC
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get student's tasks
function getStudentTasks($conn, $student_id) {
    $stmt = $conn->prepare("
        SELECT st.*, u.full_name as lawyer_name 
        FROM student_tasks st
        JOIN users u ON st.lawyer_id = u.id
        WHERE st.student_id = ?
        ORDER BY st.created_at DESC
    ");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get announcements
function getAnnouncements($conn) {
    $stmt = $conn->prepare("SELECT * FROM announcements WHERE target_role IN ('all', 'student') AND is_active = 1 ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$stats = getStudentStats($conn, $student_id);
$lawyers = getAvailableLawyers($conn);
$requests = getApprenticeshipRequests($conn, $student_id);
$tasks = getStudentTasks($conn, $student_id);
$announcements = getAnnouncements($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - MyCourtConnect</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    
    <style>
        :root {
            --primary: #7c3aed;
            --primary-hover: #6d28d9;
            --secondary: #94a3b8;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #0ea5e9;
            --dark-bg: #0f172a;
            --dark-card: #1e293b;
            --dark-border: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #cbd5e1;
            --sidebar-width: 280px;
            --border-radius: 12px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--dark-bg);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
        }

        .main-content {
            margin-top: 20px;
            padding-top: 20px;
        }

        .lawyer-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .lawyer-card {
            transition: transform 0.3s ease;
        }

        .lawyer-card:hover {
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: white;
        }

        .btn-outline-success {
            color: var(--success);
            border-color: var(--success);
        }

        .btn-outline-success:hover {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .form-control, .form-select {
            background-color: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .form-control:focus, .form-select:focus {
            background-color: var(--dark-card);
            border-color: var(--primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
        }

        .input-group-text {
            background-color: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-secondary);
        }

        .modal-content {
            background-color: var(--dark-card);
            color: var(--text-primary);
        }

        .modal-header {
            border-bottom: 1px solid var(--dark-border);
        }

        .modal-footer {
            border-top: 1px solid var(--dark-border);
        }

        .card-header {
            background-color: var(--dark-card);
            border-bottom: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .text-muted {
            color: var(--text-secondary) !important;
        }

        .alert {
            background-color: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
        }

        .alert-info {
            background-color: rgba(14, 165, 233, 0.1);
            border-color: var(--info);
            color: var(--info);
        }

        .alert-warning {
            background-color: rgba(245, 158, 11, 0.1);
            border-color: var(--warning);
            color: var(--warning);
        }

        .alert-danger {
            background-color: rgba(239, 68, 68, 0.1);
            border-color: var(--danger);
            color: var(--danger);
        }
        
        .dashboard-card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            color: var(--text-primary);
        }
        
        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
        }
        
        .stat-card {
            background: var(--primary);
            color: white;
            text-align: center;
            padding: 2rem;
            border: none;
            border-radius: var(--border-radius);
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.4);
        }
        
        .stat-card.secondary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        
        .stat-card.accent {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        }
        
        .stat-card.success {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        
        .profile-header {
            background: var(--primary);
            color: white;
            padding: 2rem;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .nav-pills .nav-link {
            border-radius: 50px;
            margin: 0 0.2rem;
            transition: var(--transition);
            color: var(--text-secondary);
        }
        
        .nav-pills .nav-link.active {
            background: var(--primary);
            color: white;
        }
        
        .nav-pills .nav-link:hover {
            background: var(--dark-card);
            color: var(--text-primary);
        }
        
        .btn-gradient {
            background: var(--primary);
            border: none;
            color: white;
            border-radius: 50px;
            padding: 0.7rem 1.5rem;
            transition: var(--transition);
        }
        
        .btn-gradient:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--box-shadow);
            color: white;
        }
        
        .task-item {
            border-left: 4px solid var(--primary);
            margin-bottom: 1rem;
            padding: 1rem;
            background: var(--dark-card);
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
            color: var(--text-primary);
        }
        
        .task-item.completed {
            border-left-color: var(--success);
            opacity: 0.8;
        }
        
        .verification-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .verification-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .verification-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .verification-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .navbar {
            background: linear-gradient(135deg, #1e40af, #3730a3) !important;
            box-shadow: 0 4px 20px rgba(30, 64, 175, 0.3);
            padding: 15px 0;
            border-bottom: 3px solid #3730a3;
            position: sticky;
            top: 0;
            z-index: 1000;
            margin-bottom: 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: #ffffff !important;
            font-size: 1.5rem;
        }
        
        .navbar-brand i {
            color: #fbbf24 !important;
        }
        
        .card {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            color: var(--text-primary);
        }
        
        .card-header {
            background: var(--dark-card);
            border-bottom: 1px solid var(--dark-border);
            color: var(--text-primary);
        }
        
        .form-control {
            background: var(--dark-card);
            border: 1px solid var(--dark-border);
            color: var(--text-primary);
            border-radius: var(--border-radius);
        }
        
        .form-control:focus {
            background: var(--dark-card);
            border-color: var(--primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(124, 58, 237, 0.25);
        }
        
        .form-control::placeholder {
            color: var(--text-secondary);
        }
        
        .btn-outline-primary {
            color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-outline-primary:hover {
            background: var(--primary);
            border-color: var(--primary);
        }
        
        .text-muted {
            color: var(--text-secondary) !important;
        }
        
        .user-welcome {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .notification-bell {
            position: relative;
            color: var(--text-primary);
            font-size: 1.2rem;
            margin-right: 15px;
        }
        
        .notification-dot {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 12px;
            height: 12px;
            background: #ef4444;
            border-radius: 50%;
            border: 2px solid var(--dark-card);
        }
        
        .btn-back {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 0.9rem;
            transition: var(--transition);
        }
        
        .btn-back:hover {
            background: var(--primary);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-balance-scale me-2"></i>
                <span>MyCourtConnect</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <div class="d-flex align-items-center">
                            <div class="user-avatar me-2" style="background: linear-gradient(135deg, #7c3aed, #a855f7); width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                <?= strtoupper(substr($profile['full_name'] ?? 'S', 0, 1)) ?>
                            </div>
                            <div class="text-white">
                                <div style="font-size: 0.9rem; opacity: 0.8;">Welcome back</div>
                                <div style="font-weight: 600;"><?= htmlspecialchars($profile['full_name'] ?? 'Student') ?></div>
                            </div>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a href="index.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Back
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4 main-content">
        <div class="row">
            <!-- Profile Card (Left Sidebar) -->
            <div class="col-md-4 mb-4">
                <div class="dashboard-card">
                    <div class="profile-header">
                        <div class="text-center">
                            <i class="fas fa-user-graduate fa-3x mb-3"></i>
                            <h5 class="mb-1">Your Profile</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-4"><strong>Name:</strong></div>
                            <div class="col-8 text-end"><?= htmlspecialchars($profile['full_name'] ?? 'Student') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-4"><strong>Email:</strong></div>
                            <div class="col-8 text-end"><?= htmlspecialchars($_SESSION['email'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-4"><strong>Phone:</strong></div>
                            <div class="col-8 text-end"><?= htmlspecialchars($profile['phone'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-4"><strong>University:</strong></div>
                            <div class="col-8 text-end"><?= htmlspecialchars($profile['university'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-4"><strong>City:</strong></div>
                            <div class="col-8 text-end"><?= htmlspecialchars($profile['city'] ?? 'N/A') ?></div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-4"><strong>Gender:</strong></div>
                            <div class="col-8 text-end"><?= htmlspecialchars($profile['gender'] ?? 'N/A') ?></div>
                        </div>
                        <?php if (isset($profile['verification_status'])): ?>
                            <div class="text-center mb-3">
                                <span class="verification-badge verification-<?= $profile['verification_status'] ?>">
                                    <?= ucfirst($profile['verification_status']) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <button class="btn btn-gradient w-100" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="fas fa-edit me-2"></i>Edit Profile
                        </button>
                    </div>
                </div>
                
                <!-- Appointments Card -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Your Appointments</h6>
                    </div>
                    <div class="card-body">
                        <?php
                        // Get student appointments
                        $appointments_query = "SELECT a.*, u.full_name as lawyer_name, a.status 
                                             FROM appointments a 
                                             JOIN users u ON a.lawyer_id = u.id 
                                             WHERE a.student_id = ? 
                                             ORDER BY a.date DESC, a.time DESC LIMIT 3";
                        $stmt = $conn->prepare($appointments_query);
                        $stmt->bind_param("i", $student_id);
                        $stmt->execute();
                        $appointments = $stmt->get_result();
                        
                        if ($appointments && $appointments->num_rows > 0):
                            while($appointment = $appointments->fetch_assoc()):
                        ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-2 border rounded">
                                <div>
                                    <strong><?= htmlspecialchars($appointment['lawyer_name']) ?></strong><br>
                                    <small class="text-muted"><?= date('M j, Y H:i', strtotime($appointment['date'] . ' ' . $appointment['time'])) ?></small>
                                </div>
                                <div>
                                    <?php if($appointment['status'] == 'Pending'): ?>
                                        <button class="btn btn-danger btn-sm">× Cancel</button>
                                    <?php else: ?>
                                        <span class="badge bg-<?= $appointment['status'] == 'Accepted' ? 'success' : 'secondary' ?>"><?= $appointment['status'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <div class="text-center py-3 text-muted">
                                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                                <p>No appointments scheduled</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="col-md-8">
                <!-- Apprenticeships Section -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-graduation-cap me-2"></i>My Apprenticeships (View Only)
                                </h5>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>Apprenticeships are managed by your assigned lawyer
                                </small>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php
                                    // Get student apprenticeships
                                    $apprenticeships_query = "SELECT ar.*, u.full_name as lawyer_name, ar.status, ar.created_at
                                                            FROM apprenticeship_requests ar 
                                                            JOIN users u ON ar.lawyer_id = u.id 
                                                            WHERE ar.student_id = ? AND ar.status = 'approved'
                                                            ORDER BY ar.created_at DESC LIMIT 4";
                                    $stmt = $conn->prepare($apprenticeships_query);
                                    $stmt->bind_param("i", $student_id);
                                    $stmt->execute();
                                    $apprenticeships = $stmt->get_result();
                                    
                                    if ($apprenticeships && $apprenticeships->num_rows > 0):
                                        while($apprenticeship = $apprenticeships->fetch_assoc()):
                                    ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="border rounded p-3">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="text-primary">Apprenticeship #<?= $apprenticeship['id'] ?></h6>
                                                    <span class="badge bg-success">Active</span>
                                                </div>
                                                <p class="mb-1"><strong>Lawyer:</strong> <span class="text-success">● <?= htmlspecialchars($apprenticeship['lawyer_name']) ?></span></p>
                                                <p class="mb-1"><strong>Started:</strong> <?= date('M j, Y', strtotime($apprenticeship['created_at'])) ?></p>
                                                <p class="mb-2"><strong>Description:</strong></p>
                                                <p class="text-muted small"><?= htmlspecialchars(substr($apprenticeship['message'], 0, 100)) ?>...</p>
                                                <div class="mt-2">
                                                    <span class="badge bg-primary">📁 Learning Materials</span>
                                                </div>
                                                <small class="text-success d-block mt-2">
                                                    <i class="fas fa-user me-1"></i>Created by your lawyer
                                                </small>
                                            </div>
                                        </div>
                                    <?php 
                                        endwhile;
                                    else: 
                                    ?>
                                        <div class="col-12">
                                            <div class="text-center py-4">
                                                <i class="fas fa-graduation-cap fa-3x text-muted mb-3"></i>
                                                <h5>No Active Apprenticeships</h5>
                                                <p class="text-muted">Apply for apprenticeships to start learning from experienced lawyers</p>
                                                <a href="#lawyers-section" class="btn btn-primary">
                                                    <i class="fas fa-users me-2"></i>Browse Lawyers
                                                </a>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards Row -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="stat-card" style="background: var(--primary);">
                            <i class="fas fa-calendar-alt fa-2x mb-2"></i>
                            <h3><?= $stats['total_tasks'] ?? 0 ?></h3>
                            <p>This Month<br>Appointments</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="stat-card secondary" style="background: var(--success);">
                            <i class="fas fa-calendar-check fa-2x mb-2"></i>
                            <h3><?= $stats['completed_tasks'] ?? 0 ?></h3>
                            <p>Total<br>Appointments</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="stat-card accent" style="background: var(--warning);">
                            <i class="fas fa-clock fa-2x mb-2"></i>
                            <h3><?= $stats['pending_requests'] ?? 0 ?></h3>
                            <p>Pending<br>Appointments</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($_SESSION['error_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Welcome message for new students -->
                <?php if (empty($profile['university']) || empty($profile['phone'])): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <div class="d-flex">
                            <i class="fas fa-info-circle fa-2x me-3"></i>
                            <div>
                                <h5 class="alert-heading">Welcome to MyCourtConnect!</h5>
                                <p class="mb-2">Your student account has been created successfully. To get the most out of the platform, please complete your profile information.</p>
                                <button class="btn btn-primary btn-sm" onclick="document.querySelector('#profile-tab').click()">
                                    <i class="fas fa-user-edit me-1"></i>Complete Profile
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Verification status notice -->
                <?php if (isset($profile['verification_status']) && $profile['verification_status'] === 'pending'): ?>
                    <div class="alert alert-warning" role="alert">
                        <i class="fas fa-clock me-2"></i>
                        <strong>Account Verification Pending:</strong> Your student account is awaiting verification by an administrator. 
                        You can use all features, but some may be limited until verification is complete.
                    </div>
                <?php elseif (isset($profile['verification_status']) && $profile['verification_status'] === 'rejected'): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-times-circle me-2"></i>
                        <strong>Account Verification Rejected:</strong> Please contact the administrator for more information.
                    </div>
                <?php endif; ?>

                <div class="tab-content" id="dashboardTabsContent">
                    <!-- Overview Tab -->
                    <div class="tab-pane fade" id="overview" role="tabpanel">
                        <div class="row g-4 mb-4">
                            <div class="col-md-3 col-sm-6">
                                <div class="dashboard-card stat-card">
                                    <i class="fas fa-handshake fa-2x mb-3"></i>
                                    <h3 class="mb-1"><?= $stats['active_apprenticeships'] ?></h3>
                                    <p class="mb-0">Active Apprenticeships</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="dashboard-card stat-card secondary">
                                    <i class="fas fa-tasks fa-2x mb-3"></i>
                                    <h3 class="mb-1"><?= $stats['completed_tasks'] ?></h3>
                                    <p class="mb-0">Completed Tasks</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="dashboard-card stat-card accent">
                                    <i class="fas fa-clock fa-2x mb-3"></i>
                                    <h3 class="mb-1"><?= $stats['pending_requests'] ?></h3>
                                    <p class="mb-0">Pending Requests</p>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="dashboard-card stat-card success">
                                    <i class="fas fa-list-check fa-2x mb-3"></i>
                                    <h3 class="mb-1"><?= $stats['total_tasks'] ?></h3>
                                    <p class="mb-0">Total Tasks</p>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($tasks)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-3x mb-3"></i>
                                        <p>No recent activity found. Start by applying for an apprenticeship!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach (array_slice($tasks, 0, 5) as $task): ?>
                                        <div class="task-item <?= $task['status'] === 'completed' ? 'completed' : '' ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($task['title']) ?></h6>
                                                    <p class="text-muted mb-1">From: <?= htmlspecialchars($task['lawyer_name']) ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?= date('M d, Y', strtotime($task['created_at'])) ?>
                                                    </small>
                                                </div>
                                                <span class="badge bg-<?= $task['status'] === 'completed' ? 'success' : ($task['status'] === 'in_progress' ? 'warning' : 'secondary') ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $task['status'])) ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Apprenticeship Tab -->
                    <div class="tab-pane fade show active" id="apprenticeship" role="tabpanel">
                        <div class="row">
                            <div class="col-lg-8 mb-4">
                                <!-- Available Lawyers -->
                                <div class="dashboard-card" id="lawyers-section">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Available Lawyers for Apprenticeship</h5>
                                    </div>
                                    <div class="card-body">
                                        <!-- Search and Filter Section -->
                                        <div class="row mb-4">
                                            <div class="col-md-6">
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                                    <input type="text" class="form-control" id="lawyerSearch" placeholder="Search lawyers by name...">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <select class="form-select" id="practiceFilter">
                                                    <option value="">All Practice Areas</option>
                                                    <option value="Criminal Law">Criminal Law</option>
                                                    <option value="Civil Law">Civil Law</option>
                                                    <option value="Family Law">Family Law</option>
                                                    <option value="Corporate Law">Corporate Law</option>
                                                    <option value="Property Law">Property Law</option>
                                                    <option value="Labor Law">Labor Law</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <select class="form-select" id="experienceFilter">
                                                    <option value="">All Experience Levels</option>
                                                    <option value="0-2">0-2 years</option>
                                                    <option value="3-5">3-5 years</option>
                                                    <option value="6-10">6-10 years</option>
                                                    <option value="10+">10+ years</option>
                                                </select>
                                            </div>
                                        </div>

                                        <?php if (empty($lawyers)): ?>
                                            <div class="text-center py-4 text-muted">
                                                <i class="fas fa-user-tie fa-3x mb-3"></i>
                                                <p>No lawyers are currently accepting apprentices.</p>
                                            </div>
                                        <?php else: ?>
                                            <div class="row" id="lawyersContainer">
                                                <?php foreach ($lawyers as $lawyer): ?>
                                                    <div class="col-md-6 mb-3 lawyer-card" data-name="<?= strtolower($lawyer['full_name']) ?>" data-practice="<?= htmlspecialchars($lawyer['practice_areas']) ?>" data-experience="<?= $lawyer['experience_years'] ?>">
                                                        <div class="card h-100 border-0" style="background: var(--dark-card); border: 1px solid var(--dark-border) !important;">
                                                            <div class="card-body p-4">
                                                                <div class="d-flex align-items-center mb-3">
                                                                    <div class="me-3">
                                                                        <div class="lawyer-avatar">
                                                                            <?= strtoupper(substr($lawyer['full_name'], 0, 1)) ?>
                                                                        </div>
                                                                    </div>
                                                                    <div>
                                                                        <h6 class="card-title mb-1 text-white"><?= htmlspecialchars($lawyer['full_name']) ?></h6>
                                                                        <small class="text-muted">Licensed Lawyer</small>
                                                                    </div>
                                                                </div>
                                                                
                                                                <div class="mb-3">
                                                                    <div class="d-flex align-items-center mb-2">
                                                                        <i class="fas fa-gavel me-2 text-primary"></i>
                                                                        <span class="text-white small"><?= htmlspecialchars($lawyer['practice_areas']) ?></span>
                                                                    </div>
                                                                    <div class="d-flex align-items-center mb-2">
                                                                        <i class="fas fa-clock me-2 text-success"></i>
                                                                        <span class="text-white small"><?= $lawyer['experience_years'] ?> years experience</span>
                                                                    </div>
                                                                    <div class="d-flex align-items-center">
                                                                        <i class="fas fa-map-marker-alt me-2 text-info"></i>
                                                                        <span class="text-white small"><?= htmlspecialchars($lawyer['city']) ?></span>
                                                                    </div>
                                                                </div>
                                                                
                                                                <div class="d-grid gap-2">
                                                                    <button class="btn btn-gradient btn-sm" onclick="openRequestModal(<?= $lawyer['id'] ?>, '<?= htmlspecialchars($lawyer['full_name']) ?>')">
                                                                        <i class="fas fa-paper-plane me-1"></i>Request Apprenticeship
                                                                    </button>
                                                                    <button class="btn btn-outline-primary btn-sm" onclick="openAppointmentModal(<?= $lawyer['id'] ?>, '<?= htmlspecialchars($lawyer['full_name']) ?>')">
                                                                        <i class="fas fa-calendar-plus me-1"></i>Book Appointment
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <!-- My Requests -->
                                <div class="dashboard-card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>My Requests</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($requests)): ?>
                                            <p class="text-muted text-center py-3">No requests sent yet.</p>
                                        <?php else: ?>
                                            <?php foreach ($requests as $request): ?>
                                                <div class="mb-3 p-3 border rounded">
                                                    <h6 class="mb-1"><?= htmlspecialchars($request['lawyer_name']) ?></h6>
                                                    <p class="small text-muted mb-2"><?= htmlspecialchars($request['message']) ?></p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="badge bg-<?= 
                                                            $request['status'] === 'approved' ? 'success' : 
                                                            ($request['status'] === 'rejected' ? 'danger' : 'warning') 
                                                        ?>">
                                                            <?= ucfirst($request['status']) ?>
                                                        </span>
                                                        <small class="text-muted"><?= date('M d', strtotime($request['created_at'])) ?></small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tasks Tab -->
                    <div class="tab-pane fade" id="tasks" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-tasks me-2"></i>My Tasks</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($tasks)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                                        <p>No tasks assigned yet. Complete your apprenticeship requests to get started!</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($tasks as $task): ?>
                                        <div class="task-item <?= $task['status'] === 'completed' ? 'completed' : '' ?>">
                                            <div class="row align-items-start">
                                                <div class="col-md-8">
                                                    <h6 class="mb-2"><?= htmlspecialchars($task['title']) ?></h6>
                                                    <p class="text-muted mb-2"><?= htmlspecialchars($task['description']) ?></p>
                                                    <p class="small text-muted mb-1">
                                                        <i class="fas fa-user-tie me-1"></i>Assigned by: <?= htmlspecialchars($task['lawyer_name']) ?>
                                                    </p>
                                                    <p class="small text-muted">
                                                        <i class="fas fa-calendar me-1"></i>Due: <?= date('M d, Y', strtotime($task['due_date'])) ?>
                                                    </p>
                                                </div>
                                                <div class="col-md-4 text-end">
                                                    <span class="badge bg-<?= 
                                                        $task['status'] === 'completed' ? 'success' : 
                                                        ($task['status'] === 'in_progress' ? 'warning' : 'secondary') 
                                                    ?> mb-2">
                                                        <?= ucfirst(str_replace('_', ' ', $task['status'])) ?>
                                                    </span>
                                                    <?php if ($task['status'] !== 'completed'): ?>
                                                        <br>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="mark_task_complete">
                                                            <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                                            <button type="submit" class="btn btn-success btn-sm">
                                                                <i class="fas fa-check me-1"></i>Mark Complete
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Tab -->
                    <div class="tab-pane fade" id="profile" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Update Profile</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="full_name" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                                   value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="phone" class="form-label">Phone</label>
                                            <input type="tel" class="form-control" id="phone" name="phone" 
                                                   value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="city" class="form-label">City</label>
                                            <input type="text" class="form-control" id="city" name="city" 
                                                   value="<?= htmlspecialchars($profile['city'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="2"><?= htmlspecialchars($profile['address'] ?? '') ?></textarea>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="university" class="form-label">University</label>
                                            <input type="text" class="form-control" id="university" name="university" 
                                                   value="<?= htmlspecialchars($profile['university'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="faculty" class="form-label">Faculty</label>
                                            <input type="text" class="form-control" id="faculty" name="faculty" 
                                                   value="<?= htmlspecialchars($profile['faculty'] ?? '') ?>">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label for="year_of_study" class="form-label">Year of Study</label>
                                            <select class="form-control" id="year_of_study" name="year_of_study">
                                                <option value="">Select Year</option>
                                                <option value="1" <?= ($profile['year_of_study'] ?? '') === '1' ? 'selected' : '' ?>>1st Year</option>
                                                <option value="2" <?= ($profile['year_of_study'] ?? '') === '2' ? 'selected' : '' ?>>2nd Year</option>
                                                <option value="3" <?= ($profile['year_of_study'] ?? '') === '3' ? 'selected' : '' ?>>3rd Year</option>
                                                <option value="4" <?= ($profile['year_of_study'] ?? '') === '4' ? 'selected' : '' ?>>4th Year</option>
                                                <option value="5" <?= ($profile['year_of_study'] ?? '') === '5' ? 'selected' : '' ?>>5th Year</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="degree_program" class="form-label">Degree Program</label>
                                            <input type="text" class="form-control" id="degree_program" name="degree_program" 
                                                   value="<?= htmlspecialchars($profile['degree_program'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label for="expected_graduation_year" class="form-label">Expected Graduation</label>
                                            <input type="number" class="form-control" id="expected_graduation_year" name="expected_graduation_year" 
                                                   value="<?= htmlspecialchars($profile['expected_graduation_year'] ?? '') ?>" min="2024" max="2030">
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="gpa" class="form-label">GPA</label>
                                            <input type="number" class="form-control" id="gpa" name="gpa" 
                                                   value="<?= $profile['gpa'] ?? '' ?>" step="0.01" min="0" max="4">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="areas_of_interest" class="form-label">Areas of Interest</label>
                                            <input type="text" class="form-control" id="areas_of_interest" name="areas_of_interest" 
                                                   value="<?= htmlspecialchars($profile['areas_of_interest'] ?? '') ?>"
                                                   placeholder="e.g., Corporate Law, Criminal Law, Family Law">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="academic_achievements" class="form-label">Academic Achievements</label>
                                        <textarea class="form-control" id="academic_achievements" name="academic_achievements" rows="3" 
                                                  placeholder="List your academic achievements, awards, honors, etc."><?= htmlspecialchars($profile['academic_achievements'] ?? '') ?></textarea>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-gradient">
                                            <i class="fas fa-save me-2"></i>Update Profile
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Announcements Tab -->
                    <div class="tab-pane fade" id="announcements" role="tabpanel">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>System Announcements</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($announcements)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="fas fa-bullhorn fa-3x mb-3"></i>
                                        <p>No announcements at this time.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($announcements as $announcement): ?>
                                        <div class="alert alert-info" role="alert">
                                            <div class="d-flex">
                                                <i class="fas fa-info-circle fa-lg me-3 mt-1"></i>
                                                <div class="flex-grow-1">
                                                    <h6 class="alert-heading"><?= htmlspecialchars($announcement['title']) ?></h6>
                                                    <p class="mb-1"><?= htmlspecialchars($announcement['content']) ?></p>
                                                    <small class="text-muted">
                                                        <i class="fas fa-calendar me-1"></i>
                                                        <?= date('M d, Y', strtotime($announcement['created_at'])) ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control" id="city" name="city" 
                                       value="<?= htmlspecialchars($profile['city'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="university" class="form-label">University</label>
                                <input type="text" class="form-control" id="university" name="university" 
                                       value="<?= htmlspecialchars($profile['university'] ?? '') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="year_of_study" class="form-label">Year of Study</label>
                                <select class="form-select" id="year_of_study" name="year_of_study">
                                    <option value="">Select Year</option>
                                    <option value="1st Year" <?= ($profile['year_of_study'] ?? '') == '1st Year' ? 'selected' : '' ?>>1st Year</option>
                                    <option value="2nd Year" <?= ($profile['year_of_study'] ?? '') == '2nd Year' ? 'selected' : '' ?>>2nd Year</option>
                                    <option value="3rd Year" <?= ($profile['year_of_study'] ?? '') == '3rd Year' ? 'selected' : '' ?>>3rd Year</option>
                                    <option value="4th Year" <?= ($profile['year_of_study'] ?? '') == '4th Year' ? 'selected' : '' ?>>4th Year</option>
                                    <option value="5th Year" <?= ($profile['year_of_study'] ?? '') == '5th Year' ? 'selected' : '' ?>>5th Year</option>
                                    <option value="Graduate" <?= ($profile['year_of_study'] ?? '') == 'Graduate' ? 'selected' : '' ?>>Graduate</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="degree_program" class="form-label">Degree Program</label>
                                <input type="text" class="form-control" id="degree_program" name="degree_program" 
                                       value="<?= htmlspecialchars($profile['degree_program'] ?? '') ?>" 
                                       placeholder="e.g., Bachelor of Laws (LLB)">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="expected_graduation_year" class="form-label">Expected Graduation Year</label>
                                <input type="number" class="form-control" id="expected_graduation_year" name="expected_graduation_year" 
                                       value="<?= htmlspecialchars($profile['expected_graduation_year'] ?? '') ?>" 
                                       min="<?= date('Y') ?>" max="<?= date('Y') + 10 ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="gpa" class="form-label">GPA</label>
                                <input type="number" class="form-control" id="gpa" name="gpa" 
                                       value="<?= htmlspecialchars($profile['gpa'] ?? '') ?>" 
                                       step="0.01" min="0" max="4">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" class="form-control" id="address" name="address" 
                                       value="<?= htmlspecialchars($profile['address'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="areas_of_interest" class="form-label">Areas of Interest</label>
                            <textarea class="form-control" id="areas_of_interest" name="areas_of_interest" rows="3"
                                      placeholder="Describe your legal areas of interest..."><?= htmlspecialchars($profile['areas_of_interest'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Apprenticeship Request Modal -->
    <div class="modal fade" id="requestModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Apprenticeship</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="send_apprenticeship_request">
                        <input type="hidden" name="lawyer_id" id="modal_lawyer_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Lawyer</label>
                            <input type="text" class="form-control" id="modal_lawyer_name" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required
                                      placeholder="Introduce yourself and explain why you're interested in an apprenticeship with this lawyer..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-gradient">
                            <i class="fas fa-paper-plane me-2"></i>Send Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Appointment Booking Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Book Appointment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="book_appointment">
                        <input type="hidden" name="lawyer_id" id="appointment_lawyer_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Lawyer</label>
                            <input type="text" class="form-control" id="appointment_lawyer_name" readonly>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_date" class="form-label">Date</label>
                                    <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                           min="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="appointment_time" class="form-label">Time</label>
                                    <select class="form-control" id="appointment_time" name="appointment_time" required>
                                        <option value="">Select time</option>
                                        <option value="09:00">09:00 AM</option>
                                        <option value="09:30">09:30 AM</option>
                                        <option value="10:00">10:00 AM</option>
                                        <option value="10:30">10:30 AM</option>
                                        <option value="11:00">11:00 AM</option>
                                        <option value="11:30">11:30 AM</option>
                                        <option value="14:00">02:00 PM</option>
                                        <option value="14:30">02:30 PM</option>
                                        <option value="15:00">03:00 PM</option>
                                        <option value="15:30">03:30 PM</option>
                                        <option value="16:00">04:00 PM</option>
                                        <option value="16:30">04:30 PM</option>
                                        <option value="17:00">05:00 PM</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="appointment_message" class="form-label">Message (Optional)</label>
                            <textarea class="form-control" id="appointment_message" name="appointment_message" rows="3"
                                      placeholder="Describe the purpose of your appointment..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Book Appointment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Initialize lawyers container with all lawyers
        document.addEventListener('DOMContentLoaded', function() {
            loadLawyers();
            
            // Add search functionality
            document.getElementById('lawyerSearch').addEventListener('input', filterLawyers);
            document.getElementById('practiceFilter').addEventListener('change', filterLawyers);
            document.getElementById('experienceFilter').addEventListener('change', filterLawyers);
        });

        // Load all lawyers into the container
        function loadLawyers() {
            const lawyers = <?= json_encode($lawyers) ?>;
            renderLawyers(lawyers);
        }

        // Render lawyers in the container
        function renderLawyers(lawyers) {
            const container = document.getElementById('lawyersContainer');
            container.innerHTML = '';
            
            if (lawyers.length === 0) {
                container.innerHTML = `
                    <div class="col-12">
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-search fa-3x mb-3"></i>
                            <p>No lawyers match your search criteria.</p>
                        </div>
                    </div>
                `;
                return;
            }
            
            lawyers.forEach(lawyer => {
                container.innerHTML += `
                    <div class="col-md-6 mb-3 lawyer-card">
                        <div class="card h-100 border-0" style="background: var(--dark-card); border: 1px solid var(--dark-border) !important;">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="me-3">
                                        <div class="lawyer-avatar">
                                            ${lawyer.full_name.charAt(0).toUpperCase()}
                                        </div>
                                    </div>
                                    <div>
                                        <h6 class="card-title mb-1 text-white">${lawyer.full_name}</h6>
                                        <small class="text-muted">Licensed Lawyer</small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-gavel me-2 text-primary"></i>
                                        <span class="text-white small">${lawyer.practice_areas}</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-clock me-2 text-success"></i>
                                        <span class="text-white small">${lawyer.experience_years} years experience</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-map-marker-alt me-2 text-info"></i>
                                        <span class="text-white small">${lawyer.city}</span>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <button class="btn btn-gradient btn-sm" onclick="openRequestModal(${lawyer.id}, '${lawyer.full_name}')">
                                        <i class="fas fa-paper-plane me-1"></i>Request Apprenticeship
                                    </button>
                                    <button class="btn btn-outline-primary btn-sm" onclick="openAppointmentModal(${lawyer.id}, '${lawyer.full_name}')">
                                        <i class="fas fa-calendar-plus me-1"></i>Book Appointment
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
        }

        // Filter lawyers based on search criteria
        function filterLawyers() {
            const searchTerm = document.getElementById('lawyerSearch').value.toLowerCase();
            const practiceFilter = document.getElementById('practiceFilter').value;
            const experienceFilter = document.getElementById('experienceFilter').value;
            
            const lawyers = <?= json_encode($lawyers) ?>;
            
            const filteredLawyers = lawyers.filter(lawyer => {
                const nameMatch = lawyer.full_name.toLowerCase().includes(searchTerm);
                const practiceMatch = !practiceFilter || lawyer.practice_areas === practiceFilter;
                
                let experienceMatch = true;
                if (experienceFilter) {
                    const years = parseInt(lawyer.experience_years);
                    switch(experienceFilter) {
                        case '0-2':
                            experienceMatch = years >= 0 && years <= 2;
                            break;
                        case '3-5':
                            experienceMatch = years >= 3 && years <= 5;
                            break;
                        case '6-10':
                            experienceMatch = years >= 6 && years <= 10;
                            break;
                        case '10+':
                            experienceMatch = years > 10;
                            break;
                    }
                }
                
                return nameMatch && practiceMatch && experienceMatch;
            });
            
            renderLawyers(filteredLawyers);
        }

        function showApprenticeshipModal() {
            new bootstrap.Modal(document.getElementById('requestModal')).show();
        }

        function openRequestModal(lawyerId, lawyerName) {
            document.getElementById('modal_lawyer_id').value = lawyerId;
            document.getElementById('modal_lawyer_name').value = lawyerName;
            document.getElementById('message').value = '';
            new bootstrap.Modal(document.getElementById('requestModal')).show();
        }

        function openAppointmentModal(lawyerId, lawyerName) {
            document.getElementById('appointment_lawyer_id').value = lawyerId;
            document.getElementById('appointment_lawyer_name').value = lawyerName;
            document.getElementById('appointment_date').value = '';
            document.getElementById('appointment_time').value = '';
            document.getElementById('appointment_message').value = '';
            new bootstrap.Modal(document.getElementById('appointmentModal')).show();
        }

        // Smooth scrolling for anchor links
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href^="#"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });

        function markTaskComplete(taskId) {
            if (confirm('Mark this task as completed?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="mark_task_complete">
                    <input type="hidden" name="task_id" value="${taskId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Handle URL hash navigation
        window.addEventListener('load', function() {
            const hash = window.location.hash;
            if (hash) {
                const tabButton = document.querySelector(`button[data-bs-target="${hash}"]`);
                if (tabButton) {
                    new bootstrap.Tab(tabButton).show();
                }
            }
        });

        // Add some smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            // Fade in cards
            const cards = document.querySelectorAll('.dashboard-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(20px)';
                    card.style.transition = 'all 0.5s ease';
                    
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 100);
            });
        });
    </script>
</body>
</html>