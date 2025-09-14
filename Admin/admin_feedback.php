<?php
ob_start();
$title = "User Feedback Management - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Handle status update & admin response
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_id'])) {
    $feedback_id = (int)$_POST['feedback_id'];
    $status = $_POST['status'];
    $admin_response = trim($_POST['admin_response']);

    $stmt = $pdo->prepare("UPDATE user_feedback SET status=?, admin_response=? WHERE feedback_id=?");
    $stmt->execute([$status, $admin_response, $feedback_id]);

    $_SESSION['toastr'] = [
        'type' => 'success',
        'message' => "Feedback updated successfully!"
    ];
    header("Location: admin_feedback.php");
    exit();
}

// Fetch all feedbacks
$stmt = $pdo->query("SELECT uf.*, u.full_name FROM user_feedback uf 
                     JOIN users u ON uf.user_id = u.user_id 
                     ORDER BY uf.created_at DESC");
$feedbacks = $stmt->fetchAll();


// Mark feedback as read when admin views it
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $feedback_id = intval($_GET['mark_read']);
    
    $mark_read_sql = "UPDATE user_feedback SET admin_notified = TRUE WHERE feedback_id = ?";
    $mark_read_stmt = $pdo->prepare($mark_read_sql);
    $mark_read_stmt->execute([$feedback_id]);
    
    // Redirect to avoid parameter in URL on refresh
    header("Location: admin_feedback.php");
    exit();
}

// Mark all as read functionality
if (isset($_POST['mark_all_read'])) {
    $mark_all_read_sql = "UPDATE user_feedback SET admin_notified = TRUE WHERE admin_notified = FALSE";
    $mark_all_read_stmt = $pdo->prepare($mark_all_read_sql);
    $mark_all_read_stmt->execute();
    
    // Redirect to refresh the page
    header("Location: admin_feedback.php");
    exit();
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h3><i class="bx bx-message-square-detail me-2"></i>User Feedback Management</h3>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>User</th>
                                <th>Type</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Admin Response</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($feedbacks): ?>
                                <?php foreach ($feedbacks as $fb): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($fb['full_name']) ?></td>
                                        <td><?= $fb['type'] ?></td>
                                        <td><?= htmlspecialchars($fb['title']) ?></td>
                                        <td><?= htmlspecialchars($fb['content']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $fb['status'] == 'Reviewed' ? 'warning' : ($fb['status'] == 'Resolved' ? 'success' : 'danger') ?>">
                                                <?= $fb['status'] ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($fb['admin_response'] ?? '') ?></td>
                                        <td>
                                            <form method="POST" class="d-flex flex-column gap-1">
                                                <input type="hidden" name="feedback_id" value="<?= $fb['feedback_id'] ?>">
                                                <select name="status" class="form-select form-select-sm">
                                                    <option value="Pending" <?= $fb['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                    <option value="Reviewed" <?= $fb['status'] == 'Reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                                    <option value="Resolved" <?= $fb['status'] == 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                                                </select>
                                                    <textarea name="admin_response" class="form-control form-control-sm mt-1" placeholder="Add admin response"><?= htmlspecialchars($fb['admin_response'] ?? '') ?></textarea>
                                                    <button type="submit" class="btn btn-sm btn-primary mt-1">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">No feedback found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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