<?php
// notes_action.php
require_once '../config.php';
session_start();

if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
    http_response_code(403); exit("Unauthorized");
}
$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'create') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if ($title === '' || $content === '') {
        $_SESSION['flash_error'] = "Title & Content required.";
        header("Location: dashboard.php");
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO notes (user_id, title, content) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $title, $content]);
    $_SESSION['flash_success'] = "Note added.";
    header("Location: dashboard.php");
    exit;
}

if ($action === 'update') {
    $note_id = (int)($_POST['note_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (!$note_id || $title === '' || $content === '') {
        $_SESSION['flash_error'] = "Invalid request.";
        header("Location: dashboard.php");
        exit;
    }
    // ensure owner
    $check = $pdo->prepare("SELECT user_id FROM notes WHERE note_id = ?");
    $check->execute([$note_id]);
    $r = $check->fetch();
    if (!$r || $r['user_id'] != $user_id) {
        $_SESSION['flash_error'] = "Not authorized.";
        header("Location: dashboard.php");
        exit;
    }
    $stmt = $pdo->prepare("UPDATE notes SET title = ?, content = ? WHERE note_id = ?");
    $stmt->execute([$title, $content, $note_id]);
    $_SESSION['flash_success'] = "Note updated.";
    header("Location: dashboard.php");
    exit;
}

if ($action === 'delete') {
    $note_id = (int)($_POST['note_id'] ?? 0);
    if (!$note_id) {
        $_SESSION['flash_error'] = "Invalid request.";
        header("Location: dashboard.php");
        exit;
    }
    // ensure owner
    $check = $pdo->prepare("SELECT user_id FROM notes WHERE note_id = ?");
    $check->execute([$note_id]);
    $r = $check->fetch();
    if (!$r || $r['user_id'] != $user_id) {
        $_SESSION['flash_error'] = "Not authorized.";
        header("Location: dashboard.php");
        exit;
    }
    $pdo->prepare("DELETE FROM notes WHERE note_id = ?")->execute([$note_id]);
    $_SESSION['flash_success'] = "Note deleted.";
    header("Location: dashboard.php");
    exit;
}

header("Location: dashboard.php");
exit;
