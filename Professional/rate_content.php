    <?php
session_start();
include '../config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content_id = $_POST['id'];
    $content_type = $_POST['type'];
    $rating = $_POST['rating'];
    $user_id = $_SESSION['user_id'];

    // Check if user already rated this content
    $stmt = $pdo->prepare("SELECT * FROM content_ratings WHERE user_id = ? AND content_id = ? AND content_type = ?");
    $stmt->execute([$user_id, $content_id, $content_type]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Update existing rating
        $stmt = $pdo->prepare("UPDATE content_ratings SET rating = ? WHERE user_id = ? AND content_id = ? AND content_type = ?");
        $stmt->execute([$rating, $user_id, $content_id, $content_type]);
    } else {
        // Insert new rating
        $stmt = $pdo->prepare("INSERT INTO content_ratings (user_id, content_id, content_type, rating) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $content_id, $content_type, $rating]);
    }

    // Get new average and count
    $stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM content_ratings WHERE content_id = ? AND content_type = ?");
    $stmt->execute([$content_id, $content_type]);
    $result = $stmt->fetch();

    echo json_encode([
        'success' => true,
        'new_avg' => round($result['avg_rating'], 1),
        'new_count' => $result['count']
    ]);
}
?>