<?php

session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    switch ($_SESSION['role']) {
        case 'student':
            header("Location: Student/student_dashboard.php");
            break;
        case 'graduate':
            header("Location: Graduate/dashboard.php");
            break;
        case 'professional':
            header("Location: Professional/professional_dashboard.php");
            break;
        case 'admin':
            header("Location: Admin/dashboard.php");
            break;
    }
    exit();
}


$title = "Login - PathSeeker | Discover What Fits You Best";
include 'Authheader.php';
include 'config.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid Email is required";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    }

    if (empty($errors)) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);

            $stmt = $pdo->prepare("SELECT user_id, full_name, email, password_hash, role FROM Users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() === 1) {
                $user = $stmt->fetch();

                if (password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = strtolower($user['role']);
                    $_SESSION['user_type'] = strtolower($user['role']);
                    $_SESSION['logged_in'] = true;
                    // Redirect based on role
                    switch ($_SESSION['role']) {
                        case 'student':
                            header("Location: Student/dashboard.php");
                            break;
                        case 'graduate':
                            header("Location: Graduate/dashboard.php");
                            break;
                        case 'professional':
                            header("Location: Professional/dashboard.php");
                            break;
                        case 'admin':
                            header("Location: Admin/dashboard.php");
                            break;
                    }
                    exit();
                } else {
                    $errors[] = "Invalid email or password";
                }
            } else {
                $errors[] = "Invalid email or password";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            $errors[] = "Unexpected error: " . $e->getMessage();
        }
    }
}
?>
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
        <h1>Welcome Back</h1>
        <p class="subtitle">Sign in to continue your career discovery journey</p>

        <form id="login-form" method="POST" class="space-y-4" novalidate>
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

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-with-icon">
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" name="password" id="password" placeholder="Enter your password" required>
                </div>
                <div class="error-message" id="password-error"></div>
            </div>

            <div class="remember-forgot">
                <a href="forgot-password.php" class="forgot-password">Forgot Password?</a>
            </div>

            <button type="submit" class="btn pulse">Sign In</button>
        </form>

        <div class="login-link">
            Don't have an account? <a href="CreateAccount.php">Create account</a>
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

        const form = document.getElementById('login-form');

        document.getElementById('email').addEventListener('input', function() {
            validateEmail();
        });

        document.getElementById('password').addEventListener('input', function() {
            validatePassword();
        });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            let isValid = true;
            if (!validateEmail()) isValid = false;
            if (!validatePassword()) isValid = false;

            if (isValid) {
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
                submitBtn.disabled = true;
                this.submit();
            }
        });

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

        function validatePassword() {
            const password = document.getElementById('password');
            const errorElement = document.getElementById('password-error');

            if (password.value === '') {
                showError(errorElement, 'Password is required');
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

    if (window.history && window.history.pushState) {
        window.history.pushState(null, null, window.location.href);
        window.onpopstate = function() {
            window.location.replace("../login.php");
        };
    }


    if (window.history && window.history.pushState) {
        window.history.pushState(null, null, window.location.href);
        window.onpopstate = function() {
            <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true): ?>
                window.location.replace("<?php echo $_SESSION['role']; ?>/<?php echo $_SESSION['role']; ?>_dashboard.php");
            <?php else: ?>
                window.location.replace("login.php");
            <?php endif; ?>
        };
    }
</script>
</body>

</html>