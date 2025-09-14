<?php
session_start();
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'];
    $id = $_POST['id'];
    
    if ($type === 'content') {
        $stmt = $pdo->prepare("UPDATE content_items SET views_count = views_count + 1 WHERE content_id = ?");
        $stmt->execute([$id]);
    } elseif ($type === 'story') {
        $stmt = $pdo->prepare("UPDATE success_stories SET views_count = views_count + 1 WHERE story_id = ?");
        $stmt->execute([$id]);
    }
    
    echo 'OK';
}
?>