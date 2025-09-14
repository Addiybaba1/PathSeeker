<?php
ob_start();
$title = "Admin Dashboard - PathSeeker | Analytics & Insights";
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

try {
    $user_query = "SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN role = 'Student' THEN 1 ELSE 0 END) as students,
        SUM(CASE WHEN role = 'Graduate' THEN 1 ELSE 0 END) as graduates,
        SUM(CASE WHEN role = 'Professional' THEN 1 ELSE 0 END) as professionals,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_this_month
    FROM users";
    $user_stmt = $pdo->query($user_query);
    $user_stats = $user_stmt->fetch(PDO::FETCH_ASSOC);

    $career_query = "SELECT 
        COUNT(*) as total_careers,
        SUM(CASE WHEN job_demand_level = 'High' THEN 1 ELSE 0 END) as high_demand,
        SUM(CASE WHEN job_demand_level = 'Medium' THEN 1 ELSE 0 END) as medium_demand,
        SUM(CASE WHEN job_demand_level = 'Low' THEN 1 ELSE 0 END) as low_demand
    FROM careers";
    $career_stmt = $pdo->query($career_query);
    $career_stats = $career_stmt->fetch(PDO::FETCH_ASSOC);

    $content_query = "SELECT 
        SUM(CASE WHEN content_type = 'video' THEN 1 ELSE 0 END) as videos,
        SUM(CASE WHEN content_type = 'document' THEN 1 ELSE 0 END) as documents,
        SUM(CASE WHEN content_type = 'podcast' THEN 1 ELSE 0 END) as podcasts,
        SUM(CASE WHEN content_type = 'story' THEN 1 ELSE 0 END) as stories,
        SUM(views_count) as total_views,
        SUM(downloads_count) as total_downloads
    FROM content_items WHERE is_active = 1";
    $content_stmt = $pdo->query($content_query);
    $content_stats = $content_stmt->fetch(PDO::FETCH_ASSOC);

    $quiz_query = "SELECT 
        COUNT(DISTINCT quiz_id) as total_questions,
        COUNT(*) as total_attempts,
        AVG(score) as avg_score
    FROM quiz_attempts";
    $quiz_stmt = $pdo->query($quiz_query);
    $quiz_stats = $quiz_stmt->fetch(PDO::FETCH_ASSOC);

    $stories_query = "SELECT 
        COUNT(*) as total_stories,
        SUM(views_count) as total_views,
        SUM(CASE WHEN is_approved = 1 THEN 1 ELSE 0 END) as approved_stories,
        SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) as featured_stories
    FROM success_stories";
    $stories_stmt = $pdo->query($stories_query);
    $stories_stats = $stories_stmt->fetch(PDO::FETCH_ASSOC);

    $activities_query = "
        (SELECT u.full_name as user, 'completed career quiz' as action, qa.attempted_at as time 
         FROM quiz_attempts qa 
         JOIN users u ON qa.user_id = u.user_id 
         ORDER BY qa.attempted_at DESC LIMIT 5)
        UNION
        (SELECT u.full_name as user, 'viewed career path' as action, ci.created_at as time 
         FROM content_items ci 
         JOIN users u ON ci.created_by = u.user_id 
         WHERE ci.content_type = 'document' 
         ORDER BY ci.created_at DESC LIMIT 5)
        ORDER BY time DESC LIMIT 5
    ";
    $activities_stmt = $pdo->query($activities_query);
    $recent_activities = $activities_stmt->fetchAll(PDO::FETCH_ASSOC);

    $popular_careers_query = "SELECT title, career_id FROM careers ORDER BY career_id DESC LIMIT 5";
    $popular_careers_stmt = $pdo->query($popular_careers_query);
    $popular_careers = $popular_careers_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $user_stats = $career_stats = $content_stats = $quiz_stats = $stories_stats = [];
    $recent_activities = $popular_careers = [];
}


// Graphs
$user_roles_query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$user_roles_stmt = $pdo->query($user_roles_query);
$user_roles_data = $user_roles_stmt->fetchAll(PDO::FETCH_ASSOC);
$user_roles_labels = [];
$user_roles_counts = [];
foreach ($user_roles_data as $row) {
    $user_roles_labels[] = $row['role'];
    $user_roles_counts[] = $row['count'];
}

$career_demand_query = "SELECT job_demand_level as level, COUNT(*) as count FROM careers GROUP BY job_demand_level";
$career_demand_stmt = $pdo->query($career_demand_query);
$career_demand_data = $career_demand_stmt->fetchAll(PDO::FETCH_ASSOC);
$career_labels = [];
$career_counts = [];
foreach ($career_demand_data as $row) {
    $career_labels[] = $row['level'];
    $career_counts[] = $row['count'];
}

$content_type_query = "SELECT content_type, COUNT(*) as count FROM content_items WHERE is_active = 1 GROUP BY content_type";
$content_type_stmt = $pdo->query($content_type_query);
$content_type_data = $content_type_stmt->fetchAll(PDO::FETCH_ASSOC);
$content_labels = [];
$content_counts = [];
foreach ($content_type_data as $row) {
    $content_labels[] = ucfirst($row['content_type']);
    $content_counts[] = $row['count'];
}

$quiz_avg_query = "SELECT DATE_FORMAT(attempted_at,'%Y-%m') as month, ROUND(AVG(score),1) as avg_score
                   FROM quiz_attempts
                   WHERE attempted_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                   GROUP BY month ORDER BY month ASC";
$quiz_avg_stmt = $pdo->query($quiz_avg_query);
$quiz_avg_data = $quiz_avg_stmt->fetchAll(PDO::FETCH_ASSOC);
$quiz_labels = [];
$quiz_scores = [];
foreach ($quiz_avg_data as $row) {
    $quiz_labels[] = $row['month'];
    $quiz_scores[] = $row['avg_score'];
}

$top_users_query = "SELECT u.full_name, COUNT(qa.quiz_id) as attempts
                    FROM quiz_attempts qa
                    JOIN users u ON qa.user_id = u.user_id
                    GROUP BY qa.user_id
                    ORDER BY attempts DESC
                    LIMIT 5";
$top_users_stmt = $pdo->query($top_users_query);
$top_users = $top_users_stmt->fetchAll(PDO::FETCH_ASSOC);


$activities_query = "
    (SELECT u.full_name as user, 'completed a quiz' as action, qa.attempted_at as time
     FROM quiz_attempts qa
     JOIN users u ON qa.user_id = u.user_id)
    UNION
    (SELECT u.full_name as user, CONCAT('uploaded ', ci.content_type) as action, ci.created_at as time
     FROM content_items ci
     JOIN users u ON ci.created_by = u.user_id
     WHERE ci.is_active = 1)
    UNION
    (SELECT u.full_name as user, 'registered on the platform' as action, u.created_at as time
     FROM users u)
    ORDER BY time DESC
    LIMIT 10
";
$activities_stmt = $pdo->query($activities_query);
$recent_activities = $activities_stmt->fetchAll(PDO::FETCH_ASSOC);


$total_users = $user_stats['total_users'] ?? 1; // avoid division by zero
$students_pct = round(($user_stats['students'] ?? 0) / $total_users * 100, 1);
$graduates_pct = round(($user_stats['graduates'] ?? 0) / $total_users * 100, 1);
$professionals_pct = round(($user_stats['professionals'] ?? 0) / $total_users * 100, 1);

// Stories approval rate
$total_stories = $stories_stats['total_stories'] ?? 1; // avoid division by zero
$approved_stories_pct = round(($stories_stats['approved_stories'] ?? 0) / $total_stories * 100, 1);

// Quiz completion rate
$total_quiz_attempts = $quiz_stats['total_attempts'] ?? 0;
$total_quizzes = $quiz_stats['total_questions'] ?? 1; // avoid division by zero
$quiz_completion_pct = round(($total_quiz_attempts / ($total_quizzes * $total_users)) * 100, 1);

?>
<style>
    .stat-card {
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .dashboard-header {
        background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
    }

    .stat-icon {
        font-size: 2.5rem;
        opacity: 0.8;
    }

    .activity-item {
        border-left: 3px solid #6a11cb;
        padding-left: 15px;
        margin-bottom: 15px;
    }

    .progress {
        height: 8px;
    }

    .list-group-numbered .list-group-item {
        border-radius: 8px;
        margin-bottom: 5px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        transition: transform 0.2s;
    }

    .list-group-numbered .list-group-item:hover {
        transform: translateX(5px);
        background-color: #f8f9fa;
    }
</style>

<div class="container-fluid py-4">
    <div class="dashboard-header">
        <h1 class="display-5 fw-bold text-white">Admin Dashboard</h1>
        <p class="lead">Comprehensive overview of PathSeeker platform analytics</p>
    </div>

    <div class="row mb-4">
        <!-- User Statistics -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">TOTAL USERS</h6>
                            <h2 class="fw-bold text-white"><?php echo $user_stats['total_users'] ?? 0; ?></h2>
                            <p class="mb-0">+<?php echo $user_stats['new_this_month'] ?? 0; ?> this month</p>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Career Statistics -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">CAREER PATHS</h6>
                            <h2 class="fw-bold text-white"><?php echo $career_stats['total_careers'] ?? 0; ?></h2>
                            <p class="mb-0"><?php echo $career_stats['high_demand'] ?? 0; ?> high demand</p>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-briefcase-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Statistics -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50">CONTENT ITEMS</h6>
                            <h2 class="fw-bold text-white"><?php echo ($content_stats['videos'] + $content_stats['documents'] + $content_stats['podcasts'] + $content_stats['stories']) ?? 0; ?></h2>
                            <p class="mb-0"><?php echo $content_stats['total_views'] ?? 0; ?> views</p>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-collection-play-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz Statistics -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card border-0 bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-dark-50">QUIZ ATTEMPTS</h6>
                            <h2 class="fw-bold text-white"><?php echo $quiz_stats['total_attempts'] ?? 0; ?></h2>
                            <p class="mb-0">Avg score: <?php echo round($quiz_stats['avg_score'], 1); ?>%</p>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-patch-question-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <!-- User Distribution Chart -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">User Distribution</h5>
                </div>
                <div class="card-body">
                    <canvas id="userChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Career Demand Chart -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Career Demand Levels</h5>
                </div>
                <div class="card-body">
                    <canvas id="careerChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Content Overview Chart -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Content Overview</h5>
                </div>
                <div class="card-body">
                    <canvas id="contentChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Quiz Average Score Chart -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Quiz Average Score</h5>
                </div>
                <div class="card-body">
                    <canvas id="quizChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12 col-lg-12 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Top Users (Quiz Attempts)</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($top_users)): ?>
                        <ol class="list-group list-group-numbered">
                            <?php foreach ($top_users as $user): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo htmlspecialchars($user['full_name']); ?>
                                    <span class="badge bg-primary rounded-pill"><?php echo $user['attempts']; ?> attempts</span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <p class="text-muted">No quiz attempts yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Users by Role -->
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Users by Role</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <span>Students: <?php echo $students_pct; ?>%</span>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $students_pct; ?>%" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $students_pct; ?>% Students"></div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <span>Graduates: <?php echo $graduates_pct; ?>%</span>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $graduates_pct; ?>%" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $graduates_pct; ?>% Graduates"></div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <span>Professionals: <?php echo $professionals_pct; ?>%</span>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo $professionals_pct; ?>%" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $professionals_pct; ?>% Professionals"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stories Approval Rate -->
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Stories Approval Rate</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <span>Approved: <?php echo $approved_stories_pct; ?>%</span>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar <?php echo ($approved_stories_pct > 70) ? 'bg-success' : (($approved_stories_pct > 40) ? 'bg-warning' : 'bg-danger'); ?>" role="progressbar" style="width: <?php echo $approved_stories_pct; ?>%" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $approved_stories_pct; ?>% Stories Approved"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz Completion Rate -->
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Quiz Completion Rate</h5>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <span>Completion: <?php echo min($quiz_completion_pct, 100); ?>%</span>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar <?php echo ($quiz_completion_pct > 70) ? 'bg-success' : (($quiz_completion_pct > 40) ? 'bg-warning' : 'bg-danger'); ?>" role="progressbar" style="width: <?php echo min($quiz_completion_pct, 100); ?>%" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo min($quiz_completion_pct, 100); ?>% Quizzes Completed"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- User Breakdown -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">User Distribution</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span>Students</span>
                        <span class="fw-bold"><?php echo $user_stats['students'] ?? 0; ?> (<?php echo round(($user_stats['students'] / $user_stats['total_users']) * 100, 1); ?>%)</span>
                    </div>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo ($user_stats['students'] / $user_stats['total_users']) * 100; ?>%" aria-valuenow="<?php echo ($user_stats['students'] / $user_stats['total_users']) * 100; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span>Graduates</span>
                        <span class="fw-bold"><?php echo $user_stats['graduates'] ?? 0; ?> (<?php echo round(($user_stats['graduates'] / $user_stats['total_users']) * 100, 1); ?>%)</span>
                    </div>
                    <div class="progress mb-3">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo ($user_stats['graduates'] / $user_stats['total_users']) * 100; ?>%" aria-valuenow="<?php echo ($user_stats['graduates'] / $user_stats['total_users']) * 100; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span>Professionals</span>
                        <span class="fw-bold"><?php echo $user_stats['professionals'] ?? 0; ?> (<?php echo round(($user_stats['professionals'] / $user_stats['total_users']) * 100, 1); ?>%)</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar bg-info" role="progressbar" style="width: <?php echo ($user_stats['professionals'] / $user_stats['total_users']) * 100; ?>%" aria-valuenow="<?php echo ($user_stats['professionals'] / $user_stats['total_users']) * 100; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Breakdown -->
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Content Overview</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-primary"><?php echo $content_stats['videos'] ?? 0; ?></h4>
                                <span class="text-muted">Videos</span>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-success"><?php echo $content_stats['documents'] ?? 0; ?></h4>
                                <span class="text-muted">Documents</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-info"><?php echo $content_stats['podcasts'] ?? 0; ?></h4>
                                <span class="text-muted">Podcasts</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-warning"><?php echo $content_stats['stories'] ?? 0; ?></h4>
                                <span class="text-muted">Stories</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="d-flex justify-content-between">
                            <span>Total Views</span>
                            <span class="fw-bold"><?php echo $content_stats['total_views'] ?? 0; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <span>Total Downloads</span>
                            <span class="fw-bold"><?php echo $content_stats['total_downloads'] ?? 0; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="col-xl-4 col-lg-12 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Activities</h5>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php if (!empty($recent_activities)): ?>
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item mb-3 p-2 rounded shadow-sm" style="background-color:#f8f9fa;">
                                <h6 class="mb-1"><?php echo htmlspecialchars($activity['user']); ?></h6>
                                <p class="mb-1 text-muted"><?php echo htmlspecialchars($activity['action']); ?></p>
                                <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($activity['time'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">No recent activities</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <div class="row">
        <!-- Career Demand Overview -->
        <div class="col-xl-6 col-lg-12 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <h5 class="card-title mb-0">Career Demand Levels</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-success">High Demand</span>
                        <span class="fw-bold"><?php echo $career_stats['high_demand'] ?? 0; ?> careers</span>
                    </div>
                    <div class="progress mb-4" style="height: 15px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo ($career_stats['high_demand'] / $career_stats['total_careers']) * 100; ?>%" aria-valuenow="<?php echo ($career_stats['high_demand'] / $career_stats['total_careers']) * 100; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-warning">Medium Demand</span>
                        <span class="fw-bold"><?php echo $career_stats['medium_demand'] ?? 0; ?> careers</span>
                    </div>
                    <div class="progress mb-4" style="height: 15px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo ($career_stats['medium_demand'] / $career_stats['total_careers']) * 100; ?>%" aria-valuenow="<?php echo ($career_stats['medium_demand'] / $career_stats['total_careers']) * 100; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-danger">Low Demand</span>
                        <span class="fw-bold"><?php echo $career_stats['low_demand'] ?? 0; ?> careers</span>
                    </div>
                    <div class="progress" style="height: 15px;">
                        <div class="progress-bar bg-danger" role="progressbar" style="width: <?php echo ($career_stats['low_demand'] / $career_stats['total_careers']) * 100; ?>%" aria-valuenow="<?php echo ($career_stats['low_demand'] / $career_stats['total_careers']) * 100; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Popular Careers -->
        <div class="col-xl-6 col-lg-12 mb-4">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recently Added Careers</h5>
                    <a href="careers.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($popular_careers)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($popular_careers as $career): ?>
                                <a href="career_details.php?id=<?php echo $career['career_id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($career['title']); ?></h6>
                                        <small class="text-muted">View</small>
                                    </div>
                                    <small class="text-muted">Click to view details</small>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No careers available</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Success Stories Overview -->
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Success Stories Overview</h5>
                    <a href="add_story.php" class="btn btn-sm btn-outline-primary">Manage Stories</a>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3 col-6 mb-3">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-primary"><?php echo $stories_stats['total_stories'] ?? 0; ?></h4>
                                <span class="text-muted">Total Stories</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-success"><?php echo $stories_stats['approved_stories'] ?? 0; ?></h4>
                                <span class="text-muted">Approved</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-info"><?php echo $stories_stats['featured_stories'] ?? 0; ?></h4>
                                <span class="text-muted">Featured</span>
                            </div>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <div class="p-3 border rounded bg-light">
                                <h4 class="text-warning"><?php echo $stories_stats['total_views'] ?? 0; ?></h4>
                                <span class="text-muted">Total Views</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include 'Footer.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    new Chart(document.getElementById('userChart'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode($user_roles_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($user_roles_counts); ?>,
                backgroundColor: ['#0d6efd', '#198754', '#0dcaf0']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    new Chart(document.getElementById('careerChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($career_labels); ?>,
            datasets: [{
                label: 'Careers',
                data: <?php echo json_encode($career_counts); ?>,
                backgroundColor: ['#198754', '#ffc107', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });

    new Chart(document.getElementById('contentChart'), {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($content_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($content_counts); ?>,
                backgroundColor: ['#0d6efd', '#198754', '#0dcaf0', '#ffc107']
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    new Chart(document.getElementById('quizChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($quiz_labels); ?>,
            datasets: [{
                label: 'Avg Score (%)',
                data: <?php echo json_encode($quiz_scores); ?>,
                backgroundColor: '#ffc107',
                borderColor: '#ffc107',
                fill: false,
                tension: 0.4,
                pointRadius: 6
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100
                }
            },
            plugins: {
                legend: {
                    display: true
                }
            }
        }
    });
</script>