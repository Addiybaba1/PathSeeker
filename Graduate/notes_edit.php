<?php
ob_start();
require_once '../config.php';
include 'Header.php';
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: ../login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$note_id = (int)($_GET['id'] ?? 0);
if (!$note_id) {
    header("Location: ../dashboard.php");
    exit;
}
$stmt = $pdo->prepare("SELECT * FROM notes WHERE note_id = ? AND user_id = ?");
$stmt->execute([$note_id, $user_id]);
$note = $stmt->fetch();
if (!$note) {
    $_SESSION['flash_error'] = "Note not found";
    header("Location: dashboard.php");
    exit;
}

?>
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-12 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-plus me-2"></i>Edit Notes</h5>
                </div>
                <div class="card-body">
                <form method="POST" action="notes_action.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="note_id" value="<?= $note['note_id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input name="title" class="form-control" value="<?= htmlspecialchars($note['title']) ?>">
                    </div>
                    <div class="mb-3"><label class="form-label">Content</label>
                        <textarea name="content" class="form-control" rows="6"><?= htmlspecialchars($note['content']) ?></textarea>
                    </div>
                    <button class="btn btn-primary">Save</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'Footer.php'; ?>