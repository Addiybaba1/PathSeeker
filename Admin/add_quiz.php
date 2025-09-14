<?php
ob_start();

$title = "Add Quiz - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in'])) {
    header("Location: ../login.php");
    exit();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = $_POST['user_type'];
    $domain = $_POST['domain'];
    $question_type = $_POST['question_type'];
    $num_questions = intval($_POST['num_questions']);

    if ($num_questions <= 0) $num_questions = 1;

    $success_count = 0;
    $quiz_group_id = uniqid("quiz_");

for ($i = 0; $i < $num_questions; $i++) {
    $quiz = generateQuizQuestion($user_type, $domain, $question_type);

    if (!$quiz) {
        $errors[] = "Failed to generate question #" . ($i + 1);
    } else {
        // Normalize options
        $options = null;
        if (isset($quiz['options']) && is_array($quiz['options'])) {
            $options = [];
            foreach ($quiz['options'] as $idx => $opt) {
                $letter = chr(65 + $idx); // A, B, C, D
                $clean = preg_replace('/^[A-D]\)\s*/i', '', trim($opt));
                $options[] = "{$letter}) {$clean}";
            }
        }

       // Properly handle correct_answer
$correct = $quiz['correct_answer'] ?? null;
if ($correct && $options) {
    // If $correct is an array, take the first element
    if (is_array($correct)) {
        $correct = $correct[0] ?? null;
    }

    if ($correct !== null) {
        // Clean AI output of any "A) " or similar
        $cleanCorrect = preg_replace('/^[A-D]\)\s*/i', '', trim($correct));
        $correct = null;

        foreach ($options as $idx => $opt) {
            $cleanOpt = preg_replace('/^[A-D]\)\s*/i', '', trim($opt));
            if (strcasecmp($cleanOpt, $cleanCorrect) === 0) {
                $correct = chr(65 + $idx); // store as A/B/C/D
                break;
            }
        }
    }
}


        // Insert into DB
        $stmt = $pdo->prepare("INSERT INTO Quizzes 
            (question_text, question_type, options, correct_answer, user_type, domain, quiz_group_id) 
            VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([
            $quiz['question_text'],
            $question_type,
            $options ? json_encode($options) : null,
            $correct,
            $user_type,
            $domain,
            $quiz_group_id
        ]);
        $success_count++;
    }
}


    if ($success_count > 0) {
        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => "$success_count quiz question(s) added successfully!"
        ];
        header("Location: quizzes.php");
        exit();
    }
}
?>
<style>
    #loaderOverlay h4::after {
        content: '.';
        animation: dots 1s steps(3, end) infinite;
    }
    @keyframes dots {
        0%, 20% { content: ''; }
        40% { content: '.'; }
        60% { content: '..'; }
        80%, 100% { content: '...'; }
    }
</style>
<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5>Add New Quiz</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
                <?php endif; ?>

                <div id="loaderOverlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(255,255,255,0.8); z-index:9999; text-align:center; padding-top:200px;">
                    <div class="spinner-border text-primary" role="status" style="width:4rem; height:4rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h4 class="mt-3">Please wait, quiz is being generated...</h4>
                </div>
                <form method="POST">
                    <div class="mb-3">
                        <label>User Type</label>
                        <select name="user_type" class="form-select" required>
                            <option value="Student">Student</option>
                            <option value="Graduate">Graduate</option>
                            <option value="Professional">Professional</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Domain</label>
                        <input type="text" name="domain" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Question Type</label>
                        <select name="question_type" class="form-select" required>
                            <option value="MCQ">MCQ</option>
                            <option value="Slider">Slider</option>
                            <option value="Likert">Likert</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Number of Questions</label>
                        <input type="number" name="num_questions" class="form-control" value="1" min="1" max="10" required>
                    </div>
                    <button type="submit" class="btn btn-success">Generate & Add Quiz</button>
                    <a href="quizzes.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'Footer.php'; ?>

<script>
    document.querySelector('form').addEventListener('submit', function(e) {
        document.getElementById('loaderOverlay').style.display = 'block';
    });
</script>
