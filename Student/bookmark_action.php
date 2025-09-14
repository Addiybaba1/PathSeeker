<?php
require_once '../config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(["success" => false, "message" => "Please login to bookmark careers"]);
    exit;
}

$user_id = $_SESSION['user_id'];
$career_id = intval($_POST['career_id'] ?? 0);

if ($career_id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

// Check if already bookmarked
$stmt = $pdo->prepare("SELECT id FROM Bookmarks WHERE user_id = ? AND career_id = ?");
$stmt->execute([$user_id, $career_id]);

if ($stmt->fetch()) {
    // If already exists → remove bookmark
    $delete = $pdo->prepare("DELETE FROM Bookmarks WHERE user_id = ? AND career_id = ?");
    $delete->execute([$user_id, $career_id]);
    echo json_encode(["success" => true, "message" => "Bookmark removed"]);
} else {
    // Otherwise insert new
    $insert = $pdo->prepare("INSERT INTO Bookmarks (user_id, career_id) VALUES (?, ?)");
    $insert->execute([$user_id, $career_id]);
    echo json_encode(["success" => true, "message" => "Career bookmarked"]);
}
