<?php
ob_start();
$title = "Manage Content Categories - PathSeeker";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $description = trim($_POST['description']);

    if ($name !== "" && $type !== "") {
        $stmt = $pdo->prepare("INSERT INTO content_categories (name, type, description) VALUES (?, ?, ?)");
        $stmt->execute([$name, $type, $description]);

        $_SESSION['success'] = "Category added successfully!";
        header("Location: content_categories.php");
        exit();
    } else {
        $_SESSION['error'] = "Category name and type are required!";
    }
}

// Delete Category
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM content_categories WHERE category_id = ?");
    $stmt->execute([$id]);

    $_SESSION['success'] = "Category deleted successfully!";
    header("Location: content_categories.php");
    exit();
}

// Fetch Categories
$categories = $pdo->query("SELECT * FROM content_categories ORDER BY created_at DESC")->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-12 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-plus me-2"></i>Manage Content Categories</h5>
                </div>
                <div class="card-body">

                    <!-- Add Category Form -->
                    <form method="POST" class="mb-4">
                        <div class="mb-3">
                            <label for="name" class="form-label">Category Name</label>
                            <input type="text" class="form-control" name="name" id="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="type" class="form-label">Content Type</label>
                            <select class="form-control" name="type" id="type" required>
                                <option value="">-- Select Type --</option>
                                <option value="video">Video</option>
                                <option value="document">Document</option>
                                <option value="podcast">Podcast</option>
                                <option value="story">Story</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="description"></textarea>
                        </div>
                        <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                    </form>

                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td><?= $cat['category_id'] ?></td>
                                    <td><?= htmlspecialchars($cat['name']) ?></td>
                                    <td><span class="badge bg-info"><?= ucfirst($cat['type']) ?></span></td>
                                    <td><?= htmlspecialchars($cat['description']) ?></td>
                                    <td><?= $cat['created_at'] ?></td>
                                    <td>
                                        <a href="edit_content_category.php?id=<?= $cat['category_id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?= $cat['category_id'] ?>"
                                            onclick="return confirm('Are you sure?')"
                                            class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

<?php include 'Footer.php'; ?>

<script>
    <?php if (isset($_SESSION['success'])): ?>
        toastr.success("<?= $_SESSION['success'] ?>");
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        toastr.error("<?= $_SESSION['error'] ?>");
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
</script>