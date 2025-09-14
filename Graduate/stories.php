<?php
require_once '../config.php';

// Fetch all approved stories (both admin and reviewed user stories)
$stmt = $pdo->query("SELECT * FROM success_stories WHERE is_approved=1 ORDER BY created_at DESC");
$stories = $stmt->fetchAll();
?>

<h2>Success Stories</h2>

<?php if (count($stories) > 0): ?>
    <?php foreach ($stories as $story): ?>
        <div class="story-card" style="border:1px solid #ccc; padding:15px; margin-bottom:15px;">
            <h3><?= htmlspecialchars($story['title']) ?></h3>
            <p><?= nl2br(htmlspecialchars($story['content'])) ?></p>
            <small>
                By: <?= htmlspecialchars($story['author_name'] ?? 'Admin') ?> 
                (<?= htmlspecialchars($story['author_role'] ?? 'Admin') ?>)
            </small>
            <?php if(!empty($story['author_image'])): ?>
                <div>
                    <img src="<?= htmlspecialchars($story['author_image']) ?>" alt="Author Image" style="width:80px; height:80px; border-radius:50%;">
                </div>
            <?php endif; ?>
            <hr>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>No stories available yet.</p>
<?php endif; ?>
