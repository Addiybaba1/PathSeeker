<?php
ob_start();
$title = "Dashboard - PathSeeker | Discover What Fits You Best";

require '../config.php';
include 'Header.php';
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_type'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Fetch quizzes for this user type

$group_id = $_GET['group_id'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM Quizzes WHERE quiz_group_id = ? ORDER BY quiz_id ASC");
$stmt->execute([$group_id]);
$quizzes = $stmt->fetchAll();


// On submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_session_id = uniqid("sess_");
    $total_score = 0;
    $max_score = count($quizzes);

    foreach ($quizzes as $quiz) {
        $qid = $quiz['quiz_id'];
        $answer = $_POST['quiz_' . $qid] ?? null;
        $score = 0;

        if ($answer !== null) {
            $correct_answer = trim($quiz['correct_answer']);
            $user_answer = trim($answer);

            if ($quiz['question_type'] === 'MCQ') {
                if (strcasecmp($user_answer, $correct_answer) === 0) $score = 1;
            }

            if ($quiz['question_type'] === 'Slider' || $quiz['question_type'] === 'Likert') {
                if ((int)$user_answer === (int)$correct_answer) $score = 1;
            }
        }

        $total_score += $score;

        $stmt = $pdo->prepare("INSERT INTO Quiz_Attempts (user_id, quiz_id, user_answer, score) VALUES (?,?,?,?)");
        $stmt->execute([$user_id, $qid, $answer, $score]);
    }


    // Save overall result
    $stmt = $pdo->prepare("INSERT INTO Quiz_Results (user_id, quiz_session_id, total_score, max_score) VALUES (?,?,?,?)");
    $stmt->execute([$user_id, $quiz_session_id, $total_score, $max_score]);

    $_SESSION['quiz_result'] = [
        'score' => $total_score,
        'max' => $max_score,
        'session_id' => $quiz_session_id
    ];

    header("Location: quiz_result.php");
    exit();
}

?>

<!-- Add custom styles for the quiz -->
<style>
    .quiz-container {
        max-width: 800px;
        margin: 0 auto;
        padding: 20px;
    }

    .quiz-header {
        text-align: center;
        margin-bottom: 30px;
        color: #2c3e50;
    }

    .quiz-progress {
        background-color: #f8f9fa;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .progress {
        height: 10px;
        margin-top: 10px;
    }

    .quiz-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        margin-bottom: 25px;
        transition: transform 0.3s ease;
    }

    .quiz-card:hover {
        transform: translateY(-5px);
    }

    .quiz-card .card-header {
        background: linear-gradient(135deg, #3498db, #2c3e50);
        color: white;
        border-radius: 10px 10px 0 0 !important;
        font-weight: 600;
        padding: 15px 20px;
    }

    .quiz-card .card-body {
        padding: 20px;
    }

    .option-label {
        padding: 12px 15px;
        margin: 8px 0;
        border-radius: 8px;
        background-color: #f8f9fa;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid #e9ecef;
    }

    .option-label:hover {
        background-color: #e9ecef;
        transform: translateX(5px);
    }

    input[type="radio"]:checked+.option-label {
        background-color: #d4edda;
        border-color: #c3e6cb;
        font-weight: 600;
    }

    .slider-container {
        padding: 20px 0;
    }

    .slider-value {
        text-align: center;
        font-weight: 600;
        color: #3498db;
        margin-top: 10px;
    }

    .likert-container {
        display: flex;
        justify-content: space-between;
        margin: 15px 0;
    }

    .likert-option {
        text-align: center;
        flex: 1;
        padding: 10px;
    }

    .likert-option label {
        display: block;
        padding: 10px;
        border-radius: 50%;
        width: 40px;
        height: 40px;
        line-height: 20px;
        margin: 0 auto;
        background-color: #f8f9fa;
        cursor: pointer;
        transition: all 0.2s;
    }

    .likert-option input[type="radio"]:checked+label {
        background-color: #3498db;
        color: white;
    }

    .submit-btn {
        display: block;
        width: 200px;
        margin: 30px auto;
        padding: 12px;
        font-size: 18px;
        font-weight: 600;
        background: linear-gradient(135deg, #2ecc71, #27ae60);
        border: none;
        border-radius: 50px;
        box-shadow: 0 4px 10px rgba(46, 204, 113, 0.3);
        transition: all 0.3s;
    }

    .submit-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 15px rgba(46, 204, 113, 0.4);
    }

    .quiz-note {
        text-align: center;
        color: #6c757d;
        font-style: italic;
        margin-top: 20px;
    }
</style>

<div class="quiz-container">
    <div class="quiz-header">
        <h2>Discover Your Path</h2>
        <p>Answer these questions to help us understand your preferences better</p>
    </div>

    <div class="quiz-progress">
        <div class="d-flex justify-content-between">
            <span>Progress</span>
            <span><span id="current-question">1</span>/<?= count($quizzes) ?></span>
        </div>
        <div class="progress">
            <div class="progress-bar" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    </div>

    <form method="POST" id="quizForm">
        <?php foreach ($quizzes as $index => $quiz): ?>
            <div class="quiz-card card mb-4" id="quiz-<?= $index + 1 ?>">
                <div class="card-header">
                    Q<?= $index + 1 ?>. <?= htmlspecialchars($quiz['question_text']) ?>
                </div>
                <div class="card-body">
                    <?php if ($quiz['question_type'] === 'MCQ' && $quiz['options']):
                        $options = json_decode($quiz['options'], true);
                    ?>
                        <?php foreach ($options as $opt):
                            $letter = strtoupper(trim($opt[0]));
                        ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio"
                                    name="quiz_<?= $quiz['quiz_id'] ?>"
                                    id="quiz_<?= $quiz['quiz_id'] ?>_<?= $letter ?>"
                                    value="<?= $letter ?>" required style="display: none;">
                                <label class="option-label w-100" for="quiz_<?= $quiz['quiz_id'] ?>_<?= $letter ?>">
                                    <?= htmlspecialchars($opt) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>

                    <?php elseif ($quiz['question_type'] === 'Slider'): ?>
                        <div class="slider-container">
                            <input type="range" min="0" max="10" name="quiz_<?= $quiz['quiz_id'] ?>" class="form-range" id="slider_<?= $quiz['quiz_id'] ?>" required oninput="updateSliderValue(this)">
                            <div class="slider-value" id="slider_value_<?= $quiz['quiz_id'] ?>">5</div>
                        </div>
                    <?php elseif ($quiz['question_type'] === 'Likert'): ?>
                        <div class="likert-container">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <div class="likert-option">
                                    <input class="form-check-input" type="radio" name="quiz_<?= $quiz['quiz_id'] ?>" id="quiz_<?= $quiz['quiz_id'] ?>_<?= $i ?>" value="<?= $i ?>" required style="display: none;">
                                    <label for="quiz_<?= $quiz['quiz_id'] ?>_<?= $i ?>"><?= $i ?></label>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <div class="d-flex justify-content-between mt-2">
                            <small>Strongly Disagree</small>
                            <small>Neutral</small>
                            <small>Strongly Agree</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="submit-btn">Submit Quiz</button>
    </form>

    <p class="quiz-note">Your answers will help us provide personalized recommendations just for you.</p>
</div>

<script>
    // Function to update the progress bar and question visibility
    function updateQuizProgress() {
        const totalQuestions = <?= count($quizzes) ?>;
        const answeredQuestions = document.querySelectorAll('input:checked').length;
        const progressPercentage = (answeredQuestions / totalQuestions) * 100;

        // Update progress bar
        document.querySelector('.progress-bar').style.width = `${progressPercentage}%`;
        document.querySelector('.progress-bar').setAttribute('aria-valuenow', progressPercentage);

        // Update current question count (show the highest answered question + 1)
        const currentQuestion = answeredQuestions < totalQuestions ? answeredQuestions + 1 : totalQuestions;
        document.getElementById('current-question').textContent = currentQuestion;
    }

    // Function to update slider value display
    function updateSliderValue(slider) {
        const valueDisplay = document.getElementById('slider_value_' + slider.name.replace('quiz_', ''));
        valueDisplay.textContent = slider.value;

        // Update progress as well
        updateQuizProgress();
    }

    // Add event listeners to all radio buttons
    document.querySelectorAll('input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', updateQuizProgress);
    });

    // Initialize progress on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateQuizProgress();
    });
</script>