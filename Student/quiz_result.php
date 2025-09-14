<?php
ob_start();
require '../config.php';
include 'Header.php';
if(!isset($_SESSION['quiz_result'])) {
    header("Location: take_quiz.php");
    exit();
}

$result = $_SESSION['quiz_result'];
unset($_SESSION['quiz_result']);

// Calculate percentage
$percentage = round(($result['score'] / $result['max']) * 100);

// Determine performance message based on percentage
if ($percentage >= 90) {
    $performance = "Outstanding!";
    $message = "You have excellent knowledge in this area. Keep up the great work!";
    $color = "success";
} elseif ($percentage >= 70) {
    $performance = "Good Job!";
    $message = "You have a good understanding of the material. Well done!";
    $color = "primary";
} elseif ($percentage >= 50) {
    $performance = "Not Bad!";
    $message = "You have a basic understanding but there's room for improvement.";
    $color = "warning";
} else {
    $performance = "Needs Improvement";
    $message = "You might want to review the material and try again.";
    $color = "danger";
}
?>

<style>
.result-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.result-header {
    text-align: center;
    margin-bottom: 30px;
    color: #2c3e50;
}

.score-circle {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    margin: 0 auto 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    font-weight: bold;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    position: relative;
    background: conic-gradient(
        var(--score-color) <?= $percentage ?>%,
        #f0f0f0 <?= $percentage ?>% 100%
    );
}

.score-circle::before {
    content: '';
    position: absolute;
    width: 130px;
    height: 130px;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
}

.score-text {
    position: relative;
    z-index: 1;
}

.performance-card {
    text-align: center;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.result-details {
    background-color: #f8f9fa;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #e9ecef;
}

.detail-item:last-child {
    border-bottom: none;
}

.action-buttons {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 30px;
}

.btn-custom {
    padding: 12px 25px;
    border-radius: 50px;
    font-weight: 600;
    transition: all 0.3s;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.btn-custom:hover {
    transform: translateY(-3px);
    box-shadow: 0 6px 15px rgba(0,0,0,0.15);
}

.session-id {
    background-color: #f8f9fa;
    padding: 10px 15px;
    border-radius: 5px;
    font-family: monospace;
    word-break: break-all;
    margin: 15px 0;
}

:root {
    --score-color: <?php 
        if ($percentage >= 90) echo '#28a745'; 
        elseif ($percentage >= 70) echo '#007bff'; 
        elseif ($percentage >= 50) echo '#ffc107'; 
        else echo '#dc3545'; 
    ?>;
}
</style>

<div class="result-container">
    <div class="result-header">
        <h2>Quiz Results</h2>
        <p>See how you performed on your assessment</p>
    </div>
    
    <div class="score-circle">
        <div class="score-text"><?= $result['score'] ?>/<?= $result['max'] ?></div>
    </div>
    
    <div class="performance-card bg-<?= $color ?> text-white">
        <h3><?= $performance ?></h3>
        <p class="mb-0"><?= $message ?></p>
    </div>
    
    <div class="result-details">
        <h4>Result Details</h4>
        <div class="detail-item">
            <span>Total Questions:</span>
            <strong><?= $result['max'] ?></strong>
        </div>
        <div class="detail-item">
            <span>Correct Answers:</span>
            <strong class="text-success"><?= $result['score'] ?></strong>
        </div>
        <div class="detail-item">
            <span>Incorrect Answers:</span>
            <strong class="text-danger"><?= $result['max'] - $result['score'] ?></strong>
        </div>
        <div class="detail-item">
            <span>Percentage:</span>
            <strong><?= $percentage ?>%</strong>
        </div>
    </div>
    
    <div>
        <h5>Session ID (for reference):</h5>
        <div class="session-id"><?= $result['session_id'] ?></div>
    </div>
    
    <div class="action-buttons">
        <a href="my_quizzes.php" class="btn btn-primary btn-custom">Retry Quiz</a>
        <a href="dashboard.php" class="btn btn-secondary btn-custom">Back to Dashboard</a>
        <button onclick="window.print()" class="btn btn-info btn-custom">Print Results</button>
    </div>
</div>

<?php include 'Footer.php'; ?>