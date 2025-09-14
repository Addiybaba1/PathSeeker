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

// Check if password reset session exists
if (!isset($_SESSION['password_reset'])) {
    header("Location: forgot-password.php");
    exit();
}

$title = "Verify OTP - PathSeeker | Discover What Fits You Best";
include 'Authheader.php';
include 'config.php';

$errors = [];
$otp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    if (empty($otp)) {
        $errors[] = "OTP is required";
    } elseif (!preg_match('/^[0-9]{6}$/', $otp)) {
        $errors[] = "OTP must be a 6-digit number";
    }

    if (empty($errors)) {
        // Check if OTP matches and is not expired
        $reset_data = $_SESSION['password_reset'];
        
        if ($reset_data['otp'] == $otp) {
            // Check if OTP is expired
            $current_time = date('Y-m-d H:i:s');
            if ($current_time > $reset_data['otp_expiry']) {
                $errors[] = "OTP has expired. Please request a new one.";
                unset($_SESSION['password_reset']);
            } else {
                // OTP is valid, redirect to reset password page
                $_SESSION['password_reset']['verified'] = true;
                header("Location: reset-password.php");
                exit();
            }
        } else {
            $errors[] = "Invalid OTP. Please try again.";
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
        
        input[type="text"] {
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
        
        .otp-timer {
            text-align: center;
            margin: 1rem 0;
            color: #6b7280;
        }
        
        .timer {
            font-weight: bold;
            color: #4f46e5;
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
            <h1>Verify OTP</h1>
            <p class="subtitle">Enter the 6-digit code sent to your email</p>
            
            <div class="otp-timer">
                OTP expires in: <span class="timer" id="timer">15:00</span>
            </div>

            <form id="verify-otp-form" method="POST" class="space-y-4" novalidate>
                <div class="form-group">
                    <label for="otp">Enter OTP</label>
                    <div class="input-with-icon">
                        <div class="input-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <input type="text" name="otp" id="otp" placeholder="Enter 6-digit OTP" value="<?php echo htmlspecialchars($otp); ?>" required pattern="[0-9]{6}" maxlength="6">
                    </div>
                    <div class="error-message" id="otp-error"></div>
                </div>

                <button type="submit" class="btn pulse">Verify OTP</button>
            </form>

            <div class="login-link">
                <a href="forgot-password.php">Resend OTP</a> | <a href="login.php">Back to Login</a>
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

            // OTP expiration timer
            let timeLeft = 15 * 60; // 15 minutes in seconds
            const timerElement = document.getElementById('timer');
            
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft > 0) {
                    timeLeft--;
                    setTimeout(updateTimer, 1000);
                } else {
                    timerElement.style.color = '#ef4444';
                    timerElement.textContent = 'Expired!';
                    toastr.error('OTP has expired. Please request a new one.');
                }
            }
            
            updateTimer();

            const form = document.getElementById('verify-otp-form');
            const otpInput = document.getElementById('otp');
            
            otpInput.addEventListener('input', function() {
                validateOTP();
            });
            
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                if (validateOTP()) {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
                    submitBtn.disabled = true;
                    this.submit();
                }
            });
            
            function validateOTP() {
                const errorElement = document.getElementById('otp-error');
                const otpPattern = /^[0-9]{6}$/;
                
                if (otpInput.value.trim() === '') {
                    showError(errorElement, 'OTP is required');
                    return false;
                }
                
                if (!otpPattern.test(otpInput.value)) {
                    showError(errorElement, 'Please enter a valid 6-digit OTP');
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