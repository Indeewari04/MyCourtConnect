<?php 
// Start session once
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/classes/Database.php';

// Ensure lawyer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'lawyer') {
    header("Location: login.php");
    exit;
}

$lawyerId = (int)$_SESSION['user_id'];
$db = new Database();
$conn = $db->getConnection();

$msg = '';
$error = '';

// Fetch profile
$stmt = $conn->prepare("SELECT l.*, u.full_name, u.email FROM lawyers l 
                       JOIN users u ON l.id = u.id AND u.role = 'lawyer'
                       WHERE l.id=?");
$stmt->bind_param("i", $lawyerId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name   = trim($_POST['full_name'] ?? '');
    $gender      = trim($_POST['gender'] ?? '');
    $nic         = trim($_POST['nic'] ?? '');
    $dob         = trim($_POST['dob'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $bar_no      = trim($_POST['bar_membership_no'] ?? '');
    $admission   = trim($_POST['admission_year'] ?? '');
    $practice    = trim($_POST['practice_type'] ?? '');

    $courtsArray = (array)($_POST['primary_courts'] ?? []);
    $courts = implode(',', $courtsArray);
    if (!empty($_POST['other_court'])) {
        $courts .= ',' . trim($_POST['other_court']);
    }

    $jurisdictionsArray = (array)($_POST['jurisdictions'] ?? []);
    $jurisdictions = implode(',', $jurisdictionsArray);

    // Handle profile image
    $profile_image = $profile['profile_image'] ?? '';
    if (!empty($_FILES['profile_image']['name'])) {
        $targetDir = __DIR__ . "/uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $fileName = time() . "_" . basename($_FILES["profile_image"]["name"]);
        $targetFile = $targetDir . $fileName;
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $targetFile)) {
            $profile_image = $fileName;
        }
    }

  // Update lawyer-specific fields in lawyers table
  $stmt = $conn->prepare("UPDATE lawyers 
    SET gender=?, nic=?, dob=?, phone=?, 
      bar_membership_no=?, admission_year=?, practice_type=?, 
      primary_courts=?, geographical_jurisdictions=?, profile_image=? 
    WHERE id=?");
  $stmt->bind_param(
    "ssssssssssi",
    $gender, $nic, $dob, $phone,
    $bar_no, $admission, $practice, $courts, $jurisdictions, $profile_image,
    $lawyerId
  );

  $success = $stmt->execute();
  $stmt->close();

  // Update full_name and email in users table
  $stmt = $conn->prepare("UPDATE users SET full_name=?, email=? WHERE id=? AND role='lawyer'");
  $stmt->bind_param("ssi", $full_name, $email, $lawyerId);
  $success = $success && $stmt->execute();
  $stmt->close();

  if ($success) {
    $msg = "Profile updated successfully.";
    $stmt = $conn->prepare("SELECT l.*, u.full_name, u.email FROM lawyers l 
                 JOIN users u ON l.id = u.id AND u.role = 'lawyer'
                 WHERE l.id=?");
    $stmt->bind_param("i", $lawyerId);
    $stmt->execute();
    $profile = $stmt->get_result()->fetch_assoc();
    $stmt->close();
  } else {
    $error = "Failed to update profile.";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Lawyer Profile | MyCourtConnect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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
      --danger: #ef4444;
      --border-radius: 12px;
      --transition: all 0.3s ease;
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      background: var(--bg-primary);
      color: var(--text-primary);
      font-family: 'Inter', 'Segoe UI', sans-serif;
      min-height: 100vh;
      padding-top: 70px;
      line-height: 1.6;
    }

    /* Navbar */
    .navbar-custom {
      background: var(--bg-secondary);
      backdrop-filter: blur(10px);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
      padding: 0.8rem 2rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .navbar-custom .navbar-brand {
      color: var(--text-primary);
      font-weight: 700;
      font-size: 1.4rem;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .navbar-custom .btn-back {
      background: var(--accent-primary);
      color: white;
      border: none;
      border-radius: 8px;
      padding: 8px 16px;
      font-weight: 500;
      transition: var(--transition);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .navbar-custom .btn-back:hover {
      background: var(--accent-secondary);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    /* Profile Card */
    .profile-card {
      background: var(--bg-secondary);
      border-radius: 16px;
      box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
      width: 95%;
      max-width: 1000px;
      padding: 40px;
      margin: 30px auto;
      border: 1px solid rgba(255, 255, 255, 0.1);
      animation: fadeIn 0.6s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .profile-header {
      text-align: center;
      margin-bottom: 40px;
      position: relative;
    }

    .profile-img-container {
      position: relative;
      display: inline-block;
      margin-bottom: 20px;
    }

    .profile-img {
      width: 140px;
      height: 140px;
      object-fit: cover;
      border-radius: 50%;
      border: 4px solid var(--accent-primary);
      box-shadow: 0 8px 24px rgba(99, 102, 241, 0.4);
      transition: var(--transition);
    }

    .profile-img-overlay {
      position: absolute;
      bottom: 5px;
      right: 5px;
      background: var(--accent-primary);
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition);
    }

    .profile-img-overlay:hover {
      background: var(--accent-secondary);
      transform: scale(1.1);
    }

    .profile-header h3 {
      font-weight: 700;
      color: var(--text-primary);
      margin-bottom: 8px;
      font-size: 1.8rem;
    }

    .profile-header p {
      color: var(--text-muted);
      font-size: 1.1rem;
    }

    /* Form Elements */
    .form-label {
      color: var(--text-secondary);
      font-weight: 500;
      margin-bottom: 8px;
      font-size: 0.95rem;
    }

    .form-control, .form-select {
      background: var(--bg-tertiary);
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: var(--text-primary);
      border-radius: var(--border-radius);
      padding: 12px 16px;
      transition: var(--transition);
    }

    .form-control:focus, .form-select:focus {
      background: var(--bg-tertiary);
      border-color: var(--accent-primary);
      color: var(--text-primary);
      box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
    }

    .form-control::placeholder {
      color: var(--text-muted);
    }

    /* Checkboxes and Radio buttons */
    .form-check-input {
      background-color: var(--bg-tertiary);
      border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .form-check-input:checked {
      background-color: var(--accent-primary);
      border-color: var(--accent-primary);
    }

    .form-check-label {
      color: var(--text-secondary);
    }

    /* Checkbox container */
    .checkbox-container {
      background: var(--bg-tertiary);
      border-radius: var(--border-radius);
      padding: 20px;
      border: 1px solid rgba(255, 255, 255, 0.1);
      max-height: 200px;
      overflow-y: auto;
    }

    .checkbox-container::-webkit-scrollbar {
      width: 8px;
    }

    .checkbox-container::-webkit-scrollbar-track {
      background: var(--bg-secondary);
      border-radius: 4px;
    }

    .checkbox-container::-webkit-scrollbar-thumb {
      background: var(--accent-primary);
      border-radius: 4px;
    }

    .checkbox-container::-webkit-scrollbar-thumb:hover {
      background: var(--accent-secondary);
    }

    /* Section titles */
    .section-title {
      font-weight: 600;
      color: var(--text-primary);
      margin: 30px 0 15px;
      padding-bottom: 10px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      font-size: 1.2rem;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .section-title i {
      color: var(--accent-primary);
    }

    /* Buttons */
    .btn-primary {
      background: linear-gradient(135deg, var(--accent-primary), var(--accent-secondary));
      border: none;
      border-radius: var(--border-radius);
      padding: 14px 40px;
      font-weight: 600;
      transition: var(--transition);
      box-shadow: 0 4px 15px rgba(99, 102, 241, 0.3);
    }

    .btn-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(99, 102, 241, 0.4);
      background: linear-gradient(135deg, var(--accent-secondary), var(--accent-primary));
    }

    /* Alerts */
    .alert {
      border-radius: var(--border-radius);
      border: none;
      padding: 16px;
      margin-bottom: 24px;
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

    /* Responsive adjustments */
    @media (max-width: 768px) {
      .profile-card {
        padding: 25px;
        margin: 20px auto;
      }
      
      .profile-img {
        width: 100px;
        height: 100px;
      }
      
      .navbar-custom {
        padding: 0.8rem 1rem;
      }
    }
  </style>
</head>
<body>
<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">
      <i class="fas fa-scale-balanced"></i> MyCourtConnect
    </a>
    <a href="lawyer_dashboard.php" class="btn btn-back">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>
</nav>

<!-- Profile Card -->
<div class="profile-card">
  <div class="profile-header">
    <div class="profile-img-container">
      <?php if(!empty($profile['profile_image'])): ?>
        <img src="uploads/<?= htmlspecialchars($profile['profile_image']) ?>" class="profile-img">
      <?php else: ?>
        <img src="https://ui-avatars.com/api/?name=<?= urlencode($profile['full_name'] ?? 'Lawyer') ?>&background=6366f1&color=fff" class="profile-img">
      <?php endif; ?>
      <label for="profile-image-upload" class="profile-img-overlay">
        <i class="fas fa-camera"></i>
      </label>
    </div>
    <h3><?= htmlspecialchars($profile['full_name'] ?? 'Lawyer') ?></h3>
    <p class="text-muted">Edit Your Professional Profile</p>
  </div>

  <?php if ($msg): ?>
    <div class="alert alert-success">
      <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>
  
  <?php if ($error): ?>
    <div class="alert alert-danger">
      <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" autocomplete="off">
    <input type="file" name="profile_image" id="profile-image-upload" class="d-none" accept="image/*">
    
    <div class="row">
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-user me-2"></i> Full Name</label>
        <input type="text" name="full_name" class="form-control" required value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-venus-mars me-2"></i> Gender</label>
        <select name="gender" class="form-select" required>
          <option value="">Select Gender</option>
          <option value="Male" <?= ($profile['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
          <option value="Female" <?= ($profile['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
          <option value="Other" <?= ($profile['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
        </select>
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-id-card me-2"></i> NIC</label>
        <input type="text" name="nic" class="form-control" required value="<?= htmlspecialchars($profile['nic'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-birthday-cake me-2"></i> Date of Birth</label>
        <input type="date" name="dob" class="form-control" required value="<?= htmlspecialchars($profile['dob'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-phone me-2"></i> Phone</label>
        <input type="text" name="phone" class="form-control" required value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-envelope me-2"></i> Email</label>
        <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($profile['email'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-gavel me-2"></i> Bar Membership No</label>
        <input type="text" name="bar_membership_no" class="form-control" required value="<?= htmlspecialchars($profile['bar_membership_no'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-calendar-alt me-2"></i> Year of Admission</label>
        <input type="number" name="admission_year" class="form-control" min="1900" max="<?= date('Y') ?>" required value="<?= htmlspecialchars($profile['admission_year'] ?? '') ?>">
      </div>
      <div class="col-md-6 mb-4">
        <label class="form-label"><i class="fas fa-briefcase me-2"></i> Practice Type</label>
        <input type="text" name="practice_type" class="form-control" required value="<?= htmlspecialchars($profile['practice_type'] ?? '') ?>">
      </div>
    </div>

    <div class="section-title">
      <i class="fas fa-landmark"></i> Primary Courts
    </div>
    
    <div class="checkbox-container mb-4">
      <div class="row">
        <?php
        $courts = ["Supreme Court","Court of Appeal","High Court","District Court","Magistrate's Court","Labour Tribunal","Industrial Court","Commercial High Court"];
        $selectedCourts = explode(',', $profile['primary_courts'] ?? '');
        
        foreach ($courts as $c) {
          $checked = in_array($c, $selectedCourts) ? 'checked' : '';
          echo '
          <div class="col-md-6 col-lg-4 mb-2">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="primary_courts[]" value="'.htmlspecialchars($c).'" '.$checked.'>
              <label class="form-check-label">'.htmlspecialchars($c).'</label>
            </div>
          </div>';
        }
        ?>
      </div>
    </div>
    
    <div class="mb-4">
      <label class="form-label">Other Court (if not listed)</label>
      <input type="text" name="other_court" class="form-control" placeholder="Specify other court">
    </div>

    <div class="section-title">
      <i class="fas fa-map-marker-alt"></i> Geographical Jurisdictions
    </div>
    
    <div class="checkbox-container mb-4">
      <div class="row">
        <?php
        $districts = ["Colombo","Gampaha","Kalutara","Kandy","Matale","Nuwara Eliya","Galle","Matara","Hambantota","Jaffna","Kilinochchi","Mannar","Vavuniya","Mullaitivu","Batticaloa","Ampara","Trincomalee","Kurunegala","Puttalam","Anuradhapura","Polonnaruwa","Badulla","Monaragala","Ratnapura","Kegalle"];
        $selectedDistricts = explode(',', $profile['geographical_jurisdictions'] ?? '');
        
        foreach ($districts as $d) {
          $checked = in_array($d, $selectedDistricts) ? 'checked' : '';
          echo '
          <div class="col-md-6 col-lg-4 mb-2">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="jurisdictions[]" value="'.htmlspecialchars($d).'" '.$checked.'>
              <label class="form-check-label">'.htmlspecialchars($d).'</label>
            </div>
          </div>';
        }
        ?>
      </div>
    </div>

    <div class="text-center mt-5">
      <button type="submit" class="btn btn-primary btn-lg">
        <i class="fas fa-save me-2"></i> Update Profile
      </button>
    </div>
  </form>
</div>

<script>
  // Preview profile image when selected
  document.getElementById('profile-image-upload').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
      const reader = new FileReader();
      reader.onload = function(e) {
        document.querySelector('.profile-img').src = e.target.result;
      }
      reader.readAsDataURL(e.target.files[0]);
    }
  });

  // Click on overlay to trigger file input
  document.querySelector('.profile-img-overlay').addEventListener('click', function() {
    document.getElementById('profile-image-upload').click();
  });
</script>
</body>
</html>