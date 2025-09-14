<?php
require_once '../config.php';
session_start();

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(403); exit("Unauthorized");
}
$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'share') {
    $content_id = (int)($_POST['content_id'] ?? 0);
    $shared_with = trim($_POST['shared_with'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$content_id || filter_var($shared_with, FILTER_VALIDATE_EMAIL) === false) {
        $_SESSION['flash_error'] = "Invalid content or recipient email.";
        header("Location: dashboard.php");
        exit;
    }

    // ensure content exists
    $check = $pdo->prepare("SELECT content_id, title FROM content_items WHERE content_id = ?");
    $check->execute([$content_id]);
    if (!$check->fetch()) {
        $_SESSION['flash_error'] = "Content not found.";
        header("Location: dashboard.php");
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO shared_content (user_id, content_id, shared_with, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $content_id, $shared_with, $message]);

    // Optional: send email (may not be configured on your server)
    // $contentTitle = $check->fetch()['title'];
    // $subject = "Content shared with you: {$contentTitle}";
    // $body = "Hi,\n\nA user shared content with you: {$contentTitle}\n\nMessage:\n{$message}\n\nVisit: https://yourdomain.com/content.php?id={$content_id}";
    // @mail($shared_with, $subject, $body);

    $_SESSION['flash_success'] = "Content shared with {$shared_with}.";
    header("Location: dashboard.php");
    exit;
}

header("Location: dashboard.php");
exit;
