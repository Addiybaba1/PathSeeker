<?php
$title = "Edit Content Category - PathSeeker";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$category_id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM content_categories WHERE category_id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

if (!$category) {
    $_SESSION['error'] = "Category not found!";
    header("Location: content_categories.php");
    exit();
}

// Update category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $description = trim($_POST['description']);

    if ($name !== "" && $type !== "") {
        $stmt = $pdo->prepare("UPDATE content_categories SET name=?, type=?, description=? WHERE category_id=?");
        $stmt->execute([$name, $type, $description, $category_id]);

        $_SESSION['success'] = "Category updated successfully!";
        header("Location: content_categories.php");
        exit();
    } else {
        $_SESSION['error'] = "Category name and type are required!";
    }
}
?>

<div class="container mt-4">
    <h2>Edit Category</h2>
    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Category Name</label>
            <input type="text" class="form-control" name="name" id="name"
                   value="<?= htmlspecialchars($category['name']) ?>" required>
        </div>
        <div class="mb-3">
            <label for="type" class="form-label">Content Type</label>
            <select class="form-control" name="type" id="type" required>
                <option value="video" <?= $category['type'] === 'video' ? 'selected' : '' ?>>Video</option>
                <option value="document" <?= $category['type'] === 'document' ? 'selected' : '' ?>>Document</option>
                <option value="podcast" <?= $category['type'] === 'podcast' ? 'selected' : '' ?>>Podcast</option>
                <option value="story" <?= $category['type'] === 'story' ? 'selected' : '' ?>>Story</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" name="description" id="description"><?= htmlspecialchars($category['description']) ?></textarea>
        </div>
        <button type="submit" name="update_category" class="btn btn-success">Update Category</button>
        <a href="content_categories.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
<?php include 'Footer.php'; ?>