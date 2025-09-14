<?php
include '../config.php';
session_start();
if(!isset($_SESSION['logged_in'])) {
    header("Location: ../login.php");
    exit();
}

$quiz_id = $_GET['id'] ?? null;
if(!$quiz_id){
    header("Location: quizzes.php");
    exit();
}

// Delete quiz
$stmt = $pdo->prepare("DELETE FROM Quizzes WHERE quiz_id=?");
$stmt->execute([$quiz_id]);

$_SESSION['toastr'] = ['type'=>'success','message'=>'Quiz deleted successfully!'];
header("Location: quizzes.php");
exit();
