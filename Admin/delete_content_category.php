<?php
include '../config.php';
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$category_id = (int) ($_GET['id'] ?? 0);

if ($category_id > 0) {
    $stmt = $pdo->prepare("DELETE FROM content_categories WHERE category_id = ?");
    $stmt->execute([$category_id]);

    $_SESSION['success'] = "Category deleted successfully!";
} else {
    $_SESSION['error'] = "Invalid category ID!";
}

header("Location: content_categories.php");
exit();
