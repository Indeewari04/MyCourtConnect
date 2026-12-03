<?php
// filepath: c:\xampp\htdocs\MyCourtConnect\edit_client_profile.php
session_start();
require_once __DIR__ . '/classes/DatabasePDO.php';
require_once __DIR__ . '/classes/Client.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];

// DB connection
$db = new DatabasePDO();
$conn = $db->getConnection();

// Instantiate Client object
$client = new Client($conn, $userId);

// Initialize messages
$msg = '';
$error = '';

// Handle POST form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'phone'     => trim($_POST['phone'] ?? ''),
        'city'      => trim($_POST['city'] ?? ''),
        'address'   => trim($_POST['address'] ?? ''),
        'gender'    => $_POST['gender'] ?? ''
    ];

    $result = $client->updateProfile($data);

    if ($result['success']) {
        $msg = $result['message'];
    } else {
        $error = $result['message'];
    }
}

// Fetch latest client data
$user = $client->getProfile();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Edit Profile - MyCourtConnect</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <style>
        :root {
            --primary: #6c5ce7;
            --primary-gradient: linear-gradient(135deg, #6c5ce7 0%, #8a3ffc 100%);
            --secondary: #a29bfe;
            --success: #00b894;
            --danger: #ff7675;
            --warning: #fdcb6e;
            --info: #74b9ff;
            --dark-bg: #121826;
            --dark-card: #1a2035;
            --dark-border: #2a3047;
            --text-primary: #f8f9fa;
            --text-secondary: #adb5bd;
            --border-radius: 12px;
            --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--dark-bg);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navigation */
        .navbar {
            background: var(--dark-card);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            padding: 16px 0;
            border-bottom: 1px solid var(--dark-border);
        }

        .navbar-brand {
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(108, 92, 231, 0.4);
        }

        /* Main Content */
        .container-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: var(--dark-bg);
        }

        /* Form Container */
        .form-container {
            background: var(--dark-card);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 40px;
            width: 100%;
            max-width: 520px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--dark-border);
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .form-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .form-header h1 {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 2rem;
            margin-bottom: 8px;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .form-header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            display: block;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid var(--dark-border);
            padding: 12px 16px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--dark-bg);
            color: var(--text-primary);
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.2);
            outline: none;
            background: var(--dark-bg);
            color: var(--text-primary);
        }

        .form-control::placeholder {
            color: var(--text-secondary);
            opacity: 0.7;
        }

        /* Buttons */
        .btn {
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 600;
            font-size: 1rem;
            transition: var(--transition);
            border: none;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(108, 92, 231, 0.4);
        }

        .btn-outline-secondary {
            border: 1px solid var(--dark-border);
            color: var(--text-secondary);
            background: transparent;
        }

        .btn-outline-secondary:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--primary);
            color: var(--text-primary);
        }

        /* Alerts */
        .alert {
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
            border: none;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
        }

        .alert-success {
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Footer */
        footer {
            background: var(--dark-card);
            border-top: 1px solid var(--dark-border);
            padding: 24px 0;
            text-align: center;
            color: var(--text-secondary);
        }

        /* Responsive */
        @media (max-width: 576px) {
            .form-container {
                padding: 24px;
                margin: 20px;
            }

            .form-header h1 {
                font-size: 1.5rem;
            }

            .navbar-brand {
                font-size: 1.2rem;
            }

            .user-info {
                flex-direction: column;
                gap: 8px;
                text-align: center;
            }
        }

        /* Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-container {
            animation: fadeIn 0.5s ease-out;
        }

        /* Required field indicator */
        .required::after {
            content: '*';
            color: var(--danger);
            margin-left: 4px;
        }
        
        /* Custom form elements */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus, 
        input:-webkit-autofill:active {
            -webkit-text-fill-color: var(--text-primary);
            -webkit-box-shadow: 0 0 0px 1000px var(--dark-bg) inset;
            transition: background-color 5000s ease-in-out 0s;
        }
        
        /* Glow effect for focus */
        .form-control:focus, .form-select:focus {
            box-shadow: 0 0 0 3px rgba(108, 92, 231, 0.2), 0 0 15px rgba(108, 92, 231, 0.1);
        }
        
        /* Back button styling */
        .btn-back {
            transition: all 0.3s ease;
        }
        
        .btn-back:hover {
            transform: translateX(-3px);
        }
        
        /* White text for Welcome back only */
        .welcome-text-white {
            color: #ffffff !important;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-scale-balanced"></i>MyCourtConnect
            </a>
            
            <div class="user-info ms-auto">
                <div class="d-flex align-items-center gap-3">
                    <div class="user-avatar">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div class="welcome-text-white small">Welcome back</div>
                        <div class="fw-semibold"><?= htmlspecialchars($user['full_name']) ?></div>
                    </div>
                </div>
                
                <a href="client_dashboard.php" class="btn btn-outline-secondary btn-sm ms-3 btn-back">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-main">
        <div class="form-container">
            <div class="form-header">
                <h1><i class="fas fa-user-edit me-2"></i>Edit Profile</h1>
                <p>Update your personal information</p>
            </div>

            <?php if ($msg): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($msg) ?>
                </div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <div class="form-group">
                    <label for="full_name" class="form-label required">Full Name</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required 
                           value="<?= htmlspecialchars($user['full_name']) ?>" 
                           placeholder="Enter your full name">
                </div>

                <div class="form-group">
                    <label for="email" class="form-label required">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required 
                           value="<?= htmlspecialchars($user['email']) ?>" 
                           placeholder="Enter your email address">
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="tel" class="form-control" id="phone" name="phone" 
                           value="<?= htmlspecialchars($user['phone']) ?>" 
                           placeholder="Enter your phone number">
                </div>

                <div class="form-group">
                    <label for="city" class="form-label">City</label>
                    <input type="text" class="form-control" id="city" name="city" 
                           value="<?= htmlspecialchars($user['city']) ?>" 
                           placeholder="Enter your city">
                </div>

                <div class="form-group">
                    <label for="address" class="form-label">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3" 
                              placeholder="Enter your full address"><?= htmlspecialchars($user['address']) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="gender" class="form-label required">Gender</label>
                    <select class="form-select" id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male" <?= $user['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $user['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                        <option value="Other" <?= $user['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> MyCourtConnect. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                let valid = true;
                const requiredFields = form.querySelectorAll('[required]');
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        valid = false;
                        field.classList.add('is-invalid');
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    // Show error message
                    if (!document.querySelector('.alert-danger')) {
                        const alertDiv = document.createElement('div');
                        alertDiv.className = 'alert alert-danger';
                        alertDiv.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Please fill in all required fields';
                        form.prepend(alertDiv);
                        
                        // Scroll to alert
                        alertDiv.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });

            // Remove validation on input
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.classList.remove('is-invalid');
                });
            });
        });
    </script>
</body>
</html>