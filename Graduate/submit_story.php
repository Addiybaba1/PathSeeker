<?php
ob_start();
require_once '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = $error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $author_name = $_SESSION['full_name'];
    $author_role = $_SESSION['role'];
    $target_audience = $_POST['target_audience'] ?? 'All';

    $author_image = null;
    if (isset($_FILES['author_image']) && $_FILES['author_image']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        if (in_array($_FILES['author_image']['type'], $allowed_types)) {
            $ext = pathinfo($_FILES['author_image']['name'], PATHINFO_EXTENSION);

            // Role-based folder
            $role_folder = $author_role ?: 'Student';
            $upload_dir = 'uploads/stories/' . $role_folder . '/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $new_name = $upload_dir . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['author_image']['tmp_name'], $new_name)) {
                $author_image = $new_name;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Only JPG, JPEG, PNG images are allowed.";
        }
    }

    if (!$error && !empty($title) && !empty($content)) {
        $stmt = $pdo->prepare("INSERT INTO user_story_submissions (user_id, title, content, author_name, author_role, author_image, target_audience) VALUES (?,?,?,?,?,?,?)");
        if ($stmt->execute([$user_id, $title, $content, $author_name, $author_role, $author_image, $target_audience])) {
            $success = "Your story has been submitted! Waiting for admin approval.";
        } else {
            $error = "Something went wrong. Try again.";
        }
    } elseif (!$error) {
        $error = "Please fill all fields.";
    }
}

$filter = ucfirst(strtolower($_GET['domain'] ?? 'All')); // 'Graduate', 'Professional', etc.

$query = "
    SELECT submission_id AS id, title, content, author_name, author_role, author_image, target_audience, created_at
    FROM user_story_submissions
    WHERE is_reviewed=1
";

if ($filter !== 'All') {
    $query .= " AND author_role = :filter";
}

$query .= " ORDER BY created_at DESC";

$storyStmt = $pdo->prepare($query);

if ($filter !== 'All') {
    $storyStmt->bindParam(':filter', $filter);
}

$storyStmt->execute();
$stories = $storyStmt->fetchAll(PDO::FETCH_ASSOC);



?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-12 mx-auto">
            <!-- Domain Filter Section -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="fas fa-filter me-2"></i>Filter Stories by Domain</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="?domain=All" class="btn <?= $filter === 'All' ? 'btn-primary' : 'btn-outline-primary' ?>">All Domains</a>
                        <a href="?domain=Student" class="btn <?= $filter === 'Student' ? 'btn-primary' : 'btn-outline-primary' ?>">Students</a>
                        <a href="?domain=Graduate" class="btn <?= $filter === 'Graduate' ? 'btn-primary' : 'btn-outline-primary' ?>">Graduates</a>
                        <a href="?domain=Professional" class="btn <?= $filter === 'Professional' ? 'btn-primary' : 'btn-outline-primary' ?>">Professionals</a>
                    </div>
                </div>
            </div>

            <!-- View Toggle -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5><i class="fas fa-book me-2"></i>Success Stories</h5>
                    <div>
                        <button id="cardViewBtn" class="btn btn-outline-primary btn-sm active">
                            <i class="fas fa-th-large me-1"></i> Card View
                        </button>
                        <button id="timelineViewBtn" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-stream me-1"></i> Timeline View
                        </button>
                    </div>
                </div>
            </div>

            <!-- Card View -->
            <div id="cardView" class="view-section">
                <div class="row">
                    <?php if (count($stories) > 0): ?>
                        <?php foreach ($stories as $story): ?>
                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card story-card h-100">
                                    <?php
                                    $story_role = strtolower($story['author_role']); // ensure lowercase
                                    $logged_in_role = strtolower($_SESSION['role'] ?? 'student');
                                    $author_image_path = '';

                                    if (!empty($story['author_image'])) {
                                        if ($story_role === $logged_in_role) {
                                            $author_image_path = $story['author_image'];
                                        } else {
                                            switch ($story_role) {
                                                case 'graduate':
                                                    $folder_path = '../Graduate/uploads/stories/';
                                                    break;
                                                case 'professional':
                                                    $folder_path = '../Professional/uploads/stories/';
                                                    break;
                                                case 'student':
                                                default:
                                                    $folder_path = '../Student/uploads/stories/';
                                                    break;
                                            }
                                            $author_image_path = $folder_path . basename($story['author_image']);
                                        }

                                        if (!file_exists($author_image_path)) $author_image_path = '';
                                    }

                                    ?>

                                    <?php if ($author_image_path): ?>
                                        <img src="<?= htmlspecialchars($author_image_path) ?>" class="card-img-top" alt="Author image" style="height:200px; object-fit:cover;">
                                    <?php endif; ?>

                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <?php if (!empty($story['author_image'])): ?>
                                                <img src="<?= htmlspecialchars($author_image_path) ?>" class="author-img me-3" alt="Author">
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($story['author_name'] ?? 'Anonymous') ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($story['author_role'] ?? 'User') ?></small>
                                            </div>
                                        </div>
                                        <span class="badge bg-info mb-2"><?= htmlspecialchars($story['target_audience']) ?></span>
                                        <h5 class="card-title"><?= htmlspecialchars($story['title']) ?></h5>
                                        <p class="card-text"><?= nl2br(htmlspecialchars(mb_strimwidth($story['content'], 0, 150, '...'))) ?></p>
                                    </div>
                                    <div class="card-footer bg-white">
                                        <small class="text-muted d-block mt-2"><?= date('d M, Y', strtotime($story['created_at'])) ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info">No stories available yet in this category.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Timeline View -->
            <div id="timelineView" class="view-section" style="display: none;">
                <div class="timeline">
                    <?php if (count($stories) > 0): ?>
                        <?php foreach ($stories as $index => $story): ?>
                            <div class="timeline-item <?= $index % 2 === 0 ? 'left' : 'right' ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content card">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-3">
                                            <?php
                                            $story_role = strtolower($story['author_role']); // ensure lowercase
                                            $logged_in_role = strtolower($_SESSION['role'] ?? 'student');
                                            $author_image_path = '';

                                            if (!empty($story['author_image'])) {
                                                if ($story_role === $logged_in_role) {
                                                    $author_image_path = $story['author_image'];
                                                } else {
                                                    switch ($story_role) {
                                                        case 'graduate':
                                                            $folder_path = '../Graduate/uploads/stories/';
                                                            break;
                                                        case 'professional':
                                                            $folder_path = '../Professional/uploads/stories/';
                                                            break;
                                                        case 'student':
                                                        default:
                                                            $folder_path = '../Student/uploads/stories/';
                                                            break;
                                                    }
                                                    $author_image_path = $folder_path . basename($story['author_image']);
                                                }

                                                if (!file_exists($author_image_path)) $author_image_path = '';
                                            }

                                            ?>
                                            <?php if (!empty($story['author_image'])): ?>
                                                <img src="<?= htmlspecialchars($author_image_path) ?>" class="author-img me-3" alt="Author">
                                            <?php endif; ?>
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($story['author_name'] ?? 'Anonymous') ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($story['author_role'] ?? 'User') ?></small>
                                            </div>
                                        </div>
                                        <span class="badge bg-info mb-2"><?= htmlspecialchars($story['target_audience']) ?></span>
                                        <h5><?= htmlspecialchars($story['title']) ?></h5>
                                        <p class="card-text"><?= nl2br(htmlspecialchars(mb_strimwidth($story['content'], 0, 150, '...'))) ?></p>

                                        <small class="text-muted d-block mt-2"><?= date('d M, Y', strtotime($story['created_at'])) ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="alert alert-info">No stories available yet in this category.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add Story Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5><i class="fas fa-plus me-2"></i>Share Your Success Story</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Title *</label>
                                    <input type="text" name="title" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Target Audience *</label>
                                    <select name="target_audience" class="form-select" required>
                                        <option value="Student">Student</option>
                                        <option value="Graduate">Graduate</option>
                                        <option value="Professional">Professional</option>
                                        <option value="All">All</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Your Story *</label>
                            <textarea name="content" rows="4" class="form-control" placeholder="Tell us your complete story..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Upload Your Image (optional)</label>
                            <input type="file" name="author_image" class="form-control" accept="image/*">
                        </div>

                        <button class="btn btn-primary" type="submit">Submit Story</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>

<style>
    .story-card {
        border: none;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        transition: all 0.3s ease;
        background: linear-gradient(to bottom, #ffffff, #f9fafb);
    }

    .story-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 20px rgba(0, 0, 0, 0.15);
    }

    .card-img-top {
        height: 200px;
        object-fit: cover;
        border-bottom: 1px solid #eee;
    }

    .author-img {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #fff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .card-title {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 12px;
        font-size: 1.2rem;
    }

    .card-text {
        color: #555;
        line-height: 1.5;
    }

    .badge {
        font-weight: 500;
        padding: 6px 10px;
        border-radius: 20px;
    }

    .card-footer {
        border-top: 1px solid rgba(0, 0, 0, 0.05);
        padding: 12px 20px;
    }

    .category-filter {
        background-color: #fff;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .section-title {
        color: #3498db;
        font-weight: 700;
        margin-bottom: 25px;
        padding-bottom: 10px;
        border-bottom: 2px solid #eaeaea;
    }

    .empty-state {
        text-align: center;
        padding: 40px 0;
    }

    .empty-state i {
        font-size: 5rem;
        color: #ddd;
        margin-bottom: 20px;
    }

    .filter-btn {
        border-radius: 20px;
        padding: 6px 15px;
        margin: 5px;
        font-weight: 500;
    }

    .story-stats {
        display: flex;
        justify-content: space-around;
        padding: 10px 0;
        border-top: 1px solid rgba(0, 0, 0, 0.05);
        margin-top: 15px;
    }

    .stat-item {
        text-align: center;
        color: #7f8c8d;
    }

    .stat-number {
        font-weight: 600;
        color: #2c3e50;
    }

    .timeline {
        position: relative;
        padding: 20px 0;
    }

    .timeline::before {
        content: '';
        position: absolute;
        left: 50%;
        width: 4px;
        height: 100%;
        background: #4361ee;
        transform: translateX(-50%);
    }

    .timeline-item {
        position: relative;
        margin-bottom: 40px;
        width: 50%;
        padding: 0 40px;
        box-sizing: border-box;
    }

    .timeline-item.left {
        left: 0;
        padding-right: 60px;
    }

    .timeline-item.right {
        left: 50%;
        padding-left: 60px;
    }

    .timeline-content {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .timeline-dot {
        position: absolute;
        top: 32px;
        width: 20px;
        height: 20px;
        background: #4361ee;
        border-radius: 50%;
    }

    .timeline-item.left .timeline-dot {
        right: -10px;
    }

    .timeline-item.right .timeline-dot {
        left: -10px;
    }

    .view-section {
        transition: opacity 0.3s ease;
    }

    #timelineView .card {
        border: none;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const cardViewBtn = document.getElementById('cardViewBtn');
        const timelineViewBtn = document.getElementById('timelineViewBtn');
        const cardView = document.getElementById('cardView');
        const timelineView = document.getElementById('timelineView');

        cardViewBtn.addEventListener('click', function() {
            cardView.style.display = 'block';
            timelineView.style.display = 'none';
            cardViewBtn.classList.add('active');
            timelineViewBtn.classList.remove('active');
        });

        timelineViewBtn.addEventListener('click', function() {
            cardView.style.display = 'none';
            timelineView.style.display = 'block';
            cardViewBtn.classList.remove('active');
            timelineViewBtn.classList.add('active');
        });

        const readMoreButtons = document.querySelectorAll('.read-more-btn');
        readMoreButtons.forEach(button => {
            button.addEventListener('click', function() {
                const storyId = this.getAttribute('data-id');
            });
        });

        <?php if ($success): ?>
            toastr.success("<?= addslashes($success) ?>");
        <?php endif; ?>
        <?php if ($error): ?>
            toastr.error("<?= addslashes($error) ?>");
        <?php endif; ?>
    });
</script>