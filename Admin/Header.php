<?php
session_start();
require_once '../config.php';
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM Users WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$profile_image = $user['profile_image'] ?: 'uploads/profile/admin_avatar.png';

$page_titles = [
    'dashboard.php' => 'Dashboard',
    'users.php' => 'User Management',
    'user_details.php' => 'User Details',
    'careers.php' => 'Career Bank',
    'career_details.php' => 'Career Details',
    'quizzes.php' => 'Interest Quiz',
    'quiz_details.php' => 'Quiz Details',
    'content_management.php' => 'Multimedia Center',
    'add_story.php' => 'Success Stories',
    'admin_stories.php' => 'Users Stories',
    'profile.php' => 'My Profile',
    'admin_feedback.php' => 'Users Feedback',
    'edit_user.php' => 'Edit User',
    'edit_career.php' => 'Edit Career',
    'add_quiz.php' => 'Add New Quiz',
    'content_categories.php' => 'Manage Content Categories',
    'add_content.php' => 'Add New Content',
    'edit_content.php' => 'Edit Content',
];

$current_page = basename($_SERVER['PHP_SELF']);
$current_title = $page_titles[$current_page] ?? 'Page';

if (!isset($_SESSION['breadcrumb_trail'])) {
    $_SESSION['breadcrumb_trail'] = [];
}

if ($current_page === 'dashboard.php') {
    $_SESSION['breadcrumb_trail'] = [
        ['page' => 'dashboard.php', 'title' => 'Dashboard']
    ];
} else {
    $exists_at = -1;
    foreach ($_SESSION['breadcrumb_trail'] as $index => $bc) {
        if ($bc['page'] === $current_page) {
            $exists_at = $index;
            break;
        }
    }

    if ($exists_at !== -1) {
        $_SESSION['breadcrumb_trail'] = array_slice($_SESSION['breadcrumb_trail'], 0, $exists_at + 1);
    } else {
        $_SESSION['breadcrumb_trail'][] = [
            'page' => $current_page,
            'title' => $current_title
        ];
    }

    if (count($_SESSION['breadcrumb_trail']) > 5) {
        $_SESSION['breadcrumb_trail'] = array_slice($_SESSION['breadcrumb_trail'], -5);
    }
}

$breadcrumb_trail = $_SESSION['breadcrumb_trail'];
$feedback_notif_sql = "SELECT COUNT(*) as count FROM user_feedback WHERE admin_notified = FALSE";
$feedback_notif_stmt = $pdo->prepare($feedback_notif_sql);
$feedback_notif_stmt->execute();
$new_feedback_count = $feedback_notif_stmt->fetch(PDO::FETCH_ASSOC)['count'];
?>

<!DOCTYPE html>
<html
    lang="en"
    class="layout-navbar-fixed layout-compact layout-menu-fixed"
    dir="ltr"
    data-theme="theme-default"
    data-assets-path="../assets/"
    data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>PathSeeker - Career Dashboard</title>
    <meta name="description" content="" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="assets/vendor/fonts/boxicons.css" />
    <link rel="stylesheet" href="assets/vendor/css/core.css" class="template-customizer-core-css" />
    <link rel="stylesheet" href="assets/vendor/css/theme-default.css" class="template-customizer-theme-css" />
    <link rel="stylesheet" href="assets/css/demo.css" />
    <link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
    <link rel="stylesheet" href="assets/vendor/libs/apex-charts/apex-charts.css" />
    <script src="assets/vendor/js/helpers.js"></script>
    <script src="assets/js/config.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="icon" type="image/x-icon" href="../Frontassets/path seeker final icon-01.png">

    <style>
        .app-brand-link {
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: transform 0.3s ease-in-out;
        }

        .app-brand-link:hover {
            transform: scale(1.05);
        }

        .logo-icon {
            font-size: 26px;
            color: rgb(97, 76, 175);
            animation: pulse 2s infinite;
        }

        .app-brand-text {
            font-size: 20px;
            background: linear-gradient(45deg, rgb(32, 8, 172), #00C9FF);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: bold;
            animation: fadeIn 1.2s ease-in-out;
        }

        /* Animations */
        @keyframes pulse {
            0% {
                transform: scale(1);
                opacity: 0.8;
            }

            50% {
                transform: scale(1.2);
                opacity: 1;
            }

            100% {
                transform: scale(1);
                opacity: 0.8;
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateX(-15px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        /* Notification styles */
.dropdown-notification {
    position: relative;
}

.badge-notifications {
    position: absolute;
    top: 0;
    right: 0;
    font-size: 0.6rem;
    padding: 0.25rem 0.4rem;
}

.dropdown-notifications-list {
    max-height: 300px;
    overflow-y: auto;
}

.dropdown-notifications-item {
    display: flex;
    align-items: flex-start;
    padding: 0.5rem;
    border-bottom: 1px solid #eee;
}

.dropdown-notifications-item:hover {
    background-color: #f8f9fa;
}

.dropdown-notifications-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 50%;
    margin-right: 1rem;
    flex-shrink: 0;
}

.dropdown-notifications-icon i {
    color: white;
    font-size: 1.2rem;
}

.dropdown-notifications-content {
    flex: 1;
}

.dropdown-notifications-title {
    font-size: 0.9rem;
    font-weight: 600;
    margin-bottom: 0.2rem;
}

.dropdown-notifications-text {
    font-size: 0.85rem;
    margin-bottom: 0.2rem;
    color: #6c757d;
}

.dropdown-notifications-time {
    font-size: 0.75rem;
    color: #adb5bd;
}

.dropdown-header {
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
}

.dropdown-footer {
    border-top: 1px solid #dee2e6;
}

.dropdown-footer .dropdown-item {
    text-align: center;
    color: #0d6efd;
    font-weight: 500;
}
    </style>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme">
                <div class="app-brand demo">
                    <a href="dashboard.php" class="app-brand-link">
                        <img src="assets/Logo/PathSeeker.png" alt="Logo" style="width: 70% !important;">
                    </a>

                    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none">
                        <i class="bx bx-chevron-left bx-sm align-middle"></i>
                    </a>
                </div>

                <div class="menu-inner-shadow"></div>

                <ul class="menu-inner py-1">
                    <!-- Dashboard -->
                    <li class="menu-item <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
                        <a href="dashboard.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-home-circle"></i>
                            <div data-i18n="Analytics">Dashboard</div>
                        </a>
                    </li>

                    <!-- User Management -->
                    <li class="menu-item <?php echo ($current_page == 'users.php') ? 'active' : ''; ?>">
                        <a href="users.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-user"></i>
                            <div data-i18n="Layouts">User Management</div>
                        </a>
                    </li>

                    <!-- Career Bank -->
                    <li class="menu-item <?php echo ($current_page == 'careers.php') ? 'active' : ''; ?>">
                        <a href="careers.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-briefcase"></i>
                            <div data-i18n="Layouts">Career Bank</div>
                        </a>
                    </li>

                    <!-- Interest Quiz -->
                    <li class="menu-item <?php echo ($current_page == 'quizzes.php') ? 'active' : ''; ?>">
                        <a href="quizzes.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-edit"></i>
                            <div data-i18n="Layouts">Interest Quiz</div>
                        </a>
                    </li>

                    <!-- Multimedia Center -->
                    <li class="menu-item <?php echo ($current_page == 'content_management.php') ? 'active' : ''; ?>">
                        <a href="content_management.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-video"></i>
                            <div data-i18n="Layouts">Multimedia Center</div>
                        </a>
                    </li>
                    <!-- Success Stories -->
                    <li class="menu-item <?php echo ($current_page == 'add_story.php') ? 'active' : ''; ?>">
                        <a href="add_story.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-bookmark"></i>
                            <div data-i18n="Layouts">Success Stories</div>
                        </a>
                    </li>

                    <!-- Success Stories -->
                    <li class="menu-item <?php echo ($current_page == 'admin_stories.php') ? 'active' : ''; ?>">
                        <a href="admin_stories.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-bookmark"></i>
                            <div data-i18n="Layouts">Users Stories</div>
                        </a>
                    </li>

                    <!-- Success Stories -->
                    <li class="menu-item <?php echo ($current_page == 'admin_feedback.php') ? 'active' : ''; ?>">
                        <a href="admin_feedback.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-comment"></i>
                            <div data-i18n="Layouts">Users Feedback</div>
                        </a>
                    </li>

                                     <!-- Success Stories -->
                    <li class="menu-item <?php echo ($current_page == 'admin_feedback.php') ? 'active' : ''; ?>">
                        <a href="admin_feedback.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-comment"></i>
                            <div data-i18n="Layouts">Resources</div>
                        </a>
                    </li>
                </ul>
            </aside>
            <div class="layout-page">

                <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme"
                    id="layout-navbar">
                    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                            <i class="bx bx-menu bx-sm"></i>
                        </a>
                    </div>

                    <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">
                        <div class="d-flex align-items-center">
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item">
                                        <a href="dashboard.php"><i class="bx bx-home"></i> Home</a>
                                    </li>
                                    <?php
                                    $last_index = count($breadcrumb_trail) - 1;
                                    foreach ($breadcrumb_trail as $i => $bc) {
                                        if ($i == $last_index) {
                                            echo '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars($bc['title']) . '</li>';
                                        } else {
                                            echo '<li class="breadcrumb-item"><a href="' . htmlspecialchars($bc['page']) . '">' . htmlspecialchars($bc['title']) . '</a></li>';
                                        }
                                    }
                                    ?>
                                </ol>
                            </nav>
                        </div>

                        <ul class="navbar-nav flex-row align-items-center">
                            <!-- Notification Bell -->
                            <li class="nav-item navbar-dropdown dropdown-notification dropdown me-3">
                                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                                    <i class="bx bx-bell bx-sm"></i>
                                    <?php if ($new_feedback_count > 0): ?>
                                        <span class="badge bg-danger rounded-pill badge-notifications"><?php echo $new_feedback_count; ?></span>
                                    <?php endif; ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li class="dropdown-header">
                                        <h6 class="dropdown-title">Notifications</h6>
                                        <?php if ($new_feedback_count > 0): ?>
                                            <span class="text-body"><?php echo $new_feedback_count; ?> unread</span>
                                        <?php endif; ?>
                                    </li>
                                    <li>
                                        <div class="dropdown-notifications-list">
                                            <?php
                                            // Get the latest feedback notifications
                                            $feedback_list_sql = "SELECT f.feedback_id, f.title, f.type, f.created_at, u.full_name 
                                         FROM user_feedback f 
                                         JOIN Users u ON f.user_id = u.user_id 
                                         WHERE f.admin_notified = FALSE 
                                         ORDER BY f.created_at DESC 
                                         LIMIT 5";
                                            $feedback_list_stmt = $pdo->prepare($feedback_list_sql);
                                            $feedback_list_stmt->execute();
                                            $feedback_notifications = $feedback_list_stmt->fetchAll(PDO::FETCH_ASSOC);

                                            if (count($feedback_notifications) > 0):
                                                foreach ($feedback_notifications as $notification):
                                            ?>
                                                    <a href="admin_feedback.php?mark_read=<?php echo $notification['feedback_id']; ?>" class="dropdown-item">
                                                        <div class="dropdown-notifications-item">
                                                            <div class="dropdown-notifications-icon bg-primary">
                                                                <i class="bx bx-message-rounded"></i>
                                                            </div>
                                                            <div class="dropdown-notifications-content">
                                                                <h6 class="dropdown-notifications-title">New <?php echo htmlspecialchars($notification['type']); ?></h6>
                                                                <p class="dropdown-notifications-text"><?php echo htmlspecialchars($notification['title']); ?></p>
                                                                <small class="dropdown-notifications-time"><?php echo date('M j, g:i a', strtotime($notification['created_at'])); ?></small>
                                                            </div>
                                                        </div>
                                                    </a>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="dropdown-item">
                                                    <div class="text-center py-3">
                                                        <i class="bx bx-bell-off bx-lg text-muted"></i>
                                                        <p class="mb-0 mt-2">No new notifications</p>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                    <li class="dropdown-footer">
                                        <a href="admin_feedback.php" class="dropdown-item d-flex justify-content-center">
                                            View all feedback
                                        </a>
                                    </li>
                                </ul>
                            </li>

                            <!-- User dropdown -->
                            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                                <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown">
                                    <div class="avatar avatar-online">
                                        <img src="<?php echo $profile_image; ?>" alt class="w-px-40 rounded-circle" />
                                    </div>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="#">
                                            <div class="d-flex">
                                                <div class="flex-shrink-0 me-3">
                                                    <div class="avatar avatar-online">
                                                        <img src="<?php echo $profile_image; ?>" alt class="w-px-40 rounded-circle" />
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="fw-semibold d-block"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                                                    <small class="text-muted"><?php echo htmlspecialchars($_SESSION['role']); ?></small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                    <li>
                                        <div class="dropdown-divider"></div>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="profile.php">
                                            <i class="bx bx-user me-2"></i>
                                            <span class="align-middle">My Profile</span>
                                        </a>
                                    </li>
                                    <li>
                                        <div class="dropdown-divider"></div>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="../logout.php">
                                            <i class="bx bx-power-off me-2"></i>
                                            <span class="align-middle">Log Out</span>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </div>

                </nav>
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">