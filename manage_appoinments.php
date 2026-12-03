<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

require_once "classes/Database.php";
require_once "classes/Appointment.php";

$db = new Database();
$conn = $db->getConnection();
$appointmentObj = new Appointment($conn);

$lawyer_id = $_SESSION['user_id'];
$success = $error = null;

// Handle lawyer actions (accept/reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['appointment_id'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $action = $_POST['action'] === 'accept' ? 'Accepted' : 'Rejected';

  if ($appointmentObj->updateStatus($appointment_id, $action, $lawyer_id)) {
    $success = "Appointment has been $action.";
    // Notify client of status change
    $stmt = $conn->prepare("SELECT client_id FROM appointments WHERE appointment_id=?");
    $stmt->bind_param('i', $appointment_id);
    $stmt->execute();
    $stmt->bind_result($client_id);
    if ($stmt->fetch()) {
    $msg = "Your appointment has been $action.";
    $stmt->close(); // Close before new query
    $n = $conn->prepare("INSERT INTO notifications (user_id, user_role, message, is_read, created_at) VALUES (?, 'client', ?, 0, NOW())");
    $n->bind_param('is', $client_id, $msg);
    $n->execute();
  } else {
    $stmt->close();
  }
  } else {
    $error = "Failed to update appointment.";
  }
}

// Fetch lawyer's appointments (both client and student)
$appointments = $appointmentObj->getAppointmentsByLawyer($lawyer_id);

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Appointments — MyCourtConnect</title>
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
    --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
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
    min-height: 100vh;
}

/* Navbar */
.navbar {
    background: var(--bg-secondary);
    backdrop-filter: blur(10px);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
    padding: 0.8rem 2rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.navbar-brand {
    font-weight: 700;
    color: var(--text-primary) !important;
    display: flex;
    align-items: center;
    gap: 10px;
}

.nav-link {
    color: var(--text-secondary) !important;
    font-weight: 500;
    margin-right: 15px;
    transition: var(--transition);
}

.nav-link:hover {
    color: var(--accent-primary) !important;
}

/* Header */
.page-header {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 30px 25px;
    box-shadow: var(--card-shadow);
    margin: 25px 0;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.page-header h2 {
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.page-header p {
    color: var(--text-muted);
    text-align: center;
    margin-top: 10px;
}

/* Table Styling */
.table-card {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    padding: 25px;
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(255, 255, 255, 0.1);
    overflow: hidden;
}

.table {
    color: var(--text-primary);
    margin-bottom: 0;
}

.table thead {
    background: var(--accent-primary);
    color: var(--text-primary);
}

.table th {
    font-weight: 600;
    padding: 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.table td {
    padding: 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    vertical-align: middle;
}

.table tbody tr {
    transition: var(--transition);
    background: var(--bg-secondary);
}

.table tbody tr:hover {
    background: var(--bg-tertiary);
    transform: translateY(-1px);
}

/* Status Badges */
.badge {
    font-size: 0.85rem;
    padding: 8px 16px;
    border-radius: 20px;
    font-weight: 500;
}

.badge.bg-success {
    background: rgba(16, 185, 129, 0.2) !important;
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.badge.bg-danger {
    background: rgba(239, 68, 68, 0.2) !important;
    color: #ef4444;
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.badge.bg-secondary {
    background: rgba(148, 163, 184, 0.2) !important;
    color: var(--text-muted);
    border: 1px solid rgba(148, 163, 184, 0.3);
}

/* Buttons */
.btn-action {
    border-radius: 8px;
    font-size: 0.85rem;
    padding: 8px 16px;
    font-weight: 500;
    transition: var(--transition);
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
}

.btn-success {
    background: linear-gradient(135deg, var(--success), #0d9669);
}

.btn-danger {
    background: linear-gradient(135deg, var(--danger), #c53030);
}

.btn-back {
    background: var(--accent-primary);
    color: white;
    border: none;
    border-radius: 8px;
    padding: 10px 20px;
    margin-bottom: 20px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: var(--transition);
    font-weight: 500;
}

.btn-back:hover {
    background: var(--accent-secondary);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(99, 102, 241, 0.3);
}

/* Alerts */
.alert {
    border-radius: var(--border-radius);
    border: none;
    padding: 16px 20px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.alert-success {
    background: rgba(16, 185, 129, 0.15);
    color: var(--success);
    border-left: 4px solid var(--success);
}

.alert-danger {
    background: rgba(239, 68, 68, 0.15);
    color: var(--danger);
    border-left: 4px solid var(--danger);
}

/* Action buttons container */
.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 15px;
    opacity: 0.5;
}

.empty-state h4 {
    margin-bottom: 10px;
    color: var(--text-secondary);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .navbar {
        padding: 0.8rem 1rem;
    }
    
    .page-header {
        padding: 20px 15px;
        margin: 15px 0;
    }
    
    .table-card {
        padding: 15px;
    }
    
    .table-responsive {
        border-radius: var(--border-radius);
        overflow: hidden;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 8px;
    }
    
    .btn-action {
        width: 100%;
        justify-content: center;
    }
}

/* Scrollbar styling */
.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: var(--bg-tertiary);
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: var(--accent-primary);
    border-radius: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: var(--accent-secondary);
}
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="lawyer_dashboard.php">
      <i class="fa-solid fa-scale-balanced"></i> MyCourtConnect
    </a>
    <button class="navbar-toggler text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="fa fa-bars"></span>
    </button>
  </div>
</nav>

<div class="container py-4">

  <!-- Back Button -->
  <a href="lawyer_dashboard.php" class="btn btn-back">
    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
  </a>

  <!-- Page Header -->
  <div class="page-header text-center">
    <h2><i class="fa-solid fa-calendar-check"></i> Manage Appointments</h2>
    <p>Review and respond to client appointment requests</p>
  </div>

  <!-- Alerts -->
  <?php if($success): ?>
    <div class="alert alert-success">
      <i class="fa-solid fa-circle-check"></i> <?= e($success) ?>
    </div>
  <?php endif; ?>
  
  <?php if($error): ?>
    <div class="alert alert-danger">
      <i class="fa-solid fa-triangle-exclamation"></i> <?= e($error) ?>
    </div>
  <?php endif; ?>

  <!-- Appointments Table -->
  <div class="table-card">
    <?php if(!empty($appointments)): ?>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Client</th>
              <th>Date</th>
              <th>Status</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($appointments as $index=>$appt): ?>
              <tr>
                <td class="fw-bold"><?= $index+1 ?></td>
                <td>
                  <i class="fa-solid fa-user me-2" style="color: var(--accent-primary);"></i>
                  <?= e($appt['full_name']) ?>
                </td>
                <td>
                  <i class="fa-solid fa-clock me-2" style="color: var(--text-muted);"></i>
                  <?= e($appt['date']) ?>
                </td>
                <td>
                  <span class="badge bg-<?= $appt['status']=='Accepted'?'success':($appt['status']=='Rejected'?'danger':'secondary') ?>">
                    <?= e($appt['status']) ?>
                  </span>
                </td>
                <td class="text-center">
                  <div class="action-buttons">
                    <?php if($appt['status'] === 'Pending'): ?>
                      <form method="POST" class="d-inline">
                        <input type="hidden" name="appointment_id" value="<?= (int)$appt['appointment_id'] ?>">
                        <button type="submit" name="action" value="accept" class="btn btn-success btn-action">
                          <i class="fa-solid fa-check"></i> Accept
                        </button>
                      </form>
                      <form method="POST" class="d-inline">
                        <input type="hidden" name="appointment_id" value="<?= (int)$appt['appointment_id'] ?>">
                        <button type="submit" name="action" value="reject" class="btn btn-danger btn-action">
                          <i class="fa-solid fa-xmark"></i> Reject
                        </button>
                      </form>
                    <?php elseif($appt['status'] === 'Accepted'): ?>
                      <?php
                      // Only show chat for the first accepted appointment per client
                      static $shownClients = [];
                      if ($appt['status'] === 'Accepted' && isset($appt['client_id'])) {
                        if (!in_array($appt['client_id'], $shownClients)) {
                          $shownClients[] = $appt['client_id'];
                      ?>
                        <a href="chat_page.php?to=<?= (int)$appt['client_id'] ?>" class="btn btn-primary btn-action">
                          <i class="fa-solid fa-comment"></i> Chat
                        </a>
                      <?php 
                        } else {
                      ?>
                          <span class="text-muted small">Chat already available</span>
                      <?php 
                        }
                      } else if(isset($appt['client_id'])) { ?>
                        <span class="text-danger small">Client not found</span>
                      <?php } ?>
                    <?php else: ?>
                      <span class="text-muted small">No action available</span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <i class="fa-solid fa-calendar-xmark"></i>
        <h4>No appointments found</h4>
        <p>You don't have any appointment requests at this time.</p>
      </div>
    <?php endif; ?>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>