<?php
include '../config.php';
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if ($id) {
    $stmt = $pdo->prepare("DELETE FROM Users WHERE user_id = ?");
    $stmt->execute([$id]);
}
$_SESSION['toastr'] = [
    'type' => 'error',
    'message' => 'User deleted successfully!'
];
header("Location: users.php");
exit();
