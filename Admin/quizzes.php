<?php
$title = "Quiz Management - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Fetch all quizzes
$stmt = $pdo->prepare("SELECT * FROM Quizzes ORDER BY created_at DESC");
$stmt->execute();
$quizzes = $stmt->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row mb-3">
        <div class="col-6">
            <h3><i class="fas fa-question-circle me-2"></i> Quiz Management</h3>
        </div>
        <div class="col-6 text-end">
            <a href="add_quiz.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Quiz</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Type</th>
                            <th>Domain</th>
                            <th>User Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quizzes as $q): ?>
                        <tr>
                            <td><?= htmlspecialchars(substr($q['question_text'],0,50)) ?>...</td>
                            <td><?= htmlspecialchars($q['question_type']) ?></td>
                            <td><?= htmlspecialchars($q['domain']) ?></td>
                            <td><?= htmlspecialchars($q['user_type']) ?></td>
                            <td>
                                <a href="edit_quiz.php?id=<?= $q['quiz_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                <a href="delete_quiz.php?id=<?= $q['quiz_id'] ?>" onclick="return confirm('Are you sure?')" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($quizzes)): ?>
                        <tr>
                            <td colspan="5" class="text-center">No quizzes found.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>

<?php if(isset($_SESSION['toastr'])): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        let type = "<?= $_SESSION['toastr']['type'] ?>"; 
        let message = "<?= $_SESSION['toastr']['message'] ?>";

        toastr[type](message);
    });
</script>
<?php 
unset($_SESSION['toastr']); 
endif; ?>
