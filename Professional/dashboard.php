<?php
$title = "Dashboard - PathSeeker | Discover What Fits You Best";
include 'Header.php';
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? 'User';
$user_role = $_SESSION['role'] ?? 'Graduate';

$quiz_count = $pdo->prepare("SELECT COUNT(*) FROM quiz_results WHERE user_id = ?");
$quiz_count->execute([$user_id]);
$quiz_count = $quiz_count->fetchColumn();

$avg_score_stmt = $pdo->prepare("SELECT AVG((total_score/max_score)*100) as avg_pct FROM quiz_results WHERE user_id = ?");
$avg_score_stmt->execute([$user_id]);
$avg_score = $avg_score_stmt->fetchColumn();
$avg_score = $avg_score ? round($avg_score, 2) : 0;

$recent_results = $pdo->prepare("
    SELECT qr.*, MAX(qa.attempted_at) AS attempted_at, q.domain, qr.max_score, qr.total_score
    FROM quiz_results qr
    LEFT JOIN quiz_attempts qa ON qr.user_id = qa.user_id
    LEFT JOIN quizzes q ON qa.quiz_id = q.quiz_id
    WHERE qr.user_id = ?
    GROUP BY qr.quiz_session_id
    ORDER BY qr.attempted_at DESC
    LIMIT 3
");
$recent_results->execute([$user_id]);
$recent_results = $recent_results->fetchAll();

$recommended_careers = $pdo->prepare("
    SELECT c.* FROM careers c 
    WHERE FIND_IN_SET(?, c.target_user_type) > 0
    ORDER BY FIELD(c.job_demand_level, 'High','Medium','Low'), RAND()
    LIMIT 4
");
$recommended_careers->execute([$user_role]);
$recommended_careers = $recommended_careers->fetchAll();

$bookmarked_careers = $pdo->prepare("
    SELECT c.* 
    FROM bookmarks b
    INNER JOIN careers c ON b.career_id = c.career_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 6
");
$bookmarked_careers->execute([$user_id]);
$bookmarked_careers = $bookmarked_careers->fetchAll();

$top_picks = $pdo->prepare("SELECT * FROM top_picks WHERE is_active = 1 AND (target_audience = 'All' OR target_audience = 'Graduate') ORDER BY FIELD(type,'job','certification','postgrad'), created_at DESC LIMIT 6");
$top_picks->execute();
$top_picks = $top_picks->fetchAll();

$notes_stmt = $pdo->prepare("SELECT * FROM notes WHERE user_id = ? ORDER BY created_at DESC LIMIT 8");
$notes_stmt->execute([$user_id]);
$notes = $notes_stmt->fetchAll();

$shared_stmt = $pdo->prepare("SELECT sc.*, ci.title AS content_title FROM shared_content sc LEFT JOIN content_items ci ON sc.content_id = ci.content_id WHERE sc.user_id = ? ORDER BY sc.shared_at DESC LIMIT 6");
$shared_stmt->execute([$user_id]);
$shared = $shared_stmt->fetchAll();

$resume_stmt = $pdo->prepare("SELECT resume_path FROM users WHERE user_id = ?");
$resume_stmt->execute([$user_id]);
$resume_row = $resume_stmt->fetch();
$resume_path = $resume_row['resume_path'] ?? null;


$bookmarked_content = $pdo->prepare("
    SELECT ci.*, b.created_at AS bookmarked_at
    FROM bookmark_content b
    INNER JOIN content_items ci ON b.content_id = ci.content_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 6
");
$bookmarked_content->execute([$user_id]);
$bookmarked_content = $bookmarked_content->fetchAll();



$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<style>
    .dashboard-card {
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s ease;
        border: none;
        height: 100%;
    }

    .dashboard-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }

    .stat-icon {
        font-size: 2.5rem;
        opacity: 0.8;
        color: #696cff;
    }

    .progress {
        height: 10px;
        border-radius: 5px;
    }

    .quiz-score {
        font-size: 1.8rem;
        font-weight: 700;
        color: #696cff;
    }

    .career-card {
        border: 1px solid #e0e0e0;
        border-radius: 10px;
        transition: all 0.3s ease;
        height: 100%;
    }

    .career-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
        border-color: #696cff;
    }

    .welcome-banner {
        background: linear-gradient(135deg, #696cff 0%, #3843d9 100%);
        border-radius: 15px;
        color: white;
    }

    /* Improved styles for dashboard widgets */
    .section-card {
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s ease;
        border: none;
        height: 100%;
    }

    .section-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }

    .card-header-custom {
        background-color: #f8f9fa;
        border-bottom: 1px solid #eaecef;
        padding: 1rem 1.25rem;
    }

    .resume-container {
        border: 2px dashed #e1e4e9;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        transition: all 0.3s ease;
    }

    .resume-container:hover {
        border-color: #696cff;
        background-color: #f9fafc;
    }

    .resume-icon {
        font-size: 2.5rem;
        color: #696cff;
        margin-bottom: 15px;
    }

    .shared-item {
        border-left: 3px solid #696cff;
        padding: 12px 15px;
        margin-bottom: 12px;
        background-color: #f9fafc;
        border-radius: 0 8px 8px 0;
    }

    .note-item {
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 15px;
        background-color: #fff;
        border: 1px solid #eaecef;
        transition: all 0.3s ease;
    }

    .note-item:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .note-title {
        font-weight: 600;
        color: #4a4c58;
        margin-bottom: 8px;
    }

    .note-content {
        color: #6c757d;
        font-size: 0.9rem;
        margin-bottom: 10px;
    }

    .note-date {
        font-size: 0.8rem;
        color: #8c8f9a;
    }

    .action-buttons {
        display: flex;
        gap: 8px;
        margin-top: 10px;
    }

    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }

    .top-pick-card {
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 12px;
        height: 100%;
    }

    .top-pick-card:hover {
        border-color: #696cff;
    }

    .quick-action-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1.5rem 0.5rem;
        border-radius: 10px;
        transition: all 0.3s ease;
        height: 100%;
    }

    .quick-action-btn:hover {
        background-color: #f8f9fa;
        transform: translateY(-3px);
    }

    .action-icon {
        font-size: 2rem;
        margin-bottom: 10px;
    }

    /* AI Suggestions Styles */
    .ai-suggestion-card {
        border-left: 4px solid #6a11cb;
        background: linear-gradient(135deg, #f6f9fc 0%, #f1f5f9 100%);
    }

    .match-badge {
        font-size: 0.85rem;
        padding: 0.35rem 0.65rem;
        border-radius: 50px;
    }

    .skills-container {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .skill-pill {
        font-size: 0.75rem;
        padding: 0.25rem 0.6rem;
        border-radius: 50px;
        background-color: #e9ecef;
        color: #495057;
    }

    .ai-header {
        background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
        color: white;
    }
</style>
</head>

<body>
    <div class="container-fluid py-4">
        <!-- Welcome Banner -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card welcome-banner">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h3 class="text-white">Welcome back, <?= htmlspecialchars($user_name) ?>! 👋</h3>
                                <p class="text-white mb-0">Continue your journey to discover the perfect career path that matches your skills and interests.</p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <a href="my_quizzes.php" class="btn btn-light">Take Assessment</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-clipboard-list stat-icon mb-3"></i>
                        <h3><?= $quiz_count ?></h3>
                        <p class="text-muted mb-0">Assessments Completed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line stat-icon mb-3"></i>
                        <h3><?= $avg_score ?>%</h3>
                        <p class="text-muted mb-0">Average Score</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body text-center">
                        <i class="fas fa-trophy stat-icon mb-3"></i>
                        <h3><?= count($recent_results) ?></h3>
                        <p class="text-muted mb-0">Recent Attempts</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- AI-Powered Career Suggestions -->
        <div class="row">
            <div class="col-lg-12 mb-4">
                <div class="card dashboard-card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-robot me-2"></i>AI-Powered Career Suggestions</h5>
                    </div>
                    <div class="card-body">
                        <!-- AI-Powered Career Suggestions -->
                        <div id="ai-suggestions-container" class="row">
                            <!-- Loader -->
                            <div class="col-12 text-center py-5" id="ai-loader">
                                <div class="spinner-border text-primary" role="status"></div>
                                <p class="mt-2 text-muted">Analyzing your performance and generating AI career suggestions...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Results and Recommended Careers -->
            <div class="row">
                <!-- Recent Quiz Results -->
                <div class="col-lg-6 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Recent Assessment Results</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_results)): ?>
                                <?php foreach ($recent_results as $result):
                                    $percentage = ($result['max_score'] > 0) ? round(($result['total_score'] / $result['max_score']) * 100) : 0;
                                    $badge_class = $percentage >= 80 ? 'bg-success' : ($percentage >= 50 ? 'bg-warning' : 'bg-danger');
                                ?>
                                    <div class="mb-3 pb-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="mb-0"><?= htmlspecialchars($result['domain'] ?? 'General') ?> Assessment</h6>
                                            <span class="badge <?= $badge_class ?>"><?= $percentage ?>%</span>
                                        </div>
                                        <div class="progress mb-2">
                                            <div class="progress-bar <?= $badge_class ?>"
                                                role="progressbar"
                                                style="width: <?= $percentage ?>%;"
                                                aria-valuenow="<?= $percentage ?>"
                                                aria-valuemin="0"
                                                aria-valuemax="100">
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            Score: <?= $result['total_score'] ?>/<?= $result['max_score'] ?> •
                                            <?= date('M d, Y', strtotime($result['attempted_at'])) ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-clipboard-list text-muted mb-3" style="font-size: 3rem;"></i>
                                    <p class="text-muted">No assessments completed yet</p>
                                    <a href="my_quizzes.php" class="btn btn-primary">Take Your First Assessment</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recommended Careers -->
                <div class="col-lg-6 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Recommended Careers</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($recommended_careers as $career): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="career-card p-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <?php if ($career['career_image']): ?>
                                                    <img src="../Admin/<?= $career['career_image'] ?>" alt="<?= htmlspecialchars($career['title']) ?>"
                                                        class="rounded me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-primary rounded d-flex align-items-center justify-content-center me-2"
                                                        style="width: 40px; height: 40px;">
                                                        <i class="fas fa-briefcase text-white"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <h6 class="mb-0"><?= htmlspecialchars($career['title']) ?></h6>
                                            </div>
                                            <small class="text-muted d-block mb-2"><?= htmlspecialchars($career['domain']) ?></small>
                                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                                <span class="badge bg-<?= $career['job_demand_level'] === 'High' ? 'success' : ($career['job_demand_level'] === 'Medium' ? 'warning' : 'danger') ?>">
                                                    <?= $career['job_demand_level'] ?> Demand
                                                </span>
                                                <small class="text-primary"><?= $career['avg_salary'] ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (empty($recommended_careers)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-briefcase text-muted mb-3" style="font-size: 3rem;"></i>
                                    <p class="text-muted">Complete assessments to get personalized career recommendations</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bookmarked Careers -->
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">My Bookmarked Careers</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php if (!empty($bookmarked_careers)): ?>
                                    <?php foreach ($bookmarked_careers as $career): ?>
                                        <div class="col-md-4 col-lg-3 mb-3">
                                            <div class="career-card p-3 h-100">
                                                <div class="d-flex align-items-center mb-2">
                                                    <?php if ($career['career_image']): ?>
                                                        <img src="../Admin/<?= $career['career_image'] ?>"
                                                            alt="<?= htmlspecialchars($career['title']) ?>"
                                                            class="rounded me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div class="bg-info rounded d-flex align-items-center justify-content-center me-2"
                                                            style="width: 40px; height: 40px;">
                                                            <i class="fas fa-briefcase text-white"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <h6 class="mb-0"><?= htmlspecialchars($career['title']) ?></h6>
                                                </div>
                                                <small class="text-muted d-block mb-2"><?= htmlspecialchars($career['domain']) ?></small>
                                                <div class="d-flex justify-content-between align-items-center flex-wrap">
                                                    <span class="badge bg-<?= $career['job_demand_level'] === 'High' ? 'success' : ($career['job_demand_level'] === 'Medium' ? 'warning' : 'danger') ?>">
                                                        <?= $career['job_demand_level'] ?> Demand
                                                    </span>
                                                    <small class="text-primary"><?= $career['avg_salary'] ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bookmark text-muted mb-3" style="font-size: 3rem;"></i>
                                        <p class="text-muted">You haven't bookmarked any careers yet.</p>
                                        <a href="career_bank.php" class="btn btn-outline-primary">Explore Careers</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card dashboard-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">My Bookmarked Content</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php if (!empty($bookmarked_content)): ?>
                                    <?php foreach ($bookmarked_content as $c): ?>
                                        <div class="col-md-4 col-lg-3 mb-3">
                                            <div class="career-card p-3 h-100">
                                                <div class="d-flex align-items-center mb-2">
                                                    <div class="bg-primary rounded d-flex align-items-center justify-content-center me-2"
                                                        style="width: 80px; height: 40px;">
                                                        <?php if ($c['content_type'] == 'video'): ?>
                                                            <i class="fas fa-video text-white"></i>
                                                        <?php elseif ($c['content_type'] == 'document'): ?>
                                                            <i class="fas fa-file-alt text-white"></i>
                                                        <?php elseif ($c['content_type'] == 'podcast'): ?>
                                                            <i class="fas fa-podcast text-white"></i>
                                                        <?php elseif ($c['content_type'] == 'story'): ?>
                                                            <i class="fas fa-book-open text-white"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($c['title']) ?></h6>
                                                </div>
                                                <small class="text-muted d-block mb-2"><?= ucfirst($c['content_type']) ?></small>
                                                <div class="d-flex justify-content-between align-items-center flex-wrap">
                                                    <small class="text-muted"><?= date("M d, Y", strtotime($c['bookmarked_at'])) ?></small>
                                                    <?php if (!empty($c['url'])): ?>
                                                        <a href="<?= htmlspecialchars($c['url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Open</a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-bookmark text-muted mb-3" style="font-size: 3rem;"></i>
                                        <p class="text-muted">You haven't bookmarked any content yet.</p>
                                        <a href="content_bank.php" class="btn btn-outline-primary">Explore Content</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Picks -->
            <div class="row mt-2 mb-2">
                <div class="col-12">
                    <div class="card dashboard-card">
                        <div class="card-header">
                            <h5 class="mb-0">Top Picks for Graduates</h5>
                        </div>
                        <div class="card-body">
                            <div class="row gy-3">
                                <?php if (!empty($top_picks)): ?>
                                    <?php foreach ($top_picks as $p): ?>
                                        <div class="col-md-6">
                                            <div class="top-pick-card">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="mb-1"><?= htmlspecialchars($p['title']) ?></h6>
                                                        <small class="text-muted"><?= htmlspecialchars(ucfirst($p['type'])) ?></small>
                                                    </div>
                                                    <div>
                                                        <?php if (!empty($p['url'])): ?>
                                                            <a href="<?= htmlspecialchars($p['url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Open</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <p class="small mt-2"><?= htmlspecialchars(substr($p['description'], 0, 140)) ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="col-12 text-center text-muted">
                                        No Top Picks yet. Ask admin to add recommendations.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resume, Shared Content, and Notes Section -->
            <div class="row mt-4">
                <!-- Resume Section -->
                <div class="col-lg-4 mb-4">
                    <div class="card section-card">
                        <div class="card-header card-header-custom">
                            <h5 class="mb-0">Resume</h5>
                        </div>
                        <div class="card-body">
                            <div class="resume-container">
                                <?php if ($resume_path): ?>
                                    <i class="fas fa-file-pdf resume-icon"></i>
                                    <p><strong>Uploaded Resume</strong></p>
                                    <p class="text-muted small mb-3"><?= htmlspecialchars($resume_path) ?></p>
                                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                                        <a href="uploads/resumes/<?= htmlspecialchars($resume_path) ?>" target="_blank" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i> View
                                        </a>
                                        <a href="uploads/resumes/<?= htmlspecialchars($resume_path) ?>" download class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-download me-1"></i> Download
                                        </a>
                                        <form method="POST" action="resume_upload.php" style="display:inline">
                                            <input type="hidden" name="action" value="delete">
                                            <button class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to remove your resume?')">
                                                <i class="fas fa-trash me-1"></i> Remove
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <i class="fas fa-file-upload resume-icon"></i>
                                    <p class="text-muted">No resume uploaded yet</p>
                                    <p class="small text-muted mb-3">Upload your resume to get better career recommendations</p>
                                <?php endif; ?>

                                <hr class="my-4">

                                <h6 class="mb-3"><?= $resume_path ? 'Update Resume' : 'Upload Resume' ?></h6>
                                <form method="POST" action="resume_upload.php" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="upload">
                                    <div class="mb-3">
                                        <input type="file" name="resume" accept=".pdf,.doc,.docx" class="form-control form-control-sm" required>
                                        <div class="form-text">Accepted formats: PDF, DOC, DOCX</div>
                                    </div>
                                    <button class="btn btn-primary btn-sm w-100">
                                        <i class="fas fa-upload me-1"></i>
                                        <?= $resume_path ? 'Update Resume' : 'Upload Resume' ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shared Content Section -->
                <div class="col-lg-4 mb-4">
                    <div class="card section-card">
                        <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Shared Content</h5>
                            <span class="badge bg-primary rounded-pill"><?= count($shared) ?></span>
                        </div>
                        <div class="card-body">
                            <h6 class="mb-3">Share New Content</h6>
                            <form method="POST" action="shared_content_action.php">
                                <input type="hidden" name="action" value="share">
                                <div class="mb-3">
                                    <label class="form-label small">Select Content</label>
                                    <select name="content_id" class="form-select form-select-sm" required>
                                        <option value="">Choose content to share</option>
                                        <?php
                                        $ci = $pdo->query("SELECT content_id, title FROM content_items WHERE is_active = 1 ORDER BY created_at DESC LIMIT 50")->fetchAll();
                                        foreach ($ci as $c) {
                                            echo "<option value=\"{$c['content_id']}\">" . htmlspecialchars($c['title']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <input name="shared_with" type="email" class="form-control form-control-sm" placeholder="Friend's email address" required>
                                </div>
                                <div class="mb-3">
                                    <textarea name="message" class="form-control form-control-sm" placeholder="Add a personal message (optional)" rows="2"></textarea>
                                </div>
                                <button class="btn btn-primary btn-sm w-100">
                                    <i class="fas fa-share-alt me-1"></i> Share Content
                                </button>
                            </form>

                            <hr class="my-4">

                            <h6 class="mb-3">Recently Shared</h6>
                            <?php if (!empty($shared)): ?>
                                <div class="shared-items-container">
                                    <?php foreach ($shared as $s): ?>
                                        <div class="shared-item">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <strong class="d-block"><?= htmlspecialchars($s['content_title'] ?? 'Content') ?></strong>
                                                    <small class="text-muted">Shared with: <?= htmlspecialchars($s['shared_with']) ?></small>
                                                </div>
                                                <small class="text-muted text-nowrap"><?= date('M d', strtotime($s['shared_at'])) ?></small>
                                            </div>
                                            <?php if (!empty($s['message'])): ?>
                                                <div class="mt-2 small text-muted">"<?= htmlspecialchars(substr($s['message'], 0, 100)) ?><?= strlen($s['message']) > 100 ? '...' : '' ?>"</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-3">
                                    <i class="fas fa-share-alt text-muted mb-2" style="font-size: 2rem;"></i>
                                    <p class="text-muted small mb-0">You haven't shared any content yet</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <!-- Notes Section -->
                <div class="col-lg-4 mb-4">
                    <div class="card section-card">
                        <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">My Notes</h5>
                            <a href="#" data-bs-toggle="modal" data-bs-target="#addNoteModal" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus me-1"></i> Add Note
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($notes)): ?>
                                <div class="notes-container">
                                    <?php foreach ($notes as $n): ?>
                                        <div class="note-item">
                                            <div class="note-title"><?= htmlspecialchars($n['title']) ?></div>
                                            <div class="note-date"><?= date('M d, Y', strtotime($n['created_at'])) ?></div>
                                            <div class="note-content"><?= htmlspecialchars(substr($n['content'], 0, 200)) ?><?= strlen($n['content']) > 200 ? '...' : '' ?></div>
                                            <div class="action-buttons">
                                                <a href="notes_edit.php?id=<?= $n['note_id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <form method="POST" action="notes_action.php" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this note?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="note_id" value="<?= $n['note_id'] ?>">
                                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-sticky-note text-muted mb-3" style="font-size: 2.5rem;"></i>
                                    <p class="text-muted">You don't have any notes yet</p>
                                    <p class="small text-muted">Add notes to keep track of important career information</p>
                                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addNoteModal">
                                        <i class="fas fa-plus me-1"></i> Create Your First Note
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="card dashboard-card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3 col-6 mb-3">
                                    <a href="my_quizzes.php" class="quick-action-btn">
                                        <i class="fas fa-play-circle action-icon text-primary"></i>
                                        <span>Take Assessment</span>
                                    </a>
                                </div>
                                <div class="col-md-3 col-6 mb-3">
                                    <a href="my_quiz_results.php" class="quick-action-btn">
                                        <i class="fas fa-chart-bar action-icon text-success"></i>
                                        <span>View Results</span>
                                    </a>
                                </div>
                                <div class="col-md-3 col-6 mb-3">
                                    <a href="career_bank.php" class="quick-action-btn">
                                        <i class="fas fa-briefcase action-icon text-info"></i>
                                        <span>Explore Careers</span>
                                    </a>
                                </div>
                                <div class="col-md-3 col-6 mb-3">
                                    <a href="profile.php" class="quick-action-btn">
                                        <i class="fas fa-user action-icon text-warning"></i>
                                        <span>My Profile</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Bookmarked Content -->


        <div class="modal fade" id="addNoteModal" tabindex="-1" aria-labelledby="addNoteModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addNoteModalLabel">Add New Note</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="notes_action.php">
                        <div class="modal-body">
                            <input type="hidden" name="action" value="create">
                            <div class="mb-3">
                                <label for="noteTitle" class="form-label">Title</label>
                                <input type="text" class="form-control" id="noteTitle" name="title" required>
                            </div>
                            <div class="mb-3">
                                <label for="noteContent" class="form-label">Content</label>
                                <textarea class="form-control" id="noteContent" name="content" rows="5" required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Note</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

        <script>
            $(document).ready(function() {
                // Initialize Toastr
                toastr.options = {
                    "closeButton": true,
                    "debug": false,
                    "newestOnTop": true,
                    "progressBar": true,
                    "positionClass": "toast-top-right",
                    "preventDuplicates": false,
                    "onclick": null,
                    "showDuration": "300",
                    "hideDuration": "1000",
                    "timeOut": "5000",
                    "extendedTimeOut": "1000",
                    "showEasing": "swing",
                    "hideEasing": "linear",
                    "showMethod": "fadeIn",
                    "hideMethod": "fadeOut"
                };

                // Show success message if exists
                <?php if ($flash_success): ?>
                    toastr.success("<?= addslashes($flash_success) ?>");
                <?php endif; ?>

                // Show error message if exists
                <?php if ($flash_error): ?>
                    toastr.error("<?= addslashes($flash_error) ?>");
                <?php endif; ?>
            });

            document.addEventListener("DOMContentLoaded", function() {
                fetch("fetch_suggestions.php")
                    .then(response => response.json())
                    .then(data => {
                        const container = document.getElementById("ai-suggestions-container");
                        const loader = document.getElementById("ai-loader");
                        loader.remove(); // remove loader

                        if (!data || data.length === 0) {
                            container.innerHTML = `
                    <div class="col-12 text-center text-muted">
                        <i class="fas fa-info-circle"></i> No AI suggestions available yet.
                    </div>`;
                            return;
                        }

                        let html = "";
                        data.forEach(suggestion => {
                            let skills = Array.isArray(suggestion.suggested_skills_to_develop) ?
                                suggestion.suggested_skills_to_develop :
                                (suggestion.suggested_skills_to_develop || "").split(",");

                            let skillsHtml = skills.map(skill =>
                                `<span class="skill-pill">${skill.trim()}</span>`
                            ).join("");

                            html += `
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="career-card p-3 h-100 ai-suggestion-card">
                            <div class="d-flex align-items-center mb-2">
                                <div class="bg-primary rounded d-flex align-items-center justify-content-center me-2"
                                    style="width: 40px; height: 40px;">
                                    <i class="fas fa-briefcase text-white"></i>
                                </div>
                                <h6 class="mb-0">${suggestion.career_title}</h6>
                            </div>
                            <div class="mb-2">
                                <div class="d-flex align-items-center">
                                    <small class="text-muted me-2">Match:</small>
                                    <div class="progress flex-grow-1" style="height: 8px;">
                                        <div class="progress-bar bg-success"
                                            role="progressbar"
                                            style="width: ${suggestion.match_percentage}%;"
                                            aria-valuenow="${suggestion.match_percentage}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"></div>
                                    </div>
                                    <span class="badge bg-success match-badge ms-2">${suggestion.match_percentage}%</span>
                                </div>
                            </div>
                            <p class="small text-muted mb-2">${suggestion.reason}</p>
                            <div class="mt-auto">
                                <small class="text-primary d-block mb-1">Skills to develop:</small>
                                <div class="skills-container">${skillsHtml}</div>
                            </div>
                        </div>
                    </div>
                `;
                        });

                        container.innerHTML = html;
                    })
                    .catch(err => {
                        console.error("Error fetching AI suggestions:", err);
                    });
            });
        </script>

        <?php
        include 'Footer.php';
        ?>