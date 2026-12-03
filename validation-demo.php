<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Validation Demo - MyCourtConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        .demo-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 0 auto;
        }
        .demo-title {
            background: linear-gradient(135deg, #0066FF 0%, #FF6B35 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-align: center;
            margin-bottom: 2rem;
        }
        .feature-list {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        .feature-list h5 {
            color: #0066FF;
            margin-bottom: 1rem;
        }
        .feature-list li {
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="demo-card">
            <h1 class="demo-title">🎯 Advanced Form Validation Demo</h1>
            
            <div class="feature-list">
                <h5>✨ Validation Features:</h5>
                <ul>
                    <li><strong>Real-time Validation:</strong> Instant feedback as you type</li>
                    <li><strong>Visual Feedback:</strong> Green borders + checkmarks for valid fields</li>
                    <li><strong>Error Indicators:</strong> Red borders + error icons for invalid fields</li>
                    <li><strong>Password Strength:</strong> Dynamic strength indicator</li>
                    <li><strong>Confirmation Matching:</strong> Password confirmation validation</li>
                    <li><strong>Smart Error Messages:</strong> Helpful, specific error messages</li>
                </ul>
            </div>
            
            <h4 class="text-center mb-4">Try the Form Below!</h4>
            
            <form data-validate="true">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" 
                                   data-validate="required|username" 
                                   placeholder="codewithfaraz">
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" 
                                   data-validate="required|email" 
                                   data-realtime="true"
                                   placeholder="random@gmail.com">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input type="password" id="demo-password" class="form-control" 
                                   data-validate="required|password" 
                                   data-strength="true"
                                   data-realtime="true"
                                   placeholder="At least 6 characters">
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" 
                                   data-validate="required|confirmPassword:#demo-password" 
                                   data-realtime="true"
                                   placeholder="Re-enter password">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" 
                                   data-validate="required|phone" 
                                   placeholder="0771234567">
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label class="form-label">NIC Number</label>
                            <input type="text" class="form-control" 
                                   data-validate="required|nic" 
                                   placeholder="123456789V">
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" 
                               data-validate="required|name" 
                               placeholder="John Doe">
                    </div>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        🚀 Submit Form
                    </button>
                </div>
            </form>
            
            <div class="mt-4 text-center">
                <p class="text-muted">
                    <small>Form validation is applied to all registration and login forms in MyCourtConnect</small>
                </p>
                <a href="register.php" class="btn btn-outline-primary me-2">Try Registration Form</a>
                <a href="login.php" class="btn btn-outline-secondary">Try Login Form</a>
            </div>
        </div>
    </div>
    
    <script src="js/form-validation.js"></script>
    <script>
        // Add some demo-specific enhancements
        document.addEventListener('DOMContentLoaded', function() {
            // Show success message on successful form submission
            const form = document.querySelector('form[data-validate="true"]');
            form.addEventListener('submit', function(e) {
                e.preventDefault(); // Prevent actual submission for demo
                
                // Check if form is valid
                const formValidator = window.formValidator || new FormValidator();
                if (formValidator.validateForm(form)) {
                    alert('🎉 Form validation successful! All fields are valid.');
                } else {
                    alert('❌ Please fix the validation errors and try again.');
                }
            });
        });
    </script>
</body>
</html>