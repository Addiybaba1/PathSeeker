<?php
session_start();

// Set headers to prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    switch ($_SESSION['role']) {
        case 'student':
            header("Location: Student/student_dashboard.php");
            break;
        case 'graduate':
            header("Location: Graduate/graduate_dashboard.php");
            break;
        case 'professional':
            header("Location: Professional/professional_dashboard.php");
            break;
    }
    exit();
}

// Check if password reset session exists and is verified
if (!isset($_SESSION['password_reset']) || !isset($_SESSION['password_reset']['verified'])) {
    header("Location: forgot-password.php");
    exit();
}

$title = "Reset Password - PathSeeker | Discover What Fits You Best";
include 'Authheader.php';
include 'config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    } elseif (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    } elseif (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (empty($confirm_password)) {
        $errors[] = "Please confirm your password";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (empty($errors)) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            
            // Hash the new password
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            
            // Update password in database
            $stmt = $pdo->prepare("UPDATE Users SET password_hash = ? WHERE user_id = ?");
            $stmt->execute([$passwordHash, $_SESSION['password_reset']['user_id']]);
            
            // Clear the password reset session
            unset($_SESSION['password_reset']);
            
            $success = true;
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            $errors[] = "Unexpected error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        .illustration-section {
            flex: 1;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            margin-bottom: 3rem;
            justify-content: center;
        }
        
        .logo-icon {
            width: 40px;
            height: 40px;
            background: white;
            color: #4f46e5;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            margin-right: 0.5rem;
        }
        
        .logo-text {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .features {
            margin-top: 2rem;
        }
        
        .feature {
            display: flex;
            margin-bottom: 2rem;
        }
        
        .feature-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1.2rem;
        }
        
        .feature-text h3 {
            margin-bottom: 0.5rem;
        }
        
        .form-section {
            flex: 1;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            max-width: 500px;
            margin: 0 auto;
            width: 100%;
        }
        
        .form-section h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: #1f2937;
        }
        
        .subtitle {
            color: #6b7280;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        
        input[type="password"] {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.2);
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background-color: #4f46e5;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #4338ca;
        }
        
        .btn.pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(79, 70, 229, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(79, 70, 229, 0);
            }
        }
        
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #6b7280;
        }
        
        .login-link a {
            color: #4f46e5;
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            color: #ef4444;
            font-size: 0.875rem;
            margin-top: 0.25rem;
            display: none;
        }
        
        .password-strength {
            height: 5px;
            margin-top: 0.5rem;
            border-radius: 3px;
            background-color: #e5e7eb;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .success-container {
            text-align: center;
            padding: 2rem;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #10b981;
            margin-bottom: 1rem;
        }
        
        .success-message {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            color: #374151;
        }
        
        .password-requirements {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .password-requirements ul {
            list-style-type: none;
            padding-left: 0;
        }
        
        .password-requirements li {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }
        
        .password-requirements li i {
            margin-right: 0.5rem;
            font-size: 0.75rem;
        }
        
        .requirement-met {
            color: #10b981;
        }
        
        .requirement-not-met {
            color: #ef4444;
        }
        
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .illustration-section {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <section class="illustration-section">
            <div class="logo">
                <div class="logo-icon">PS</div>
                <div class="logo-text">PathSeeker</div>
            </div>

            <div class="features">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-road"></i>
                    </div>
                    <div class="feature-text">
                        <h3>Discover Your Path</h3>
                        <p>Find career options tailored to your skills and interests</p>
                    </div>
                </div>

                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-brain"></i>
                    </div>
                    <div class="feature-text">
                        <h3>AI-Powered Quiz</h3>
                        <p>Get personalized recommendations based on your strengths</p>
                    </div>
                </div>

                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="feature-text">
                        <h3>Learning Resources</h3>
                        <p>Access multimedia content and downloadable materials</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="form-section">
            <?php if ($success): ?>
                <div class="success-container">
                    <i class="fas fa-check-circle success-icon"></i>
                    <h1>Password Reset Successfully</h1>
                    <p class="success-message">Your password has been updated successfully. You can now log in with your new password.</p>
                    <a href="login.php" class="btn pulse">Continue to Login</a>
                </div>
            <?php else: ?>
                <h1>Set New Password</h1>
                <p class="subtitle">Create a new password for your account</p>

                <div class="password-requirements">
                    <p><strong>Password Requirements:</strong></p>
                    <ul>
                        <li id="req-length"><i class="fas fa-check requirement-not-met"></i> At least 6 characters</li>
                        <li id="req-uppercase"><i class="fas fa-check requirement-not-met"></i> One uppercase letter</li>
                        <li id="req-lowercase"><i class="fas fa-check requirement-not-met"></i> One lowercase letter</li>
                        <li id="req-number"><i class="fas fa-check requirement-not-met"></i> One number</li>
                        <li id="req-match"><i class="fas fa-check requirement-not-met"></i> Passwords match</li>
                    </ul>
                </div>

                <form id="reset-password-form" method="POST" class="space-y-4" novalidate>
                    <div class="form-group">
                        <label for="password">New Password</label>
                        <div class="input-with-icon">
                            <div class="input-icon">
                                <i class="fas fa-lock"></i>
                            </div>
                            <input type="password" name="password" id="password" placeholder="Enter new password" required>
                        </div>
                        <div class="password-strength">
                            <div class="password-strength-bar" id="password-strength-bar"></div>
                        </div>
                        <div class="error-message" id="password-error"></div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-with-icon">
                            <div class="input-icon">
                                <i class="fas fa-lock"></i>
                            </div>
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm new password" required>
                        </div>
                        <div class="error-message" id="confirm-password-error"></div>
                    </div>

                    <button type="submit" class="btn pulse">Reset Password</button>
                </form>
            <?php endif; ?>

            <div class="login-link">
                <a href="login.php">Back to Login</a>
            </div>
        </section>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "timeOut": "5000",
                "extendedTimeOut": "2000"
            };

            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    toastr.error("<?php echo $error; ?>");
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!$success): ?>
                const form = document.getElementById('reset-password-form');
                const passwordInput = document.getElementById('password');
                const confirmPasswordInput = document.getElementById('confirm_password');
                
                // Password requirement elements
                const reqLength = document.getElementById('req-length');
                const reqUppercase = document.getElementById('req-uppercase');
                const reqLowercase = document.getElementById('req-lowercase');
                const reqNumber = document.getElementById('req-number');
                const reqMatch = document.getElementById('req-match');
                
                passwordInput.addEventListener('input', function() {
                    validatePassword();
                    updatePasswordStrength(this.value);
                    updatePasswordRequirements(this.value, confirmPasswordInput.value);
                });
                
                confirmPasswordInput.addEventListener('input', function() {
                    validateConfirmPassword();
                    updatePasswordRequirements(passwordInput.value, this.value);
                });
                
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    let isValid = true;
                    if (!validatePassword()) isValid = false;
                    if (!validateConfirmPassword()) isValid = false;
                    
                    if (isValid) {
                        const submitBtn = form.querySelector('button[type="submit"]');
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resetting...';
                        submitBtn.disabled = true;
                        this.submit();
                    }
                });
                
                function validatePassword() {
                    const errorElement = document.getElementById('password-error');
                    
                    if (passwordInput.value === '') {
                        showError(errorElement, 'Password is required');
                        return false;
                    }
                    
                    if (passwordInput.value.length < 6) {
                        showError(errorElement, 'Password must be at least 6 characters');
                        return false;
                    }
                    
                    if (!/[A-Z]/.test(passwordInput.value)) {
                        showError(errorElement, 'Password must contain at least one uppercase letter');
                        return false;
                    }
                    
                    if (!/[a-z]/.test(passwordInput.value)) {
                        showError(errorElement, 'Password must contain at least one lowercase letter');
                        return false;
                    }
                    
                    if (!/[0-9]/.test(passwordInput.value)) {
                        showError(errorElement, 'Password must contain at least one number');
                        return false;
                    }
                    
                    hideError(errorElement);
                    return true;
                }
                
                function validateConfirmPassword() {
                    const errorElement = document.getElementById('confirm-password-error');
                    
                    if (confirmPasswordInput.value === '') {
                        showError(errorElement, 'Please confirm your password');
                        return false;
                    }
                    
                    if (confirmPasswordInput.value !== passwordInput.value) {
                        showError(errorElement, 'Passwords do not match');
                        return false;
                    }
                    
                    hideError(errorElement);
                    return true;
                }
                
                function updatePasswordStrength(password) {
                    const strengthBar = document.getElementById('password-strength-bar');
                    let strength = 0;
                    
                    if (password.length >= 6) strength += 25;
                    if (/[A-Z]/.test(password)) strength += 25;
                    if (/[a-z]/.test(password)) strength += 25;
                    if (/[0-9]/.test(password)) strength += 25;
                    
                    strengthBar.style.width = strength + '%';
                    
                    if (strength < 50) {
                        strengthBar.style.backgroundColor = '#ef4444'; // Red
                    } else if (strength < 75) {
                        strengthBar.style.backgroundColor = '#f59e0b'; // Amber
                    } else {
                        strengthBar.style.backgroundColor = '#10b981'; // Green
                    }
                }
                
                function updatePasswordRequirements(password, confirmPassword) {
                    // Update requirement indicators
                    updateRequirement(reqLength, password.length >= 6);
                    updateRequirement(reqUppercase, /[A-Z]/.test(password));
                    updateRequirement(reqLowercase, /[a-z]/.test(password));
                    updateRequirement(reqNumber, /[0-9]/.test(password));
                    updateRequirement(reqMatch, password === confirmPassword && password !== '');
                }
                
                function updateRequirement(element, condition) {
                    const icon = element.querySelector('i');
                    if (condition) {
                        icon.className = 'fas fa-check requirement-met';
                    } else {
                        icon.className = 'fas fa-check requirement-not-met';
                    }
                }
            <?php endif; ?>
            
            function showError(element, message) {
                element.textContent = message;
                element.style.display = 'block';
            }
            
            function hideError(element) {
                element.textContent = '';
                element.style.display = 'none';
            }
        });
    </script>
</body>
</html>