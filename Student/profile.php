<?php
$title = "Dashboard - PathSeeker | Discover What Fits You Best";
include 'Header.php';
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

require_once '../config.php';
$user_id = $_SESSION['user_id'];

// Fetch user data from database
$sql = "SELECT * FROM Users WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Set default values if empty
$full_name = $user['full_name'] ?? 'Not set';
$email = $user['email'] ?? 'Not set';
$role = $user['role'] ?? 'Not set';
$education = $user['education'] ?? 'Not set';
$skills = $user['skills'] ?? 'Not set';
$interests = $user['interests'] ?? 'Not set';
$work_experience = $user['work_experience'] ?? 'Not set';
$profile_image = $user['profile_image'] ?: 'assets/img/avatars/1.png';
$created_at = $user['created_at'] ?? '';

// Format join date
$join_date = $created_at ? date('F Y', strtotime($created_at)) : 'Not available';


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

    .info-item {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
    }

    .info-item i {
        font-size: 1.2rem;
        width: 24px;
    }

    .info-text {
        margin-left: 0.5rem;
    }
</style>
<div class="row">
    <div class="col-12">
        <div class="card mb-6">
            <div class="user-profile-header-banner">
                <img src="https://demos.themeselection.com/sneat-bootstrap-html-admin-template/assets/img/pages/profile-banner.png" alt="Banner image" class="rounded-top">
            </div>
            <div class="user-profile-header d-flex flex-column flex-lg-row text-sm-start text-center mb-8">
                <div class="flex-shrink-0 mt-1 mx-sm-0 mx-auto">
                    <img src="<?php echo $profile_image; ?>" alt="user image" class="d-block ms-0 ms-sm-6 rounded-3 user-profile-img" height="125px">
                </div>
                <div class="flex-grow-1 mt-3 mt-lg-5">
                    <div class="d-flex align-items-md-end align-items-sm-start align-items-center justify-content-md-between justify-content-start mx-5 flex-md-row flex-column gap-4">
                        <div class="user-profile-info">
                            <h4 class="mb-2 mt-lg-7"><?php echo htmlspecialchars($full_name); ?></h4>
                            <ul class="list-inline mb-0 d-flex align-items-center flex-wrap justify-content-sm-start justify-content-center gap-4 mt-4">
                                <li class="list-inline-item"><i class="icon-base bx bx-crown me-2 align-top"></i><span class="fw-medium"><?php echo htmlspecialchars($role); ?></span></li>
                                <li class="list-inline-item"><i class="icon-base bx bx-envelope me-2 align-top"></i><span class="fw-medium"><?php echo htmlspecialchars($email); ?></span></li>
                                <li class="list-inline-item"><i class="icon-base bx bx-calendar me-2 align-top"></i><span class="fw-medium">Joined <?php echo $join_date; ?></span></li>
                            </ul>
                        </div>
                        <a href="edit_profile.php" class="btn btn-primary mb-1"> <i class="icon-base bx bx-user-check icon-sm me-2"></i>Edit Profile</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-xl-4 col-lg-5 col-md-5">
        <!-- About User -->
        <div class="card mb-6">
            <div class="card-body">
                <small class="card-text text-uppercase text-body-secondary small">About</small>
                <ul class="list-unstyled my-3 py-1">
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-user"></i>
                        <span class="info-text">
                            <span class="fw-medium">Full Name:</span> <?php echo htmlspecialchars($full_name); ?>
                        </span>
                    </li>
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-check"></i>
                        <span class="info-text">
                            <span class="fw-medium">Status:</span> Active
                        </span>
                    </li>
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-crown"></i>
                        <span class="info-text">
                            <span class="fw-medium">Role:</span> <?php echo htmlspecialchars($role); ?>
                        </span>
                    </li>
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-book"></i>
                        <span class="info-text">
                            <span class="fw-medium">Education:</span> <?php echo htmlspecialchars($education); ?>
                        </span>
                    </li>
                </ul>

                <small class="card-text text-uppercase text-body-secondary small">Skills & Interests</small>
                <ul class="list-unstyled my-3 py-1">
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-star"></i>
                        <span class="info-text">
                            <span class="fw-medium">Skills:</span> <?php echo htmlspecialchars($skills); ?>
                        </span>
                    </li>
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-heart"></i>
                        <span class="info-text">
                            <span class="fw-medium">Interests:</span> <?php echo htmlspecialchars($interests); ?>
                        </span>
                    </li>
                </ul>

                <small class="card-text text-uppercase text-body-secondary small">Work Experience</small>
                <ul class="list-unstyled my-3 py-1">
                    <li class="info-item mb-2">
                        <i class="icon-base bx bx-briefcase"></i>
                        <span class="info-text">
                            <span class="fw-medium">Experience:</span> <?php echo htmlspecialchars($work_experience); ?>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
        <!--/ About User -->

        <!-- Profile Overview -->
        <div class="card mb-6">
            <div class="card-body">
                <small class="card-text text-uppercase text-body-secondary small">Account Overview</small>
                <ul class="list-unstyled mb-0 mt-3 pt-1">
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-calendar-check"></i>
                        <span class="info-text">
                            <span class="fw-medium">Member Since:</span> <?php echo date('F j, Y', strtotime($created_at)); ?>
                        </span>
                    </li>
                    <li class="info-item mb-4">
                        <i class="icon-base bx bx-refresh"></i>
                        <span class="info-text">
                            <span class="fw-medium">Last Updated:</span> <?php echo date('F j, Y', strtotime($user['updated_at'])); ?>
                        </span>
                    </li>
                    <li class="info-item">
                        <i class="icon-base bx bx-shield"></i>
                        <span class="info-text">
                            <span class="fw-medium">Account Status:</span> <span class="badge bg-success">Verified</span>
                        </span>
                    </li>
                </ul>
            </div>
        </div>
        <!--/ Profile Overview -->
    </div>
    <div class="col-xl-8 col-lg-7 col-md-7">
        <!-- Work Experience Details -->
        <div class="card mb-6">
            <div class="card-header align-items-center">
                <h5 class="card-action-title mb-0"><i class="icon-base bx bx-briefcase icon-lg text-body me-4"></i>Work Experience</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($work_experience) && $work_experience !== 'Not set'): ?>
                    <p><?php echo nl2br(htmlspecialchars($work_experience)); ?></p>
                <?php else: ?>
                    <p class="text-body-secondary">No work experience added yet. <a href="edit_profile.php">Add your experience</a> to showcase your professional background.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Education Details -->
        <div class="card mb-6">
            <div class="card-header align-items-center">
                <h5 class="card-action-title mb-0"><i class="icon-base bx bx-book icon-lg text-body me-4"></i>Education</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($education) && $education !== 'Not set'): ?>
                    <p><?php echo nl2br(htmlspecialchars($education)); ?></p>
                <?php else: ?>
                    <p class="text-body-secondary">No education information added yet. <a href="edit_profile.php">Add your education</a> to complete your profile.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Skills & Interests -->
        <div class="card mb-6">
            <div class="card-header align-items-center">
                <h5 class="card-action-title mb-0"><i class="icon-base bx bx-star icon-lg text-body me-4"></i>Skills & Interests</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="mb-3">Skills</h6>
                        <?php if (!empty($skills) && $skills !== 'Not set'): ?>
                            <?php
                            $skills_array = explode(',', $skills);
                            foreach ($skills_array as $skill):
                                $skill = trim($skill);
                                if (!empty($skill)):
                            ?>
                                    <span class="badge bg-primary me-1 mb-2"><?php echo htmlspecialchars($skill); ?></span>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p class="text-body-secondary">No skills added yet.</p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <h6 class="mb-3">Interests</h6>
                        <?php if (!empty($interests) && $interests !== 'Not set'): ?>
                            <?php
                            $interests_array = explode(',', $interests);
                            foreach ($interests_array as $interest):
                                $interest = trim($interest);
                                if (!empty($interest)):
                            ?>
                                    <span class="badge bg-success me-1 mb-2"><?php echo htmlspecialchars($interest); ?></span>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        <?php else: ?>
                            <p class="text-body-secondary">No interests added yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resume Section -->
        <?php if (!empty($user['resume_path'])): ?>
            <div class="card mb-6">
                <div class="card-header align-items-center">
                    <h5 class="card-action-title mb-0"><i class="icon-base bx bx-file icon-lg text-body me-4"></i>Resume</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <i class="icon-base bx bx-file me-3" style="font-size: 2rem;"></i>
                        <div>
                            <p class="mb-1">Your resume is available for download</p>
                            <a href="<?php echo $user['resume_path']; ?>" target="_blank" class="btn btn-sm btn-primary">Download Resume</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include 'Footer.php';
?>