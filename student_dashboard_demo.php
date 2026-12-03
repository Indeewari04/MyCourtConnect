<?php
// Demo version of student dashboard - bypasses authentication for testing
if (session_status() === PHP_SESSION_NONE) session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/DatabasePDO.php';
require_once __DIR__ . '/classes/Student.php';

// Demo mode - create fake session
$_SESSION['user_id'] = 1; // Demo user ID
$_SESSION['role'] = 'student';
$_SESSION['name'] = 'Demo Student';

$student_id = 1; // Using demo ID
error_log("Student dashboard demo loaded for user_id: $student_id");

try {
    $db = new Database();
    $conn = $db->getConnection();
    $dbPDO = new DatabasePDO();
    
    // Create a demo profile if student doesn't exist
    $profile = [
        'full_name' => 'Demo Student',
        'email' => 'demo@student.com',
        'phone' => '123-456-7890',
        'address' => '123 Demo Street',
        'city' => 'Demo City',
        'university' => 'Demo University',
        'faculty' => 'Faculty of Law',
        'year_of_study' => '2',
        'degree_program' => 'Bachelor of Laws (LLB)',
        'expected_graduation_year' => '2026',
        'gpa' => '3.75',
        'areas_of_interest' => 'Corporate Law, Human Rights',
        'academic_achievements' => 'Dean\'s List 2024',
        'verification_status' => 'pending'
    ];
    
    error_log("Demo profile created successfully");
    
} catch (Exception $e) {
    error_log("Error in demo dashboard: " . $e->getMessage());
    // Create minimal profile for demo
    $profile = [
        'full_name' => 'Demo Student',
        'email' => 'demo@student.com',
        'verification_status' => 'pending'
    ];
}

// Handle AJAX requests for demo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'update_profile') {
        echo json_encode(['success' => true, 'message' => 'Demo: Profile would be updated']);
        exit;
    } elseif ($_POST['action'] === 'submit_apprenticeship') {
        echo json_encode(['success' => true, 'message' => 'Demo: Apprenticeship request would be submitted']);
        exit;
    }
}

// Get demo data for dashboard
$apprenticeship_requests = [];
$tasks = [];
$announcements = [];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - MyCourtConnect (Demo)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #ecf0f1;
            --dark-text: #2c3e50;
        }

        body {
            background: linear-gradient(135deg, var(--light-bg) 0%, #d5dbdb 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, #34495e 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .navbar-brand {
            font-weight: bold;
            color: white !important;
        }

        .main-container {
            margin-top: 20px;
        }

        .dashboard-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border: none;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-header {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #5dade2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
            padding: 15px 20px;
        }

        .nav-tabs {
            border-bottom: none;
            margin-bottom: 20px;
        }

        .nav-tabs .nav-link {
            border: none;
            border-radius: 10px 10px 0 0;
            margin-right: 5px;
            background: #f8f9fa;
            color: var(--dark-text);
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            background: var(--secondary-color);
            color: white;
        }

        .nav-tabs .nav-link.active {
            background: var(--secondary-color);
            color: white;
            border-color: var(--secondary-color);
        }

        .tab-content {
            padding: 20px;
            background: white;
            border-radius: 0 10px 10px 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .demo-banner {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #5dade2 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-graduation-cap"></i> MyCourtConnect - Student Portal
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <!-- Demo Banner -->
        <div class="demo-banner">
            <i class="fas fa-info-circle"></i>
            <strong>DEMO MODE:</strong> This is a demonstration of the student dashboard. 
            No data will be saved. Register as a student to access the full functionality.
        </div>

        <!-- Welcome Card -->
        <div class="card dashboard-card">
            <div class="card-header">
                <h4 class="mb-0">
                    <i class="fas fa-user"></i> Welcome, <?= htmlspecialchars($profile['full_name']) ?>!
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($profile['email']) ?></p>
                        <p class="mb-1"><strong>University:</strong> <?= htmlspecialchars($profile['university'] ?? 'Not specified') ?></p>
                        <p class="mb-1"><strong>Faculty:</strong> <?= htmlspecialchars($profile['faculty'] ?? 'Not specified') ?></p>
                        <p class="mb-0"><strong>Verification Status:</strong> 
                            <span class="badge bg-warning">
                                <i class="fas fa-clock"></i> <?= ucfirst($profile['verification_status']) ?>
                            </span>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <a href="index.php" class="btn btn-primary">
                            <i class="fas fa-home"></i> Home
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Dashboard Tabs -->
        <div class="card dashboard-card">
            <div class="card-body p-0">
                <!-- Tab Navigation -->
                <ul class="nav nav-tabs" id="dashboardTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" 
                                data-bs-target="#overview" type="button" role="tab">
                            <i class="fas fa-chart-line"></i> Overview
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="apprenticeship-tab" data-bs-toggle="tab" 
                                data-bs-target="#apprenticeship" type="button" role="tab">
                            <i class="fas fa-handshake"></i> Apprenticeship
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tasks-tab" data-bs-toggle="tab" 
                                data-bs-target="#tasks" type="button" role="tab">
                            <i class="fas fa-tasks"></i> Tasks
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-tab" data-bs-toggle="tab" 
                                data-bs-target="#profile" type="button" role="tab">
                            <i class="fas fa-user-edit"></i> Profile
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="announcements-tab" data-bs-toggle="tab" 
                                data-bs-target="#announcements" type="button" role="tab">
                            <i class="fas fa-bullhorn"></i> Announcements
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="dashboardTabsContent">
                    <!-- Overview Tab -->
                    <div class="tab-pane fade show active" id="overview" role="tabpanel">
                        <h5><i class="fas fa-chart-line"></i> Dashboard Overview</h5>
                        <div class="row mt-3">
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <i class="fas fa-graduation-cap fa-2x text-primary mb-2"></i>
                                    <h6>GPA</h6>
                                    <h4 class="text-primary"><?= htmlspecialchars($profile['gpa'] ?? '0.00') ?></h4>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <i class="fas fa-calendar-alt fa-2x text-success mb-2"></i>
                                    <h6>Year of Study</h6>
                                    <h4 class="text-success"><?= htmlspecialchars($profile['year_of_study'] ?? 'N/A') ?></h4>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <i class="fas fa-handshake fa-2x text-warning mb-2"></i>
                                    <h6>Apprenticeships</h6>
                                    <h4 class="text-warning">0</h4>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card text-center">
                                    <i class="fas fa-tasks fa-2x text-info mb-2"></i>
                                    <h6>Active Tasks</h6>
                                    <h4 class="text-info">0</h4>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6>Recent Activity</h6>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Demo Mode:</strong> In the actual system, this would show your recent activities, 
                                    upcoming deadlines, and important notifications.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Apprenticeship Tab -->
                    <div class="tab-pane fade" id="apprenticeship" role="tabpanel">
                        <h5><i class="fas fa-handshake"></i> Apprenticeship Opportunities</h5>
                        <p>Connect with experienced lawyers for mentorship and practical experience.</p>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-lightbulb"></i>
                            <strong>Demo Mode:</strong> This would show available apprenticeship opportunities 
                            and allow you to submit applications.
                        </div>
                        
                        <button class="btn btn-primary">
                            <i class="fas fa-plus"></i> Request Apprenticeship (Demo)
                        </button>
                    </div>

                    <!-- Tasks Tab -->
                    <div class="tab-pane fade" id="tasks" role="tabpanel">
                        <h5><i class="fas fa-tasks"></i> My Tasks</h5>
                        <p>Track your assignments and learning objectives.</p>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-clipboard-list"></i>
                            <strong>Demo Mode:</strong> This would show your assigned tasks, deadlines, 
                            and allow you to submit completed work.
                        </div>
                    </div>

                    <!-- Profile Tab -->
                    <div class="tab-pane fade" id="profile" role="tabpanel">
                        <h5><i class="fas fa-user-edit"></i> Edit Profile</h5>
                        <form id="profileForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($profile['full_name']) ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" value="<?= htmlspecialchars($profile['email']) ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">University</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($profile['university'] ?? '') ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Degree Program</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($profile['degree_program'] ?? '') ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Faculty</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($profile['faculty'] ?? '') ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Year of Study</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($profile['year_of_study'] ?? '') ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">GPA</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($profile['gpa'] ?? '') ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Areas of Interest</label>
                                        <textarea class="form-control" rows="3" readonly><?= htmlspecialchars($profile['areas_of_interest'] ?? '') ?></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Demo Mode:</strong> Profile editing is disabled in demo mode. 
                                Register as a student to edit your profile.
                            </div>
                        </form>
                    </div>

                    <!-- Announcements Tab -->
                    <div class="tab-pane fade" id="announcements" role="tabpanel">
                        <h5><i class="fas fa-bullhorn"></i> Announcements</h5>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-megaphone"></i>
                            <strong>Demo Mode:</strong> This would show important announcements 
                            from administrators and your mentors.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>