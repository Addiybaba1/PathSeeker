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

$title = "Forgot Password - PathSeeker | Discover What Fits You Best";
include 'Authheader.php';
include 'config.php';

$errors = [];
$success = false;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid Email is required";
    }

    if (empty($errors)) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);

            // Check if email exists
            $stmt = $pdo->prepare("SELECT user_id, full_name FROM Users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch();
                
                // Generate OTP (6-digit code)
                $otp = rand(100000, 999999);
                $otp_expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                
                // Store OTP in session
                $_SESSION['password_reset'] = [
                    'user_id' => $user['user_id'],
                    'email' => $email,
                    'otp' => $otp,
                    'otp_expiry' => $otp_expiry
                ];
                
                // Send OTP via email using PHPMailer
                $to = $email;
                $toName = $user['full_name'];
                $subject = "Password Reset OTP - PathSeeker";
                
                $body = '
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset="UTF-8">
                    <title>Password Reset OTP</title>
                    <style>
                        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                        .header { background: linear-gradient(135deg, #4f46e5, #7c3aed); padding: 20px; text-align: center; color: white; }
                        .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
                        .otp-code { font-size: 32px; font-weight: bold; text-align: center; color: #4f46e5; margin: 20px 0; }
                        .footer { text-align: center; margin-top: 30px; color: #666; font-size: 14px; }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h2>PathSeeker</h2>
                        </div>
                        <div class="content">
                            <h3>Password Reset Request</h3>
                            <p>Dear ' . htmlspecialchars($user['full_name']) . ',</p>
                            <p>You have requested to reset your password. Please use the following OTP to verify your identity:</p>
                            <div class="otp-code">' . $otp . '</div>
                            <p>This OTP will expire in 15 minutes for security reasons.</p>
                            <p>If you did not request this password reset, please ignore this email or contact support if you have concerns.</p>
                            <div class="footer">
                                <p>Regards,<br>PathSeeker Team</p>
                                <p><small>This is an automated message, please do not reply to this email.</small></p>
                            </div>
                        </div>
                    </div>
                </body>
                </html>
                ';
                
                // Send email
                if (sendEmail($to, $toName, $subject, $body)) {
                    $success = true;
                } else {
                    $errors[] = "Failed to send OTP email. Please try again later.";
                }
                
            } else {
                // For security reasons, don't reveal if email exists or not
                $success = true; // Show success message even if email doesn't exist
            }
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
        /* Your existing styles */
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
        
        input[type="email"] {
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
        
        .success-message {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            color: #0c4a6e;
        }
        
        .success-icon {
            color: #10b981;
            font-size: 1.5rem;
            margin-right: 0.5rem;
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
            <h1>Reset Your Password</h1>
            <p class="subtitle">Enter your email to receive a verification code</p>

            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle success-icon"></i>
                    <strong>OTP Sent Successfully!</strong><br>
                    We've sent a 6-digit verification code to your email address. Please check your inbox and enter the code below. The code will expire in 15 minutes.
                </div>
                
                <form id="otp-form" method="POST" action="verify-otp.php" class="space-y-4">
                    <div class="form-group">
                        <label for="otp">Enter OTP</label>
                        <div class="input-with-icon">
                            <div class="input-icon">
                                <i class="fas fa-key"></i>
                            </div>
                            <input type="text" name="otp" id="otp" placeholder="Enter 6-digit OTP" required pattern="[0-9]{6}" maxlength="6">
                        </div>
                        <div class="error-message" id="otp-error"></div>
                    </div>

                    <button type="submit" class="btn pulse">Verify OTP</button>
                </form>
            <?php else: ?>
                <form id="forgot-password-form" method="POST" class="space-y-4" novalidate>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-with-icon">
                            <div class="input-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <input type="email" name="email" id="email" placeholder="Enter your email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="error-message" id="email-error"></div>
                    </div>

                    <button type="submit" class="btn pulse">Send OTP</button>
                </form>
            <?php endif; ?>

            <div class="login-link">
                Remember your password? <a href="login.php">Log in</a>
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

        <?php if ($success): ?>
            const otpForm = document.getElementById('otp-form');
            const otpInput = document.getElementById('otp');
            
            otpInput.addEventListener('input', function() {
                validateOTP();
            });
            
            otpForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                if (validateOTP()) {
                    const submitBtn = otpForm.querySelector('button[type="submit"]');
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
                    submitBtn.disabled = true;
                    otpForm.submit();
                }
            });
            
            function validateOTP() {
                const errorElement = document.getElementById('otp-error');
                const otpPattern = /^[0-9]{6}$/;
                
                if (!otpPattern.test(otpInput.value)) {
                    showError(errorElement, 'Please enter a valid 6-digit OTP');
                    return false;
                }
                
                hideError(errorElement);
                return true;
            }
        <?php else: ?>
            const forgotPasswordForm = document.getElementById('forgot-password-form');
            const emailInput = document.getElementById('email');
            
            emailInput.addEventListener('input', function() {
                validateEmail();
            });
            
            forgotPasswordForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                if (validateEmail()) {
                    const submitBtn = forgotPasswordForm.querySelector('button[type="submit"]');
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending OTP...';
                    submitBtn.disabled = true;
                    forgotPasswordForm.submit();
                }
            });
        <?php endif; ?>

        function validateEmail() {
            const email = document.getElementById('email');
            const errorElement = document.getElementById('email-error');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email.value.trim() === '') {
                showError(errorElement, 'Email is required');
                return false;
            }
            
            if (!emailPattern.test(email.value)) {
                showError(errorElement, 'Please enter a valid email address');
                return false;
            }
            
            hideError(errorElement);
            return true;
        }
        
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