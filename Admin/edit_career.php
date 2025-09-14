<?php
ob_start();
$title = "Edit Career - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: careers.php");
    exit();
}

// Fetch career details
$stmt = $pdo->prepare("SELECT * FROM Careers WHERE career_id = ?");
$stmt->execute([$id]);
$career = $stmt->fetch();

if (!$career) {
    header("Location: careers.php");
    exit();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title_career = trim($_POST['title']);
    $domain = trim($_POST['domain']);
    $description = trim($_POST['description']);
    $skills_required = trim($_POST['skills_required']);
    $avg_salary = trim($_POST['avg_salary']);
    $job_demand_level = $_POST['job_demand_level'];
    $target_user_type = $_POST['target_user_type'];

    // Handle image upload
    $career_image = $career['career_image']; // Keep existing image by default
    if (!empty($_FILES['career_image']['name'])) {
        $uploadDir = 'uploads/careers/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $fileName = time() . '_' . basename($_FILES['career_image']['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['career_image']['tmp_name'], $targetFile)) {
            $career_image = $targetFile;
        } else {
            $errors[] = "Failed to upload image.";
        }
    }

    if (empty($title_career) || empty($description) || empty($job_demand_level) || empty($target_user_type)) {
        $errors[] = "Title, Description, Job Demand Level, and Target User Type are required.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE Careers 
            SET title=?, domain=?, description=?, skills_required=?, avg_salary=?, job_demand_level=?, career_image=?, target_user_type=? 
            WHERE career_id=?");
        $stmt->execute([
            $title_career, $domain, $description, $skills_required,
            $avg_salary, $job_demand_level, $career_image, $target_user_type, $id
        ]);

        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => 'Career updated successfully!'
        ];
        header("Location: careers.php");
        exit();
    }
}
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5>Edit Career</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Career Title</label>
                        <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($career['title']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Domain</label>
                        <input type="text" name="domain" class="form-control" value="<?= htmlspecialchars($career['domain']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" required><?= htmlspecialchars($career['description']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Skills Required</label>
                        <textarea name="skills_required" class="form-control" rows="3"><?= htmlspecialchars($career['skills_required']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Average Salary</label>
                        <input type="text" name="avg_salary" class="form-control" value="<?= htmlspecialchars($career['avg_salary']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Job Demand Level</label>
                        <select name="job_demand_level" class="form-select" required>
                            <option value="High" <?= $career['job_demand_level'] == "High" ? "selected" : "" ?>>High</option>
                            <option value="Medium" <?= $career['job_demand_level'] == "Medium" ? "selected" : "" ?>>Medium</option>
                            <option value="Low" <?= $career['job_demand_level'] == "Low" ? "selected" : "" ?>>Low</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Target User Type</label>
                        <select name="target_user_type" class="form-select" required>
                            <option value="">-- Select User Type --</option>
                            <option value="Student" <?= $career['target_user_type'] == "Student" ? "selected" : "" ?>>Student</option>
                            <option value="Graduate" <?= $career['target_user_type'] == "Graduate" ? "selected" : "" ?>>Graduate</option>
                            <option value="Professional" <?= $career['target_user_type'] == "Professional" ? "selected" : "" ?>>Professional</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Career Image</label>
                        <?php if (!empty($career['career_image'])): ?>
                            <div class="mb-2">
                                <img src="<?= $career['career_image'] ?>" alt="Career Image" width="120">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="career_image" class="form-control" accept="image/*">
                        <small class="text-muted">Leave blank to keep existing image.</small>
                    </div>
                    <button type="submit" class="btn btn-success">Update</button>
                    <a href="careers.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>

<?php if (isset($_SESSION['toastr'])): ?>
<script>
toastr.options = {
    "closeButton": true,
    "progressBar": true,
    "positionClass": "toast-top-right",
    "timeOut": "3000"
};
toastr["<?= $_SESSION['toastr']['type'] ?>"]("<?= $_SESSION['toastr']['message'] ?>");
</script>
<?php unset($_SESSION['toastr']); endif; ?>
