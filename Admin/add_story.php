<?php
ob_start();
$title = "Add Success Story - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $author_name = trim($_POST['author_name']);
    $author_role = "Admin";
    $target_audience = $_POST['target_audience'];
    $is_approved = isset($_POST['is_approved']) ? 1 : 0;
    $featured = isset($_POST['featured']) ? 1 : 0;
    $author_image = null;
    if (!empty($_FILES['author_image']['name'])) {
        $uploadDir = 'uploads/authors/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileName = time() . '_' . basename($_FILES['author_image']['name']);
        $targetFile = $uploadDir . $fileName;
        $check = getimagesize($_FILES['author_image']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['author_image']['tmp_name'], $targetFile)) {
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
        $stmt = $pdo->prepare("INSERT INTO success_stories 
            (title, content, author_name, author_role, author_image, target_audience, is_approved, featured) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $title, $content, $author_name, $author_role, $author_image, 
            $target_audience, $is_approved, $featured
        ]);

        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => 'Success story added successfully!'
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
                    <h5><i class="fas fa-plus me-2"></i>Add Success Story</h5>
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
                                    <input type="text" name="title" class="form-control" required>
                                </div>
                            </div>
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
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Story Content *</label>
                            <textarea name="content" class="form-control" rows="8" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Author Name *</label>
                                    <input type="text" name="author_name" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">Author Image</label>
                                    <input type="file" name="author_image" class="form-control" accept="image/*">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_approved" id="is_approved" checked>
                                    <label class="form-check-label" for="is_approved">Approved</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="featured" id="featured">
                                    <label class="form-check-label" for="featured">Featured Story</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save me-1"></i>Save Story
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