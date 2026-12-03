<?php
session_start();
require_once __DIR__ . '/classes/Database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

$lawyer_id = $_SESSION['user_id'] ?? null;

$db = new Database();
$conn = $db->getConnection();

// --- Handle search ---
$search = $_GET['search'] ?? null;

// --- Create Case ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_case'])) {
    $client_id = intval($_POST['client_id']);
    $case_no = trim($_POST['case_no']);
    $plaintiff = trim($_POST['plaintiff']);
    $defendant = trim($_POST['defendant']);
    $description = trim($_POST['description']);
    $next_date = $_POST['next_date'];

    if (!$client_id || !$case_no || !$plaintiff || !$defendant) {
        $_SESSION['error'] = "⚠️ Please fill all required fields.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    $allowedTypes = ['application/pdf'];
    $evidence_file = null;
    $document_file = null;

    if (!empty($_FILES['evidence_file']['name'])) {
        if (!in_array($_FILES['evidence_file']['type'], $allowedTypes)) {
            $_SESSION['error'] = "⚠️ Evidence file must be a PDF.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        $evidence_file = "uploads/evidence_" . time() . "_" . basename($_FILES['evidence_file']['name']);
        move_uploaded_file($_FILES['evidence_file']['tmp_name'], $evidence_file);
    }

    if (!empty($_FILES['document_file']['name'])) {
        if (!in_array($_FILES['document_file']['type'], $allowedTypes)) {
            $_SESSION['error'] = "⚠️ Document file must be a PDF.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        $document_file = "uploads/document_" . time() . "_" . basename($_FILES['document_file']['name']);
        move_uploaded_file($_FILES['document_file']['tmp_name'], $document_file);
    }

    $stmt = $conn->prepare("INSERT INTO case_tracker (lawyer_id, client_id, case_no, plaintiff, defendant, description, next_date, evidence_file, document_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')");
    $stmt->bind_param("iisssssss", $lawyer_id, $client_id, $case_no, $plaintiff, $defendant, $description, $next_date, $evidence_file, $document_file);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "✅ Case created successfully.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- Update Case ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_case'])) {
    $case_id = intval($_POST['case_id']);
    $description = trim($_POST['description']);
    $next_date = $_POST['next_date'];

    if (!$description || !$next_date) {
        $_SESSION['error'] = "⚠️ Description and Next Date are required.";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }

    $allowedTypes = ['application/pdf'];
    $evidence_file = null;
    $document_file = null;

    if (!empty($_FILES['evidence_file']['name'])) {
        if (!in_array($_FILES['evidence_file']['type'], $allowedTypes)) {
            $_SESSION['error'] = "⚠️ Evidence file must be a PDF.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        $evidence_file = "uploads/evidence_" . time() . "_" . basename($_FILES['evidence_file']['name']);
        move_uploaded_file($_FILES['evidence_file']['tmp_name'], $evidence_file);
    }

    if (!empty($_FILES['document_file']['name'])) {
        if (!in_array($_FILES['document_file']['type'], $allowedTypes)) {
            $_SESSION['error'] = "⚠️ Document file must be a PDF.";
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
        $document_file = "uploads/document_" . time() . "_" . basename($_FILES['document_file']['name']);
        move_uploaded_file($_FILES['document_file']['tmp_name'], $document_file);
    }

    $stmt = $conn->prepare("UPDATE case_tracker SET description=?, next_date=? WHERE id=? AND lawyer_id=?");
    $stmt->bind_param("ssii", $description, $next_date, $case_id, $lawyer_id);
    $stmt->execute();
    $stmt->close();

    if ($evidence_file) {
        $stmt = $conn->prepare("UPDATE case_tracker SET evidence_file=? WHERE id=? AND lawyer_id=?");
        $stmt->bind_param("sii", $evidence_file, $case_id, $lawyer_id);
        $stmt->execute();
        $stmt->close();
    }

    if ($document_file) {
        $stmt = $conn->prepare("UPDATE case_tracker SET document_file=? WHERE id=? AND lawyer_id=?");
        $stmt->bind_param("sii", $document_file, $case_id, $lawyer_id);
        $stmt->execute();
        $stmt->close();
    }

    $_SESSION['success'] = "✅ Case updated successfully.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- Hide Case ---
if (isset($_GET['hide'])) {
    $id = intval($_GET['hide']);
    $stmt = $conn->prepare("UPDATE case_tracker SET status='Hidden' WHERE id=? AND lawyer_id=?");
    $stmt->bind_param("ii", $id, $lawyer_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "🙈 Case hidden.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- Delete Case ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM case_tracker WHERE id=? AND lawyer_id=?");
    $stmt->bind_param("ii", $id, $lawyer_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success'] = "🗑️ Case deleted.";
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// --- Fetch Cases ---
$cases = [];
if ($search) {
    $stmt = $conn->prepare("SELECT c.*, u.full_name as client_name FROM case_tracker c 
                           LEFT JOIN clients cl ON c.client_id=cl.id 
                           LEFT JOIN users u ON cl.id = u.id AND u.role = 'client'
                           WHERE c.lawyer_id=? AND (c.case_no LIKE ? OR c.plaintiff LIKE ? OR c.defendant LIKE ?) 
                           ORDER BY c.created_at DESC");
    $searchTerm = "%$search%";
    $stmt->bind_param("isss", $lawyer_id, $searchTerm, $searchTerm, $searchTerm);
} else {
    $stmt = $conn->prepare("SELECT c.*, u.full_name as client_name FROM case_tracker c 
                           LEFT JOIN clients cl ON c.client_id=cl.id 
                           LEFT JOIN users u ON cl.id = u.id AND u.role = 'client'
                           WHERE c.lawyer_id=? ORDER BY c.created_at DESC");
    $stmt->bind_param("i", $lawyer_id);
}
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    $cases = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();

$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Lawyer Case Tracker</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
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
    background: var(--bg-primary);
    color: var(--text-primary);
    font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height: 100vh;
}

.navbar-modern {
    background: var(--bg-secondary);
    backdrop-filter: blur(10px);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
    padding: 1rem 0.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    z-index: 10;
}

.navbar-modern .navbar-brand {
    font-weight: 700;
    color: var(--text-primary) !important;
    letter-spacing: 1px;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.navbar-modern .center-title {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    font-size: 1.32rem;
    font-weight: 800;
    color: var(--text-primary);
    letter-spacing: 0.7px;
}

.navbar-modern .btn-back {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    background: var(--accent-primary);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 8px 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    transition: var(--transition);
    font-weight: 500;
}

.navbar-modern .btn-back:hover {
    background: var(--accent-secondary);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
}

.case-card {
    background: var(--bg-secondary);
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    border: 1px solid rgba(255, 255, 255, 0.1);
    padding: 2rem;
    margin-bottom: 2rem;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.case-card:hover {
    box-shadow: 0 16px 48px rgba(0, 0, 0, 0.35);
    transform: translateY(-4px);
    border-color: var(--accent-primary);
}

.case-card h5 {
    color: var(--text-primary);
    font-weight: 700;
    margin-bottom: 1rem;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.case-card .case-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1.2rem;
    margin-bottom: 1rem;
    font-size: 1.04rem;
}

.case-card .case-meta span {
    color: var(--text-secondary);
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.case-card .case-status {
    font-weight: 700;
    border-radius: 20px;
    padding: 0.3rem 1rem;
    font-size: 0.9rem;
    margin-left: 1rem;
}

.case-status[data-status="Active"] {
    background: rgba(16, 185, 129, 0.2);
    color: var(--success);
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.case-status[data-status="Closed"] {
    background: rgba(239, 68, 68, 0.2);
    color: var(--danger);
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.case-status[data-status="Pending"] {
    background: rgba(245, 158, 11, 0.2);
    color: var(--warning);
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.case-status[data-status="Hidden"] {
    background: rgba(148, 163, 184, 0.2);
    color: var(--text-muted);
    border: 1px solid rgba(148, 163, 184, 0.3);
}

.case-card .case-desc {
    color: var(--text-secondary);
    font-size: 1.08rem;
    margin: 1rem 0;
    line-height: 1.6;
}

.case-card .case-date {
    color: var(--text-muted);
    font-size: 0.98rem;
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.case-card .case-files {
    margin-top: 1rem;
    display: flex;
    gap: 1rem;
    flex-wrap: wrap;
}

.case-card .case-file-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--accent-primary);
    background: rgba(99, 102, 241, 0.1);
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-size: 0.95rem;
    text-decoration: none;
    font-weight: 500;
    transition: var(--transition);
    border: 1px solid rgba(99, 102, 241, 0.2);
}

.case-card .case-file-link:hover {
    background: rgba(99, 102, 241, 0.2);
    color: var(--accent-secondary);
    transform: translateY(-2px);
}

.input-group.search-bar-medium {
    max-width: 400px;
    margin: 0 auto 2rem auto;
}

.input-group .form-control {
    background: var(--bg-secondary);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--text-primary);
    border-radius: var(--border-radius) 0 0 var(--border-radius);
}

.input-group .form-control:focus {
    background: var(--bg-secondary);
    border-color: var(--accent-primary);
    color: var(--text-primary);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
}

.input-group .btn {
    border-radius: 0 var(--border-radius) var(--border-radius) 0;
    background: var(--accent-primary);
    border: none;
    font-weight: 500;
}

.input-group .btn:hover {
    background: var(--accent-secondary);
}

.form-control, .form-select {
    background: var(--bg-secondary);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: var(--text-primary);
    border-radius: var(--border-radius);
    padding: 0.75rem 1rem;
}

.form-control:focus, .form-select:focus {
    background: var(--bg-secondary);
    border-color: var(--accent-primary);
    color: var(--text-primary);
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
}

.form-control::placeholder {
    color: var(--text-muted);
}

.btn {
    border-radius: var(--border-radius);
    padding: 0.75rem 1.5rem;
    font-weight: 500;
    transition: var(--transition);
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
}

.btn-success {
    background: linear-gradient(135deg, var(--success), #0d9669);
}

.btn-primary {
    background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
}

.btn-danger {
    background: linear-gradient(135deg, var(--danger), #c53030);
}

.btn-secondary {
    background: rgba(148, 163, 184, 0.2);
    color: var(--text-muted);
    border: 1px solid rgba(148, 163, 184, 0.3);
}

.btn-secondary:hover {
    background: rgba(148, 163, 184, 0.3);
    color: var(--text-primary);
}

.alert {
    border-radius: var(--border-radius);
    border: none;
    padding: 1rem 1.5rem;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    border-left: 4px solid;
}

.alert-success {
    background: rgba(16, 185, 129, 0.15);
    color: var(--success);
    border-left-color: var(--success);
}

.alert-danger {
    background: rgba(239, 68, 68, 0.15);
    color: var(--danger);
    border-left-color: var(--danger);
}

.alert-info {
    background: rgba(59, 130, 246, 0.15);
    color: #3b82f6;
    border-left-color: #3b82f6;
}

footer {
    background: var(--bg-secondary);
    color: var(--text-muted);
    padding: 1.5rem;
    text-align: center;
    margin-top: 3rem;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

@media (max-width: 768px) {
    .case-card {
        padding: 1.5rem;
    }
    
    .navbar-modern .center-title {
        font-size: 1.1rem;
        position: static;
        transform: none;
        text-align: center;
        margin: 0.5rem 0;
    }
    
    .navbar-modern .btn-back {
        position: static;
        transform: none;
        margin-top: 1rem;
        width: 100%;
    }
    
    .input-group.search-bar-medium {
        max-width: 100%;
    }
    
    .case-meta {
        flex-direction: column;
        gap: 0.5rem !important;
    }
}

/* Custom file input styling */
.form-control[type="file"] {
    padding: 0.5rem;
}

.form-control[type="file"]::file-selector-button {
    background: var(--accent-primary);
    color: white;
    border: none;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    margin-right: 1rem;
    transition: var(--transition);
}

.form-control[type="file"]::file-selector-button:hover {
    background: var(--accent-secondary);
}
</style>
</head>
<body>
<nav class="navbar navbar-modern mb-4">
  <div class="container-fluid position-relative">
    <a class="navbar-brand" href="#">
      <i class="bi bi-folder2-open"></i>
      Case Tracker
    </a>
    <span class="center-title">Case Management System</span>
    <a href="lawyer_dashboard.php" class="btn btn-back">
      <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>
  </div>
</nav>

<div class="container mt-4 mb-5">
  <?php if ($success): ?>
    <div class="alert alert-success">
      <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?>
  
  <?php if ($error): ?>
    <div class="alert alert-danger">
      <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="GET" class="mb-4">
    <div class="input-group search-bar-medium shadow">
      <input type="text" name="search" class="form-control" placeholder="🔍 Search cases..." value="<?= htmlspecialchars($search ?? '') ?>">
      <button class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
    </div>
  </form>

  <div class="case-card mb-4">
    <h5><i class="bi bi-plus-circle"></i> Add New Case</h5>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="create_case" value="1">
      <div class="row mb-3">
        <div class="col-md-3 mb-2">
          <input type="text" name="case_no" class="form-control" placeholder="Case No" required>
        </div>
        <div class="col-md-3 mb-2">
          <input type="text" name="plaintiff" class="form-control" placeholder="Plaintiff" required>
        </div>
        <div class="col-md-3 mb-2">
          <input type="text" name="defendant" class="form-control" placeholder="Defendant" required>
        </div>
        <div class="col-md-3 mb-2">
          <select name="client_id" class="form-control" required>
            <option value="">Select Client</option>
            <?php
            $clients = $conn->query("SELECT u.id, u.full_name FROM users u WHERE u.role = 'client' ORDER BY u.full_name ASC");
            while ($client = $clients->fetch_assoc()) {
                echo "<option value='{$client['id']}'>{$client['full_name']}</option>";
            }
            ?>
          </select>
        </div>
      </div>
      <textarea name="description" class="form-control mb-3" placeholder="Case description" rows="3" required></textarea>
      <div class="row mb-3">
        <div class="col-md-6 mb-2">
          <input type="date" name="next_date" class="form-control" required>
        </div>
        <div class="col-md-6 mb-2">
          <!-- Spacer for alignment -->
        </div>
      </div>
      <div class="row mb-3">
        <div class="col-md-6 mb-2">
          <label class="form-label">Evidence File (PDF)</label>
          <input type="file" name="evidence_file" class="form-control" accept="application/pdf">
        </div>
        <div class="col-md-6 mb-2">
          <label class="form-label">Document File (PDF)</label>
          <input type="file" name="document_file" class="form-control" accept="application/pdf">
        </div>
      </div>
      <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Add Case</button>
    </form>
  </div>

  <?php foreach ($cases as $case): ?>
    <div class="case-card">
      <h5>
        <i class="bi bi-folder2-open"></i> Case No: <?= htmlspecialchars($case['case_no']) ?>
        <span class="case-status" data-status="<?= htmlspecialchars($case['status']) ?>">
          <?= htmlspecialchars($case['status']) ?>
        </span>
      </h5>
      
      <div class="case-meta">
        <span><i class="bi bi-person"></i> <?= htmlspecialchars($case['client_name']) ?></span>
        <span><i class="bi bi-building"></i> <?= htmlspecialchars($case['plaintiff']) ?> vs <?= htmlspecialchars($case['defendant']) ?></span>
      </div>
      
      <div class="case-date">
        <i class="bi bi-calendar-event"></i> Filed: <?= isset($case['created_at']) ? htmlspecialchars(date('d M Y', strtotime($case['created_at']))) : '' ?>
      </div>
      
      <div class="case-date">
        <i class="bi bi-calendar-check"></i> Next Date: <?= isset($case['next_date']) ? htmlspecialchars(date('d M Y', strtotime($case['next_date']))) : 'N/A' ?>
      </div>
      
      <div class="case-desc"><?= nl2br(htmlspecialchars($case['description'])) ?></div>
      
      <div class="case-files">
        <?php if (!empty($case['evidence_file'])): ?>
          <a href="<?= htmlspecialchars($case['evidence_file']) ?>" class="case-file-link" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> Evidence
          </a>
        <?php endif; ?>
        <?php if (!empty($case['document_file'])): ?>
          <a href="<?= htmlspecialchars($case['document_file']) ?>" class="case-file-link" target="_blank">
            <i class="bi bi-file-earmark-pdf"></i> Document
          </a>
        <?php endif; ?>
      </div>
      
      <form method="POST" enctype="multipart/form-data" class="mt-4">
        <input type="hidden" name="update_case" value="1">
        <input type="hidden" name="case_id" value="<?= $case['id'] ?>">
        
        <textarea name="description" class="form-control mb-3" rows="3" required><?= htmlspecialchars($case['description']) ?></textarea>
        
        <div class="row mb-3">
          <div class="col-md-6">
            <input type="date" name="next_date" class="form-control" value="<?= htmlspecialchars($case['next_date']) ?>" required>
          </div>
        </div>
        
        <div class="row mb-3">
          <div class="col-md-6 mb-2">
            <label class="form-label">Evidence File</label>
            <?php if ($case['evidence_file']): ?>
              <a href="<?= htmlspecialchars($case['evidence_file']) ?>" target="_blank" class="d-block mb-2 text-primary">
                <i class="bi bi-file-earmark-pdf"></i> View Current File
              </a>
            <?php endif; ?>
            <input type="file" name="evidence_file" class="form-control" accept="application/pdf">
          </div>
          
          <div class="col-md-6 mb-2">
            <label class="form-label">Document File</label>
            <?php if ($case['document_file']): ?>
              <a href="<?= htmlspecialchars($case['document_file']) ?>" target="_blank" class="d-block mb-2 text-primary">
                <i class="bi bi-file-earmark-pdf"></i> View Current File
              </a>
            <?php endif; ?>
            <input type="file" name="document_file" class="form-control" accept="application/pdf">
          </div>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mt-3">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-save"></i> Update Case
          </button>
          
          <div>
            <a href="?hide=<?= $case['id'] ?>" class="btn btn-secondary">
              <i class="bi bi-eye-slash"></i> Hide
            </a>
            <a href="?delete=<?= $case['id'] ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this case?')">
              <i class="bi bi-trash"></i> Delete
            </a>
          </div>
        </div>
      </form>
    </div>
  <?php endforeach; ?>

  <?php if (empty($cases)): ?>
    <div class="alert alert-info text-center py-4">
      <i class="bi bi-info-circle me-2"></i> No case files found.
    </div>
  <?php endif; ?>
</div>

<footer class="text-center py-4 mt-5">
  &copy; <?= date('Y') ?> MyCourtConnect — Empowering Legal Access
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>