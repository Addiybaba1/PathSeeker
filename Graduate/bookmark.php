<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$content_id = $_POST['id'] ?? null;
$content_type = $_POST['type'] ?? null;

if (!$content_id || !$content_type) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit();
}

// Check if already bookmarked
$check = $pdo->prepare("SELECT * FROM bookmark_content WHERE user_id=? AND content_type=? AND content_id=?");
$check->execute([$user_id, $content_type, $content_id]);

if ($check->rowCount() > 0) {
    // Remove bookmark
    $del = $pdo->prepare("DELETE FROM bookmark_content WHERE user_id=? AND content_type=? AND content_id=?");
    $del->execute([$user_id, $content_type, $content_id]);
    echo json_encode(['status' => 'removed']);
} else {
    // Add bookmark
    $insert = $pdo->prepare("INSERT INTO bookmark_content (user_id, content_type, content_id) VALUES (?, ?, ?)");
    $insert->execute([$user_id, $content_type, $content_id]);
    echo json_encode(['status' => 'added']);
}
