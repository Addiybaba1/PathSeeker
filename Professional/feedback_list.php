<?php
$title = "User Feedback - PathSeeker";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Admin sees all feedback; User sees only their feedback
if ($user_role === 'Admin') {
    $stmt = $pdo->query("SELECT uf.*, u.full_name FROM user_feedback uf JOIN users u ON uf.user_id=u.user_id ORDER BY created_at DESC");
} else {
    $stmt = $pdo->prepare("SELECT uf.*, u.full_name FROM user_feedback uf JOIN users u ON uf.user_id=u.user_id WHERE uf.user_id=? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
}

$feedbacks = $stmt->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row mb-3">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h3><i class="fas fa-comment-alt me-2"></i>User Feedback</h3>
            <a href="add_feedback.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Add Feedback</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>User</th>
                            <th>Type</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Response</th>
                            <th>Created At</th>
                            <?php if ($user_role === 'Admin') echo "<th>Actions</th>"; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($feedbacks): ?>
                            <?php foreach ($feedbacks as $fb): ?>
                                <tr>
                                    <td><?= htmlspecialchars($fb['full_name']) ?></td>
                                    <td><?= $fb['type'] ?></td>
                                    <td><?= htmlspecialchars($fb['title']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $fb['status'] == 'Reviewed' ? 'warning' : ($fb['status'] == 'Resolved' ? 'success' : 'danger') ?>">
                                            <?= $fb['status'] ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($fb['admin_response']) ?></td>

                                    <td><?= (new DateTime($fb['created_at']))->format('M j, Y H:i') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= $user_role === 'Admin' ? 6 : 5 ?>" class="text-center py-4 text-muted">No feedback found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
<?php unset($_SESSION['toastr']);
endif; ?>