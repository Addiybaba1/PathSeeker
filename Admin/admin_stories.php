<?php
ob_start();
require_once '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    header("Location: ../login.php");
    exit();
}

$success = $error = "";

// Handle Approve / Reject actions
if (isset($_GET['action'], $_GET['id'])) {
    $id = intval($_GET['id']);
    if ($_GET['action'] === 'approve') {
        $stmt = $pdo->prepare("UPDATE user_story_submissions SET is_reviewed=1 WHERE submission_id=?");
        if ($stmt->execute([$id])) $success = "Story approved successfully!";
        else $error = "Failed to approve story.";
    } elseif ($_GET['action'] === 'reject') {
        $stmt = $pdo->prepare("DELETE FROM user_story_submissions WHERE submission_id=?");
        if ($stmt->execute([$id])) $success = "Story rejected and deleted!";
        else $error = "Failed to reject story.";
    }
}

// Fetch all pending user-submitted stories
$storyStmt = $pdo->query("SELECT submission_id, title, content, author_name, author_role, author_image, created_at FROM user_story_submissions WHERE is_reviewed=0 ORDER BY created_at DESC");
$stories = $storyStmt->fetchAll();
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-lg-12 mx-auto">

            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-tasks me-2"></i>Pending User Stories</h5>
                </div>
                <div class="card-body">
                    <?php if(count($stories) > 0): ?>
                        <?php foreach($stories as $story): ?>
                            <div class="story-card mb-3 p-3 border rounded d-flex align-items-start justify-content-between">
                                <div class="d-flex align-items-start">
                                    <?php if(!empty($story['author_image'])): ?>
                                        <img src="../Graduate/<?= htmlspecialchars($story['author_image']) ?>" alt="Author Image" style="width:60px; height:60px; border-radius:50%; margin-right:15px;">
                                    <?php endif; ?>
                                    <div>
                                        <h5><?= htmlspecialchars($story['title']) ?></h5>
                                        <p><?= nl2br(htmlspecialchars($story['content'])) ?></p>
                                        <small>
                                            By: <?= htmlspecialchars($story['author_name']) ?> 
                                            (<?= htmlspecialchars($story['author_role']) ?>) | 
                                            <?= date('d M, Y', strtotime($story['created_at'])) ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <a href="?action=approve&id=<?= $story['submission_id'] ?>" class="btn btn-success btn-sm mb-1">Approve</a>
                                    <a href="?action=reject&id=<?= $story['submission_id'] ?>" class="btn btn-danger btn-sm mb-1" onclick="return confirm('Are you sure you want to reject this story?');">Reject</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No pending stories at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>

<script>
    <?php if($success): ?>
        toastr.success("<?= addslashes($success) ?>");
    <?php endif; ?>
    <?php if($error): ?>
        toastr.error("<?= addslashes($error) ?>");
    <?php endif; ?>
</script>
