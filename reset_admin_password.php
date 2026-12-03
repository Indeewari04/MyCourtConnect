<?php
session_start();
require_once __DIR__ . "/classes/Database.php";

// Allow access only if not in production or from localhost
$allowed = false;
if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['REMOTE_ADDR'] === '127.0.0.1') {
    $allowed = true;
}

if (!$allowed) {
    die("Access denied. This script can only run on localhost.");
}

$db = new Database();
$conn = $db->getConnection();

$message = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    if (!empty($email) && !empty($new_password)) {
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update the password in the database
        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $success = "Password updated successfully for $email";
            } else {
                $message = "No admin found with that email address.";
            }
        } else {
            $message = "Error updating password: " . $conn->error;
        }
        $stmt->close();
    } else {
        $message = "Please provide both email and new password.";
    }
}

// Get all admin emails
$admin_emails = [];
$result = $conn->query("SELECT email FROM admins");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $admin_emails[] = $row['email'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            padding: 20px;
            font-family: 'Segoe UI', sans-serif;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #dc3545;
            margin-bottom: 20px;
        }
        .alert {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Admin Password</h2>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <div class="alert alert-warning">
            <strong>Warning:</strong> This tool should only be used for development purposes.
        </div>
        
        <form method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Admin Email</label>
                <select class="form-select" id="email" name="email" required>
                    <option value="">Select an admin email</option>
                    <?php foreach ($admin_emails as $email): ?>
                        <option value="<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-3">
                <label for="new_password" class="form-label">New Password</label>
                <input type="password" class="form-control" id="new_password" name="new_password" required>
            </div>
            
            <button type="submit" class="btn btn-danger">Reset Password</button>
            <a href="login.php" class="btn btn-secondary">Back to Login</a>
        </form>
        
        <div class="mt-4">
            <h5>Default Admin Account:</h5>
            <p><strong>Email:</strong> mycourtconnect@gmail.com<br>
            <strong>Password:</strong> admin123 (after reset)</p>
        </div>
    </div>
</body>
</html>