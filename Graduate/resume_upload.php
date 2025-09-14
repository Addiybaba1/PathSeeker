<?php

require_once '../config.php';
session_start();

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(403);
    exit("Unauthorized");
}
$user_id = $_SESSION['user_id'];

$maxSize = 5 * 1024 * 1024;
$allowed = ['pdf','doc','docx'];

$action = $_POST['action'] ?? '';

if ($action === 'upload') {
    if (empty($_FILES['resume']['name'])) {
        $_SESSION['flash_error'] = "No file selected.";
        header("Location: dashboard.php");
        exit;
    }

    $file = $_FILES['resume'];
    if ($file['size'] > $maxSize) {
        $_SESSION['flash_error'] = "File too large. Max 5MB allowed.";
        header("Location: dashboard.php");
        exit;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        $_SESSION['flash_error'] = "Invalid file type. Only PDF/DOC/DOCX allowed.";
        header("Location: dashboard.php");
        exit;
    }

    $targetDir ='uploads/resumes/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0775, true);

    $fileName = $user_id . '_' . time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/','_', $file['name']);
    $targetPath = $targetDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $stmt = $pdo->prepare("UPDATE users SET resume_path = ? WHERE user_id = ?");
        $stmt->execute([$fileName, $user_id]);
        $_SESSION['flash_success'] = "Resume uploaded successfully.";
    } else {
        $_SESSION['flash_error'] = "Failed to upload resume.";
    }
    header("Location: dashboard.php");
    exit;
}

if ($action === 'delete') {
    $stmt = $pdo->prepare("SELECT resume_path FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    if ($row && $row['resume_path']) {
        $file = 'uploads/resumes/' . $row['resume_path'];
        if (file_exists($file)) @unlink($file);
    }
    $pdo->prepare("UPDATE users SET resume_path = NULL WHERE user_id = ?")->execute([$user_id]);
    $_SESSION['flash_success'] = "Resume removed.";
    header("Location: dashboard.php");
    exit;
}

// default
header("Location: dashboard.php");
exit;
