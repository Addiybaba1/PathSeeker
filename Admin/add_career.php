<?php
ob_start();
$title = "Add Career - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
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
    $target_user_type = $_POST['target_user_type']; // NEW FIELD

    // Handle career image upload
    $career_image = null;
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
        $errors[] = "Title, Description, Demand Level, and Target User Type are required.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO Careers 
            (title, domain, description, skills_required, avg_salary, job_demand_level, career_image, target_user_type) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $title_career, $domain, $description, $skills_required,
            $avg_salary, $job_demand_level, $career_image, $target_user_type
        ]);

        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => 'Career added successfully!'
        ];
        header("Location: careers.php");
        exit();
    }
}
?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header"><h5>Add New Career</h5></div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Career Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Domain</label>
                        <input type="text" name="domain" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Skills Required</label>
                        <textarea name="skills_required" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Average Salary</label>
                        <input type="text" name="avg_salary" class="form-control" placeholder="$50,000 / year">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Job Demand Level</label>
                        <select name="job_demand_level" class="form-select" required>
                            <option value="High">High</option>
                            <option value="Medium">Medium</option>
                            <option value="Low">Low</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Target User Type</label>
                        <select name="target_user_type" class="form-select" required>
                            <option value="">-- Select User Type --</option>
                            <option value="Student">Student</option>
                            <option value="Graduate">Graduate</option>
                            <option value="Professional">Professional</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Career Image</label>
                        <input type="file" name="career_image" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-success">Save</button>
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
