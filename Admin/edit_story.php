<?php
ob_start();
$title = "Edit Success Story - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: content_management.php");
    exit();
}

$story_id = $_GET['id'];
$errors = [];

// Get story data
$stmt = $pdo->prepare("SELECT * FROM success_stories WHERE story_id = ?");
$stmt->execute([$story_id]);
$story = $stmt->fetch();

if (!$story) {
    $_SESSION['toastr'] = [
        'type' => 'error',
        'message' => 'Story not found!'
    ];
    header("Location: content_management.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $author_name = trim($_POST['author_name']);
    $author_role = trim($_POST['author_role']);
    $target_audience = $_POST['target_audience'];
    $is_approved = isset($_POST['is_approved']) ? 1 : 0;
    $featured = isset($_POST['featured']) ? 1 : 0;

    // Handle author image upload
    $author_image = $story['author_image'];
    if (!empty($_FILES['author_image']['name'])) {
        $uploadDir = 'uploads/authors/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileName = time() . '_' . basename($_FILES['author_image']['name']);
        $targetFile = $uploadDir . $fileName;

        // Check if image file is a actual image
        $check = getimagesize($_FILES['author_image']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['author_image']['tmp_name'], $targetFile)) {
                // Delete old image if exists
                if ($author_image && file_exists("$author_image")) {
                    unlink("$author_image");
                }
                $author_image = 'uploads/authors/' . $fileName;
            } else {
                $errors[] = "Failed to upload author image.";
            }
        } else {
            $errors[] = "File is not an image.";
        }
    }

    if (empty($title) || empty($content) || empty($author_name)) {
        $errors[] = "Title, Content, and Author Name are required.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE success_stories 
            SET title = ?, content = ?, author_name = ?, author_role = ?, author_image = ?, 
                target_audience = ?, is_approved = ?, featured = ?, updated_at = NOW() 
            WHERE story_id = ?");
        
        $stmt->execute([
            $title, $content, $author_name, $author_role, $author_image, 
            $target_audience, $is_approved, $featured, $story_id
        ]);

        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => 'Success story updated successfully!'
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
                    <h5><i class="fas fa-edit me-2"></i>Edit Success Story</h5>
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
                                    <label class="form-label">Story Title *</label>
                                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($story['title']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Target Audience</label>
                                    <select name="target_audience" class="form-select">
                                        <option value="All" <?= $story['target_audience'] === 'All' ? 'selected' : '' ?>>All Users</option>
                                        <option value="Student" <?= $story['target_audience'] === 'Student' ? 'selected' : '' ?>>Students</option>
                                        <option value="Graduate" <?= $story['target_audience'] === 'Graduate' ? 'selected' : '' ?>>Graduates</option>
                                        <option value="Professional" <?= $story['target_audience'] === 'Professional' ? 'selected' : '' ?>>Professionals</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Story Content *</label>
                            <textarea name="content" class="form-control" rows="8" required><?= htmlspecialchars($story['content']) ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Author Name *</label>
                                    <input type="text" name="author_name" class="form-control" value="<?= htmlspecialchars($story['author_name']) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Author Role/Position</label>
                                    <input type="text" name="author_role" class="form-control" value="<?= htmlspecialchars($story['author_role']) ?>" placeholder="e.g., Software Engineer, Student, etc.">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Author Image</label>
                                    <input type="file" name="author_image" class="form-control" accept="image/*">
                                    <?php if ($story['author_image']): ?>
                                        <div class="mt-2">
                                            <img src="<?= $story['author_image'] ?>" alt="Author" style="width: 60px; height: 60px; object-fit: cover; border-radius: 50%;">
                                            <small class="text-muted d-block">Current image</small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_approved" id="is_approved" <?= $story['is_approved'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_approved">Approved</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="featured" id="featured" <?= $story['featured'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="featured">Featured Story</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i>Update Story
                            </button>
                            <a href="content_management.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>