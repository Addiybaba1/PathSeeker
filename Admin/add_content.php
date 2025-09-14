<?php
ob_start();
$title = "Add Content - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = false;

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM content_categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $content_type = $_POST['content_type'];
    $category_id = $_POST['category_id'] ?: null;
    $target_audience = $_POST['target_audience'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $external_url = trim($_POST['external_url']);
    $duration = trim($_POST['duration']);
    
    // File upload handling
    $file_path = null;
    $thumbnail_path = null;
    
    if (!empty($_FILES['content_file']['name'])) {
        $uploadDir = 'uploads/content/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $fileName = time() . '_' . basename($_FILES['content_file']['name']);
        $targetFile = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['content_file']['tmp_name'], $targetFile)) {
            $file_path = 'uploads/content/' . $fileName;
        } else {
            $errors[] = "Failed to upload file.";
        }
    }
    
    if (!empty($_FILES['thumbnail']['name'])) {
        $uploadDir = 'uploads/thumbnails/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $fileName = time() . '_' . basename($_FILES['thumbnail']['name']);
        $targetFile = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $targetFile)) {
            $thumbnail_path = 'uploads/thumbnails/' . $fileName;
        } else {
            $errors[] = "Failed to upload thumbnail.";
        }
    }
    
    if (empty($title)) {
        $errors[] = "Title is required.";
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO content_items 
            (title, description, content_type, category_id, file_path, external_url, 
             thumbnail_path, duration, target_audience, is_featured, is_active, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $title, $description, $content_type, $category_id, $file_path, $external_url,
            $thumbnail_path, $duration, $target_audience, $is_featured, $is_active, $_SESSION['user_id']
        ]);
        
        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => 'Content added successfully!'
        ];
        header("Location: content_management.php");
        exit();
    }
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-12 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-plus me-2"></i>Add New Content</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= $error ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Content Type *</label>
                                    <select name="content_type" class="form-select" required onchange="toggleFields()">
                                        <option value="">-- Select Type --</option>
                                        <option value="video">Video</option>
                                        <option value="document">Document</option>
                                        <option value="podcast">Podcast</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Category</label>
                                    <select name="category_id" class="form-select">
                                        <option value="">-- Select Category --</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?= $category['category_id'] ?>"><?= htmlspecialchars($category['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Target Audience</label>
                                    <select name="target_audience" class="form-select">
                                        <option value="All">All Users</option>
                                        <option value="Student">Students</option>
                                        <option value="Graduate">Graduates</option>
                                        <option value="Professional">Professionals</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3" id="durationField" style="display: none;">
                                    <label class="form-label">Duration</label>
                                    <input type="text" name="duration" class="form-control" placeholder="e.g., 15:30">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Content File</label>
                                    <input type="file" name="content_file" class="form-control" accept=".mp4,.pdf,.doc,.docx,.mp3,.wav">
                                    <small class="text-muted">Max size: 50MB</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">External URL</label>
                                    <input type="url" name="external_url" class="form-control" placeholder="https://...">
                                    <small class="text-muted">Alternative to file upload</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Thumbnail Image</label>
                            <input type="file" name="thumbnail" class="form-control" accept="image/*">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured">
                                    <label class="form-check-label" for="is_featured">Featured Content</label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i>Save Content
                            </button>
                            <a href="content_management.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleFields() {
    const contentType = document.querySelector('select[name="content_type"]').value;
    const durationField = document.getElementById('durationField');
    
    if (contentType === 'video' || contentType === 'podcast') {
        durationField.style.display = 'block';
    } else {
        durationField.style.display = 'none';
    }
}
</script>

<?php include 'Footer.php'; ?>