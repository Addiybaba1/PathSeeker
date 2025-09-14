<?php
include '../config.php';
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$content_id = (int) ($_GET['id'] ?? 0);

if ($content_id > 0) {
    $stmt = $pdo->prepare("DELETE FROM content_items WHERE content_id = ?");
    $stmt->execute([$content_id]);

    $_SESSION['toastr'] = ['type' => 'success', 'message' => 'Content deleted successfully!'];
} else {
    $_SESSION['toastr'] = ['type' => 'error', 'message' => 'Invalid content ID!'];
}

header("Location: content_management.php");
exit();
