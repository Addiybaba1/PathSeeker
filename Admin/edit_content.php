<?php
ob_start();
$title = "Edit Content - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$content_id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM content_items WHERE content_id = ?");
$stmt->execute([$content_id]);
$content = $stmt->fetch();

if (!$content) {
    $_SESSION['toastr'] = ['type' => 'error', 'message' => 'Content not found!'];
    header("Location: content_management.php");
    exit();
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM content_categories ORDER BY name")->fetchAll();

$errors = [];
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
    
    $file_path = $content['file_path'];
    $thumbnail_path = $content['thumbnail_path'];

    // File upload handling
    if (!empty($_FILES['content_file']['name'])) {
        $uploadDir = '../uploads/content/';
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
            UPDATE content_items 
            SET title=?, description=?, content_type=?, category_id=?, file_path=?, external_url=?, 
                thumbnail_path=?, duration=?, target_audience=?, is_featured=?, is_active=?, updated_at=NOW() 
            WHERE content_id=?
        ");
        
        $stmt->execute([
            $title, $description, $content_type, $category_id, $file_path, $external_url,
            $thumbnail_path, $duration, $target_audience, $is_featured, $is_active, $content_id
        ]);

        $_SESSION['toastr'] = ['type' => 'success', 'message' => 'Content updated successfully!'];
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
                    <h5><i class="fas fa-edit me-2"></i>Edit Content</h5>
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
                        <!-- Reuse same fields as add_content.php but pre-filled -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Content Type *</label>
                                    <select name="content_type" class="form-select" required onchange="toggleFields()">
                                        <option value="video" <?= $content['content_type']=='video'?'selected':'' ?>>Video</option>
                                        <option value="document" <?= $content['content_type']=='document'?'selected':'' ?>>Document</option>
                                        <option value="podcast" <?= $content['content_type']=='podcast'?'selected':'' ?>>Podcast</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Category</label>
                                    <select name="category_id" class="form-select">
                                        <option value="">-- Select Category --</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?= $category['category_id'] ?>" 
                                                <?= $content['category_id']==$category['category_id']?'selected':'' ?>>
                                                <?= htmlspecialchars($category['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($content['title']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($content['description']) ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Target Audience</label>
                                <select name="target_audience" class="form-select">
                                    <option value="All" <?= $content['target_audience']=='All'?'selected':'' ?>>All Users</option>
                                    <option value="Student" <?= $content['target_audience']=='Student'?'selected':'' ?>>Students</option>
                                    <option value="Graduate" <?= $content['target_audience']=='Graduate'?'selected':'' ?>>Graduates</option>
                                    <option value="Professional" <?= $content['target_audience']=='Professional'?'selected':'' ?>>Professionals</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3" id="durationField" style="display:none;">
                                    <label class="form-label">Duration</label>
                                    <input type="text" name="duration" class="form-control" value="<?= htmlspecialchars($content['duration']) ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Content File (leave blank to keep old)</label>
                            <input type="file" name="content_file" class="form-control">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">External URL</label>
                            <input type="url" name="external_url" class="form-control" value="<?= htmlspecialchars($content['external_url']) ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Thumbnail</label>
                            <input type="file" name="thumbnail" class="form-control">
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" <?= $content['is_featured']?'checked':'' ?>>
                            <label class="form-check-label" for="is_featured">Featured</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= $content['is_active']?'checked':'' ?>>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>

                        <button type="submit" class="btn btn-success">Update Content</button>
                        <a href="content_management.php" class="btn btn-secondary">Cancel</a>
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
toggleFields();
</script>
