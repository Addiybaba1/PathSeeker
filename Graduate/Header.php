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
if ($user) {
    $profile_image = $user['profile_image'] ?: 'assets/img/avatars/1.png';
} else {
    $profile_image = 'assets/img/avatars/1.png';
}

$current_page = basename($_SERVER['PHP_SELF']);

$page_titles = [
    'dashboard.php' => 'Dashboard',
    'career_bank.php' => 'Career Bank',
    'my_quizzes.php' => 'My Quizzes',
    'my_quiz_results.php' => 'My Quiz Results',
    'show_multimedia.php' => 'Multimedia Center',
    'submit_story.php' => 'My Success Stories',
    'profile.php' => 'My Profile',
    'feedback_list.php' => 'Feedback',
    'add_feedback.php' => 'Submit Feedback',
    'edit_profile.php' => 'Edit Profile'
];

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
?>

<!DOCTYPE html>
<html lang="en" class="light-style layout-menu-fixed" dir="ltr"
    data-theme="theme-default"
    data-assets-path="../assets/"
    data-template="vertical-menu-template-free">

<head>
    <meta charset="utf-8" />
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />
    <title>PathSeeker - Career Dashboard</title>
    <meta name="description" content="" />
    <link rel="icon" type="image/x-icon" href="Frontassets/path seeker final icon-01.png">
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
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Sidebar -->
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
                    <li class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
                        <a href="dashboard.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-home-circle"></i>
                            <div>Dashboard</div>
                        </a>
                    </li>
                    <li class="menu-item <?= ($current_page == 'career_bank.php') ? 'active' : '' ?>">
                        <a href="career_bank.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-briefcase"></i>
                            <div>Career Bank</div>
                        </a>
                    </li>
                    <li class="menu-item <?= ($current_page == 'my_quizzes.php') ? 'active' : '' ?>">
                        <a href="my_quizzes.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-edit"></i>
                            <div>My Quizzes</div>
                        </a>
                    </li>
                    <li class="menu-item <?= ($current_page == 'my_quiz_results.php') ? 'active' : '' ?>">
                        <a href="my_quiz_results.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-trophy"></i>
                            <div>My Quiz Results</div>
                        </a>
                    </li>
                    <li class="menu-item <?= ($current_page == 'show_multimedia.php') ? 'active' : '' ?>">
                        <a href="show_multimedia.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-video"></i>
                            <div>Multimedia Center</div>
                        </a>
                    </li>
                    <li class="menu-item <?= ($current_page == 'submit_story.php') ? 'active' : '' ?>">
                        <a href="submit_story.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-bookmark"></i>
                            <div>My Success Stories</div>
                        </a>
                    </li>

                    <li class="menu-item <?= ($current_page == 'feedback_list.php') ? 'active' : '' ?>">
                        <a href="feedback_list.php" class="menu-link">
                            <i class="menu-icon tf-icons bx bx-comment "></i>
                            <div>Feedback</div>
                        </a>
                    </li>
                </ul>
            </aside>

            <!-- Navbar -->
            <div class="layout-page">
                <nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme"
                    id="layout-navbar">
                    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
                        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                            <i class="bx bx-menu bx-sm"></i>
                        </a>
                    </div>

                    <div class="navbar-nav-right d-flex align-items-center justify-content-between w-100" id="navbar-collapse">
                        <!-- LEFT: Breadcrumb -->
                        <div>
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

                        <!-- RIGHT: User -->
                        <ul class="navbar-nav flex-row align-items-center">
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