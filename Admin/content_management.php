<?php
ob_start();
$title = "Content Management - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Get content statistics
$content_stats = [
    'videos' => $pdo->query("SELECT COUNT(*) FROM content_items WHERE content_type = 'video' AND is_active = 1")->fetchColumn(),
    'documents' => $pdo->query("SELECT COUNT(*) FROM content_items WHERE content_type = 'document' AND is_active = 1")->fetchColumn(),
    'podcasts' => $pdo->query("SELECT COUNT(*) FROM content_items WHERE content_type = 'podcast' AND is_active = 1")->fetchColumn(),
    'stories' => $pdo->query("SELECT COUNT(*) FROM success_stories WHERE is_approved = 1")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM success_stories WHERE is_approved = 0")->fetchColumn()
];

// Get recent content
$recent_content = $pdo->query("
    SELECT ci.*, cc.name as category_name, u.full_name as author_name 
    FROM content_items ci 
    LEFT JOIN content_categories cc ON ci.category_id = cc.category_id 
    LEFT JOIN users u ON ci.created_by = u.user_id 
    ORDER BY ci.created_at DESC LIMIT 5
")->fetchAll();

// Toastr messages ke liye
if (isset($_SESSION['toastr'])) {
    $toastr = $_SESSION['toastr'];
    unset($_SESSION['toastr']);
}
?>

<style>
    .dashboard-card {
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
        border: none;
        height: 100%;
    }

    .dashboard-card:hover {
        transform: translateY(-5px);
    }

    .stat-icon {
        font-size: 2.5rem;
        opacity: 0.8;
    }

    .content-table img {
        width: 60px;
        height: 40px;
        object-fit: cover;
        border-radius: 4px;
    }

    .badge-featured {
        background: linear-gradient(45deg, #ff6b35, #f7931e);
    }

    .action-buttons .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
</style>

    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h2><i class="fas fa-photo-video me-2"></i>Content Management</h2>
                    <div>
                        <a href="add_content.php" class="btn btn-primary me-2">
                            <i class="fas fa-plus me-1"></i>Add New Content
                        </a>
                        <a href="content_categories.php" class="btn btn-outline-secondary">
                            <i class="fas fa-folder me-1"></i>Manage Categories
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-2 col-6 mb-3">
                <div class="card dashboard-card bg-primary text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-video stat-icon mb-2"></i>
                        <h3><?= $content_stats['videos'] ?></h3>
                        <p class="mb-0">Videos</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <div class="card dashboard-card bg-success text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-file-pdf stat-icon mb-2"></i>
                        <h3><?= $content_stats['documents'] ?></h3>
                        <p class="mb-0">Documents</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <div class="card dashboard-card bg-info text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-podcast stat-icon mb-2"></i>
                        <h3><?= $content_stats['podcasts'] ?></h3>
                        <p class="mb-0">Podcasts</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <div class="card dashboard-card bg-warning text-dark">
                    <div class="card-body text-center">
                        <i class="fas fa-book-open stat-icon mb-2"></i>
                        <h3><?= $content_stats['stories'] ?></h3>
                        <p class="mb-0">Stories</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <div class="card dashboard-card bg-secondary text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-clock stat-icon mb-2"></i>
                        <h3><?= $content_stats['pending'] ?></h3>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2 col-6 mb-3">
                <div class="card dashboard-card bg-dark text-white">
                    <div class="card-body text-center">
                        <i class="fas fa-chart-line stat-icon mb-2"></i>
                        <h3><?= array_sum($content_stats) ?></h3>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Tabs -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs" id="contentTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="videos-tab" data-bs-toggle="tab" data-bs-target="#videos" type="button" role="tab">
                                    <i class="fas fa-video me-1"></i>Videos
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="documents-tab" data-bs-toggle="tab" data-bs-target="#documents" type="button" role="tab">
                                    <i class="fas fa-file-pdf me-1"></i>Documents
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="podcasts-tab" data-bs-toggle="tab" data-bs-target="#podcasts" type="button" role="tab">
                                    <i class="fas fa-podcast me-1"></i>Podcasts
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="stories-tab" data-bs-toggle="tab" data-bs-target="#stories" type="button" role="tab">
                                    <i class="fas fa-book-open me-1"></i>Success Stories
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="contentTabsContent">
                            <!-- Videos Tab -->
                            <div class="tab-pane fade show active" id="videos" role="tabpanel">
                                <?php
                                $videos = $pdo->query("
                                SELECT ci.*, cc.name as category_name 
                                FROM content_items ci 
                                LEFT JOIN content_categories cc ON ci.category_id = cc.category_id 
                                WHERE ci.content_type = 'video' 
                                ORDER BY ci.created_at DESC
                            ")->fetchAll();
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-hover content-table">
                                        <thead>
                                            <tr>
                                                <th>Thumbnail</th>
                                                <th>Title</th>
                                                <th>Category</th>
                                                <th>Duration</th>
                                                <th>Audience</th>
                                                <th>Views</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($videos as $video): ?>
                                                <tr>
                                                    <td>
                                                        <?php if ($video['thumbnail_path']): ?>
                                                            <img src="<?= $video['thumbnail_path'] ?>" alt="Thumbnail">
                                                        <?php else: ?>
                                                            <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="width:60px;height:40px;">
                                                                <i class="fas fa-video"></i>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($video['title']) ?>
                                                        <?php if ($video['is_featured']): ?>
                                                            <span class="badge badge-featured ms-1">Featured</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $video['category_name'] ?: 'Uncategorized' ?></td>
                                                    <td><?= $video['duration'] ?: 'N/A' ?></td>
                                                    <td><span class="badge bg-info"><?= $video['target_audience'] ?></span></td>
                                                    <td><?= $video['views_count'] ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= $video['is_active'] ? 'success' : 'secondary' ?>">
                                                            <?= $video['is_active'] ? 'Active' : 'Inactive' ?>
                                                        </span>
                                                    </td>
                                                    <td class="action-buttons">
                                                        <a href="edit_content.php?id=<?= $video['content_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_content.php?id=<?= $video['content_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Documents Tab -->
                            <div class="tab-pane fade" id="documents" role="tabpanel">
                                <?php
                                $documents = $pdo->query("
                                SELECT ci.*, cc.name as category_name 
                                FROM content_items ci 
                                LEFT JOIN content_categories cc ON ci.category_id = cc.category_id 
                                WHERE ci.content_type = 'document' 
                                ORDER BY ci.created_at DESC
                            ")->fetchAll();
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-hover content-table">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th>Category</th>
                                                <th>File Size</th>
                                                <th>Audience</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($documents as $doc): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($doc['title']) ?>
                                                        <?php if ($doc['is_featured']): ?>
                                                            <span class="badge badge-featured ms-1">Featured</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $doc['category_name'] ?: 'Uncategorized' ?></td>
                                                    <td><?= $doc['file_size'] ?: 'N/A' ?></td>
                                                    <td><span class="badge bg-info"><?= $doc['target_audience'] ?></span></td>
                                                    <td>
                                                        <span class="badge bg-<?= $doc['is_active'] ? 'success' : 'secondary' ?>">
                                                            <?= $doc['is_active'] ? 'Active' : 'Inactive' ?>
                                                        </span>
                                                    </td>
                                                    <td class="action-buttons">
                                                        <a href="edit_content.php?id=<?= $doc['content_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_content.php?id=<?= $doc['content_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Podcasts Tab -->
                            <div class="tab-pane fade" id="podcasts" role="tabpanel">
                                <?php
                                $podcasts = $pdo->query("
                                SELECT ci.*, cc.name as category_name 
                                FROM content_items ci 
                                LEFT JOIN content_categories cc ON ci.category_id = cc.category_id 
                                WHERE ci.content_type = 'podcast' 
                                ORDER BY ci.created_at DESC
                            ")->fetchAll();
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-hover content-table">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th>Category</th>
                                                <th>Duration</th>
                                                <th>Audience</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($podcasts as $podcast): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($podcast['title']) ?>
                                                        <?php if ($podcast['is_featured']): ?>
                                                            <span class="badge badge-featured ms-1">Featured</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= $podcast['category_name'] ?: 'Uncategorized' ?></td>
                                                    <td><?= $podcast['duration'] ?: 'N/A' ?></td>
                                                    <td><span class="badge bg-info"><?= $podcast['target_audience'] ?></span></td>
                                                    <td>
                                                        <span class="badge bg-<?= $podcast['is_active'] ? 'success' : 'secondary' ?>">
                                                            <?= $podcast['is_active'] ? 'Active' : 'Inactive' ?>
                                                        </span>
                                                    </td>
                                                    <td class="action-buttons">
                                                        <a href="edit_content.php?id=<?= $podcast['content_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_content.php?id=<?= $podcast['content_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Stories Tab -->
                            <div class="tab-pane fade" id="stories" role="tabpanel">
                                <?php
                                $stories = $pdo->query("
                                SELECT * FROM success_stories 
                                ORDER BY created_at DESC
                            ")->fetchAll();
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-hover content-table">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th>Author</th>
                                                <th>Role</th>
                                                <th>Audience</th>
                                                <th>Views</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($stories as $story): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($story['title']) ?>
                                                        <?php if ($story['featured']): ?>
                                                            <span class="badge badge-featured ms-1">Featured</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= htmlspecialchars($story['author_name']) ?></td>
                                                    <td><?= htmlspecialchars($story['author_role']) ?></td>
                                                    <td><span class="badge bg-info"><?= $story['target_audience'] ?></span></td>
                                                    <td><?= $story['views_count'] ?></td>
                                                    <td>
                                                        <span class="badge bg-<?= $story['is_approved'] ? 'success' : 'warning' ?>">
                                                            <?= $story['is_approved'] ? 'Approved' : 'Pending' ?>
                                                        </span>
                                                    </td>
                                                    <td class="action-buttons">
                                                        <a href="edit_story.php?id=<?= $story['story_id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="delete_story.php?id=<?= $story['story_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                        <?php if (!$story['is_approved']): ?>
                                                            <a href="approve_story.php?id=<?= $story['story_id'] ?>" class="btn btn-sm btn-outline-success">
                                                                <i class="fas fa-check"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<?php include 'Footer.php'; ?>

<!-- Toastr Messages Display -->
<?php if (isset($toastr)): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "timeOut": "3000",
        "extendedTimeOut": "1000"
    };
    toastr["<?= $toastr['type'] ?>"]("<?= $toastr['message'] ?>");
});
</script>
<?php endif; ?>