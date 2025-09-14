<?php
$title = "Edit Profile - PathSeeker | Discover What Fits You Best";
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

require_once '../config.php';

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Fetch user data from database using PDO
$sql = "SELECT * FROM Users WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Initialize variables
$full_name = $user['full_name'];
$email = $user['email'];
$education = $user['education'];
$skills = $user['skills'];
$interests = $user['interests'];
$work_experience = $user['work_experience'];
$profile_image = $user['profile_image'] ?: 'assets/img/avatars/1.png';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $education = $_POST['education'];
    $skills = $_POST['skills'];
    $interests = $_POST['interests'];
    $work_experience = $_POST['work_experience'];
    
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "uploads/profile_images/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION);
        $filename = "user_" . $user_id . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $filename;
        
        $check = getimagesize($_FILES["profile_image"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
                $profile_image = $target_file;
            }
        }
    }
    
    $resume_path = $user['resume_path'];
    if (!empty($_FILES['resume']['name'])) {
        $target_dir = "uploads/resumes/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES["resume"]["name"], PATHINFO_EXTENSION);
        $filename = "user_" . $user_id . "_resume_" . time() . "." . $file_extension;
        $target_file = $target_dir . $filename;
        
        if (move_uploaded_file($_FILES["resume"]["tmp_name"], $target_file)) {
            $resume_path = $target_file;
        }
    }
    
    $sql = "UPDATE Users SET 
            full_name = :full_name, 
            email = :email, 
            education = :education, 
            skills = :skills, 
            interests = :interests, 
            work_experience = :work_experience, 
            profile_image = :profile_image,
            resume_path = :resume_path,
            updated_at = NOW()
            WHERE user_id = :user_id";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':education' => $education,
            ':skills' => $skills,
            ':interests' => $interests,
            ':work_experience' => $work_experience,
            ':profile_image' => $profile_image,
            ':resume_path' => $resume_path,
            ':user_id' => $user_id
        ]);
        
        $_SESSION['success_message'] = "Profile updated successfully!";
        header("Location: profile.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Error updating profile: " . $e->getMessage();
    }
}


?>

<style>
    .user-profile-header-banner img {
        block-size: 250px;
        inline-size: 100%;
        object-fit: cover
    }

    .user-profile-header {
        margin-block-start: -2rem
    }

    .user-profile-header .user-profile-img {
        border: 5px solid;
        border-color: var(--bs-paper-bg);
        inline-size: 120px
    }

    @media(max-width: 767.98px) {
        .user-profile-header-banner img {
            block-size: 150px
        }

        .user-profile-header .user-profile-img {
            inline-size: 100px
        }
    }
    
    .form-control, .form-select {
        border-radius: 0.375rem;
        padding: 0.75rem 1rem;
    }
    
    .form-label {
        font-weight: 500;
        margin-bottom: 0.5rem;
        color: #566a7f;
    }
    
    .profile-image-container {
        position: relative;
        display: inline-block;
    }
    
    .profile-image-overlay {
        position: absolute;
        bottom: 0;
        right: 0;
        background: rgba(0,0,0,0.5);
        color: white;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        cursor: pointer;
    }
    
    .file-input-hidden {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }
</style>

<div class="container-xxl flex-grow-1 container-p-y">
    <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible" role="alert">
        <?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <h4 class="card-header">Edit Profile</h4>
                <div class="card-body">
                    <form action="edit_profile.php" method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label for="full_name" class="form-label">Full Name</label>
                                <input class="form-control" type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" required>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input class="form-control" type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            </div>

                            <div class="mb-3 col-md-12">
                                <label for="education" class="form-label">Education</label>
                                <textarea class="form-control" id="education" name="education" rows="2"><?php echo htmlspecialchars($education); ?></textarea>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label for="skills" class="form-label">Skills (comma separated)</label>
                                <textarea class="form-control" id="skills" name="skills" rows="3"><?php echo htmlspecialchars($skills); ?></textarea>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label for="interests" class="form-label">Interests (comma separated)</label>
                                <textarea class="form-control" id="interests" name="interests" rows="3"><?php echo htmlspecialchars($interests); ?></textarea>
                            </div>
                            <div class="mb-3 col-12">
                                <label for="work_experience" class="form-label">Work Experience</label>
                                <textarea class="form-control" id="work_experience" name="work_experience" rows="4"><?php echo htmlspecialchars($work_experience); ?></textarea>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label class="form-label d-block">Profile Image</label>
                                <div class="profile-image-container mb-2">
                                    <img src="<?php echo $profile_image; ?>" alt="Profile Image" class="rounded-3" width="120" height="120">
                                    <div class="profile-image-overlay" onclick="document.getElementById('profile_image').click()">
                                        Change
                                    </div>
                                </div>
                                <input type="file" class="file-input-hidden" id="profile_image" name="profile_image" accept="image/*">
                                <div class="form-text">Allowed JPG, GIF or PNG. Max size of 2MB</div>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label for="resume" class="form-label">Resume</label>
                                <?php if (!empty($user['resume_path'])): ?>
                                <div class="mb-2">
                                    <a href="<?php echo $user['resume_path']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">View Current Resume</a>
                                </div>
                                <?php endif; ?>
                                <input class="form-control" type="file" id="resume" name="resume" accept=".pdf,.doc,.docx">
                                <div class="form-text">Upload PDF, DOC or DOCX files</div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <button type="submit" class="btn btn-primary me-2">Save changes</button>
                            <a href="profile.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('profile_image').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.querySelector('.profile-image-container img').src = e.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php
include 'Footer.php';
?>