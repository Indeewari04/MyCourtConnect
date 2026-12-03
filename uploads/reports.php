<?php
// Report.php - Case Tracker for Lawyers
session_start();

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/CaseFile.php';

// Check lawyer login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

$lawyer_id = $_SESSION['user_id'] ?? null;
$db = new Database();
$conn = $db->getConnection();
$caseFile = new CaseFile($conn);

// Get all cases for this lawyer
$cases = $caseFile->getAllCasesByLawyer($lawyer_id);

// Handle flash messages
$success = $_SESSION['success'] ?? null;
$error = $_SESSION['error'] ?? null;
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Case Tracker - MyCourtConnect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; }
    .card { border-radius: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
    .btn { border-radius: 10px; }
    .table th { background: #0d6efd; color: white; }
  </style>
</head>
<body>
<div class="container mt-5">
  <h2 class="mb-4 text-center">📑 Case Tracker</h2>

  <?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="card p-3">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th>Case No</th>
          <th>Plaintiff</th>
          <th>Defendant</th>
          <th>Next Date</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($cases as $case): ?>
        <tr>
          <td><?= htmlspecialchars($case['case_no']) ?></td>
          <td><?= htmlspecialchars($case['plaintiff']) ?></td>
          <td><?= htmlspecialchars($case['defendant']) ?></td>
          <td><?= htmlspecialchars($case['next_date'] ?? '-') ?></td>
          <td>
            <span class="badge bg-<?= $case['status'] === 'Active' ? 'success' : 'secondary' ?>">
              <?= htmlspecialchars($case['status']) ?>
            </span>
          </td>
          <td>
            <a href="view_case.php?id=<?= $case['id'] ?>" class="btn btn-sm btn-primary">View</a>
            <a href="edit_case.php?id=<?= $case['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
            <?php if ($case['status'] === 'Active'): ?>
              <a href="archive_case.php?id=<?= $case['id'] ?>" class="btn btn-sm btn-danger"
                 onclick="return confirm('Mark this case as over?')">Archive</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
