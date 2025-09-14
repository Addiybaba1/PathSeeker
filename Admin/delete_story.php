<?php
ob_start();
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: content_management.php");
    exit();
}

$story_id = $_GET['id'];

// Get story data to delete image
$stmt = $pdo->prepare("SELECT author_image FROM success_stories WHERE story_id = ?");
$stmt->execute([$story_id]);
$story = $stmt->fetch();

if ($story && $story['author_image'] && file_exists($story['author_image'])) {
    unlink($story['author_image']);
}

// Delete story
$stmt = $pdo->prepare("DELETE FROM success_stories WHERE story_id = ?");
$stmt->execute([$story_id]);

$_SESSION['toastr'] = [
    'type' => 'success',
    'message' => 'Success story deleted successfully!'
];

header("Location: content_management.php");
exit();
?>