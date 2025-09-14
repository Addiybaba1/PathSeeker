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
            header("Location: Graduate/graduate_dashboard.php");
            break;
        case 'professional':
            header("Location: Professional/professional_dashboard.php");
            break;
    }
    exit();
}


$title = "Register - PathSeeker | Discover What Fits You Best";
include 'Authheader.php';
include 'config.php';

$errors = [];
$success = false;
$fullname = $email = $userType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $userType = $_POST['user-type'] ?? '';

    if (empty($fullname)) {
        $errors[] = "Full Name is required";
    } elseif (strlen($fullname) < 2) {
        $errors[] = "Full Name must be at least 2 characters";
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $fullname)) {
        $errors[] = "Full Name can only contain letters and spaces";
    }

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid Email is required";
    }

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

    if (empty($userType)) {
        $errors[] = "Please select a user type";
    }

    if (empty($errors)) {
        try {
            $pdo = new PDO($dsn, $user, $pass, $options);

            $stmt = $pdo->prepare("SELECT user_id FROM Users WHERE email = ?");
            $stmt->execute([$email]);

            if ($stmt->rowCount() > 0) {
                $errors[] = "Email is already registered";
            } else {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO Users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)");

                if ($stmt->execute([$fullname, $email, $passwordHash, ucfirst($userType)])) {
                    $success = true;

                    $fullname = $email = $userType = '';
                } else {
                    $errors[] = "Failed to create account. Please try again.";
                }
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
        <h1>Create Your Account</h1>
        <p class="subtitle">Join PathSeeker to discover career paths that fit you best</p>

        <form id="registration-form" method="POST" class="space-y-4" novalidate>
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <div class="input-with-icon">
                    <div class="input-icon">
                        <i class="fa fa-user"></i>
                    </div>
                    <input type="text" name="fullname" id="fullname" placeholder="Enter full name" value="<?php echo htmlspecialchars($fullname); ?>" required>
                </div>
                <div class="error-message" id="fullname-error"></div>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <div class="input-with-icon">
                    <div class="input-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <input type="email" name="email" id="email" placeholder="Enter email" value="<?php echo htmlspecialchars($email); ?>" required>
                </div>
                <div class="error-message" id="email-error"></div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-with-icon">
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <input type="password" name="password" id="password" placeholder="Create password" required>
                </div>
                <div class="password-strength">
                    <div class="password-strength-bar" id="password-strength-bar"></div>
                </div>
                <div class="error-message" id="password-error"></div>
            </div>

            <div class="form-group">
                <label>I am a:</label>
                <div class="user-type-selector">
                    <div class="user-type <?php echo $userType === 'student' ? 'selected' : ''; ?>" data-value="student">
                        <i class="fas fa-user-graduate"></i>
                        <h3>Student</h3>
                        <p>Exploring career options</p>
                    </div>
                    <div class="user-type <?php echo $userType === 'graduate' ? 'selected' : ''; ?>" data-value="graduate">
                        <i class="fas fa-graduation-cap"></i>
                        <h3>Graduate</h3>
                        <p>Starting my career journey</p>
                    </div>
                    <div class="user-type <?php echo $userType === 'professional' ? 'selected' : ''; ?>" data-value="professional">
                        <i class="fas fa-briefcase"></i>
                        <h3>Professional</h3>
                        <p>Looking to advance my career</p>
                    </div>
                </div>
                <input type="hidden" id="user-type" name="user-type" value="<?php echo htmlspecialchars($userType); ?>" required>
                <div class="error-message" id="user-type-error"></div>
            </div>

            <button type="submit" class="btn pulse">Create Account</button>
        </form>

        <div class="login-link">
            Already have an account? <a href="login.php">Log in</a>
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
            toastr.success("Account created successfully!");
            window.location.href = "Login.php";
        <?php endif; ?>

        const userTypes = document.querySelectorAll('.user-type');
        const userTypeInput = document.getElementById('user-type');

        userTypes.forEach(type => {
            type.addEventListener('click', function() {
                userTypes.forEach(t => t.classList.remove('selected'));
                this.classList.add('selected');
                userTypeInput.value = this.getAttribute('data-value');
                hideError('user-type-error');
            });
        });

        const form = document.getElementById('registration-form');
        const inputs = form.querySelectorAll('input[required]');

        document.getElementById('fullname').addEventListener('input', function() {
            validateFullName();
        });

        document.getElementById('email').addEventListener('input', function() {
            validateEmail();
        });

        document.getElementById('password').addEventListener('input', function() {
            validatePassword();
            updatePasswordStrength(this.value);
        });

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            let isValid = true;

            if (!validateFullName()) isValid = false;
            if (!validateEmail()) isValid = false;
            if (!validatePassword()) isValid = false;
            if (!validateUserType()) isValid = false;

            if (isValid) {
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
                submitBtn.disabled = true;

                this.submit();
            }
        });

        function validateFullName() {
            const fullname = document.getElementById('fullname');
            const errorElement = document.getElementById('fullname-error');

            if (fullname.value.trim() === '') {
                showError(errorElement, 'Full Name is required');
                return false;
            }

            if (fullname.value.trim().length < 2) {
                showError(errorElement, 'Full Name must be at least 2 characters');
                return false;
            }

            if (!/^[a-zA-Z\s]+$/.test(fullname.value)) {
                showError(errorElement, 'Full Name can only contain letters and spaces');
                return false;
            }

            hideError(errorElement);
            return true;
        }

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

            if (password.value.length < 6) {
                showError(errorElement, 'Password must be at least 6 characters');
                return false;
            }

            if (!/[A-Z]/.test(password.value)) {
                showError(errorElement, 'Password must contain at least one uppercase letter');
                return false;
            }

            if (!/[a-z]/.test(password.value)) {
                showError(errorElement, 'Password must contain at least one lowercase letter');
                return false;
            }

            if (!/[0-9]/.test(password.value)) {
                showError(errorElement, 'Password must contain at least one number');
                return false;
            }

            hideError(errorElement);
            return true;
        }

        function validateUserType() {
            const errorElement = document.getElementById('user-type-error');

            if (userTypeInput.value === '') {
                showError(errorElement, 'Please select your user type');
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
                strengthBar.style.backgroundColor = '#ef4444';
            } else if (strength < 75) {
                strengthBar.style.backgroundColor = '#f59e0b';
            } else {
                strengthBar.style.backgroundColor = '#10b981';
            }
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