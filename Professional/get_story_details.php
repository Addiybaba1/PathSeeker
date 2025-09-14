<?php
require_once '../config.php';

if (isset($_GET['id'])) {
    $storyId = $_GET['id'];
    
    $stmt = $pdo->prepare("
        SELECT title, content, author_name, author_role, author_image, target_audience, created_at
        FROM user_story_submissions
        WHERE submission_id = ?
    ");
    $stmt->execute([$storyId]);
    $story = $stmt->fetch();
    
    if ($story) {
        echo '<div class="story-details">';
        
        echo '<div class="d-flex align-items-center mb-4">';
        if (!empty($story['author_image'])) {
            echo '<img src="' . htmlspecialchars($story['author_image']) . '" class="author-img me-3" alt="Author">';
        }
        echo '<div>';
        echo '<h6 class="mb-0">' . htmlspecialchars($story['author_name'] ?? 'Anonymous') . '</h6>';
        echo '<small class="text-muted">' . htmlspecialchars($story['author_role'] ?? 'User') . '</small>';
        echo '</div>';
        echo '</div>';
        
        echo '<span class="badge bg-info mb-3">' . htmlspecialchars($story['target_audience']) . '</span>';
        echo '<h3 class="mb-4">' . htmlspecialchars($story['title']) . '</h3>';
        
        if (!empty($story['education_path'])) {
            echo '<div class="mb-4">';
            echo '<h5><i class="fas fa-graduation-cap me-2"></i>Educational Path</h5>';
            echo '<p>' . nl2br(htmlspecialchars($story['education_path'])) . '</p>';
            echo '</div>';
        }
        
        if (!empty($story['challenges'])) {
            echo '<div class="mb-4">';
            echo '<h5><i class="fas fa-exclamation-triangle me-2"></i>Challenges</h5>';
            echo '<p>' . nl2br(htmlspecialchars($story['challenges'])) . '</p>';
            echo '</div>';
        }
        
        echo '<div class="mb-4">';
        echo '<h5><i class="fas fa-book-open me-2"></i>Full Story</h5>';
        echo '<p>' . nl2br(htmlspecialchars($story['content'])) . '</p>';
        echo '</div>';
        
        if (!empty($story['outcome'])) {
            echo '<div class="mb-4">';
            echo '<h5><i class="fas fa-trophy me-2"></i>Outcome</h5>';
            echo '<p>' . nl2br(htmlspecialchars($story['outcome'])) . '</p>';
            echo '</div>';
        }
        
        echo '<small class="text-muted">Posted on: ' . date('d M, Y', strtotime($story['created_at'])) . '</small>';
        echo '</div>';
    } else {
        echo '<p>Story not found.</p>';
    }
} else {
    echo '<p>Invalid request.</p>';
}
?>