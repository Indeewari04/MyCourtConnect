<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login Debug - MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="fas fa-bug"></i> Student Login Debug Tool</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <strong>Instructions:</strong><br>
                            1. First check if students exist in the database<br>
                            2. Test authentication with a student account<br>
                            3. If authentication works but redirect fails, check student_dashboard.php
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h5><i class="fas fa-users"></i> Debug Tools</h5>
                                <div class="d-grid gap-2">
                                    <a href="test_student_auth.php" class="btn btn-outline-primary" target="_blank">
                                        <i class="fas fa-database"></i> Check Student Database
                                    </a>
                                    <a href="debug_student.php" class="btn btn-outline-info" target="_blank">
                                        <i class="fas fa-user-graduate"></i> Debug Student Session
                                    </a>
                                    <a href="student_dashboard.php" class="btn btn-outline-success" target="_blank">
                                        <i class="fas fa-tachometer-alt"></i> Direct Dashboard Access
                                    </a>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h5><i class="fas fa-sign-in-alt"></i> Test Login</h5>
                                <p class="text-muted">Use this form to test student login:</p>
                                
                                <form method="POST" action="login.php">
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="student@example.com" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="Enter student password" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-sign-in-alt"></i> Test Student Login
                                    </button>
                                </form>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h5><i class="fas fa-tools"></i> Common Issues & Solutions</h5>
                        <div class="accordion" id="troubleshootAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#issue1">
                                        Issue 1: White/Blank Screen After Login
                                    </button>
                                </h2>
                                <div id="issue1" class="accordion-collapse collapse" data-bs-parent="#troubleshootAccordion">
                                    <div class="accordion-body">
                                        <strong>Possible causes:</strong>
                                        <ul>
                                            <li>Student record missing in 'students' table</li>
                                            <li>PHP fatal error in student_dashboard.php</li>
                                            <li>Database connection issues</li>
                                        </ul>
                                        <strong>Solution:</strong> Run the "Check Student Database" tool above.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#issue2">
                                        Issue 2: Authentication Fails
                                    </button>
                                </h2>
                                <div id="issue2" class="accordion-collapse collapse" data-bs-parent="#troubleshootAccordion">
                                    <div class="accordion-body">
                                        <strong>Possible causes:</strong>
                                        <ul>
                                            <li>Wrong email/password combination</li>
                                            <li>Student account doesn't exist</li>
                                            <li>Database connection error</li>
                                        </ul>
                                        <strong>Solution:</strong> Check if the student account exists in the database.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#issue3">
                                        Issue 3: Login Works But No Redirect
                                    </button>
                                </h2>
                                <div id="issue3" class="accordion-collapse collapse" data-bs-parent="#troubleshootAccordion">
                                    <div class="accordion-body">
                                        <strong>Possible causes:</strong>
                                        <ul>
                                            <li>Headers already sent before redirect</li>
                                            <li>Error in the redirect logic</li>
                                            <li>Session not properly set</li>
                                        </ul>
                                        <strong>Solution:</strong> Check PHP error logs and use "Debug Student Session" tool.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <h5><i class="fas fa-file-alt"></i> Error Logs</h5>
                            <p class="text-muted">Check your PHP error logs or XAMPP logs for detailed error information.</p>
                            <div class="alert alert-warning">
                                <strong>Tip:</strong> If you see a white screen, look for PHP errors in:
                                <code>C:\xampp\apache\logs\error.log</code> (Windows)
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fas fa-home"></i> Back to Home
                            </a>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Regular Login Page
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>