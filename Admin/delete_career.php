<?php
include '../config.php';
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if ($id) {
    $stmt = $pdo->prepare("DELETE FROM Careers WHERE career_id = ?");
    $stmt->execute([$id]);
}

$_SESSION['toastr'] = [
    'type' => 'error',
    'message' => 'Career deleted successfully!'
];

header("Location: careers.php");
exit();
