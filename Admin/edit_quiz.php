<?php
$title = "Edit Quiz - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if(!isset($_SESSION['logged_in'])) {
    header("Location: ../login.php");
    exit();
}

$quiz_id = $_GET['id'] ?? null;
if(!$quiz_id) {
    header("Location: quizzes.php");
    exit();
}

// Fetch quiz
$stmt = $pdo->prepare("SELECT * FROM Quizzes WHERE quiz_id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if(!$quiz) {
    $_SESSION['toastr'] = ['type'=>'error','message'=>'Quiz not found!'];
    header("Location: quizzes.php");
    exit();
}

$errors = [];
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = $_POST['user_type'];
    $domain = $_POST['domain'];
    $question_type = $_POST['question_type'];
    $question_text = $_POST['question_text'];
    $options = $_POST['options'] ?? null;
    $correct_answer = $_POST['correct_answer'] ?? null;

    $stmt = $pdo->prepare("UPDATE Quizzes SET question_text=?, question_type=?, options=?, correct_answer=?, user_type=?, domain=? WHERE quiz_id=?");
    $stmt->execute([
        $question_text,
        $question_type,
        $options ? json_encode(explode("\n",$options)) : null,
        $correct_answer,
        $user_type,
        $domain,
        $quiz_id
    ]);

    $_SESSION['toastr'] = ['type'=>'success','message'=>'Quiz updated successfully!'];
    header("Location: quizzes.php");
    exit();
}
?>

<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="card">
            <div class="card-header"><h5>Edit Quiz</h5></div>
            <div class="card-body">
                <?php if(!empty($errors)): ?>
                    <div class="alert alert-danger"><?= implode('<br>',$errors) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label>User Type</label>
                        <select name="user_type" class="form-select" required>
                            <?php
                            $types = ['Student','Graduate','Professional'];
                            foreach($types as $type){
                                $sel = $quiz['user_type']==$type ? 'selected' : '';
                                echo "<option value='$type' $sel>$type</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Domain</label>
                        <input type="text" name="domain" class="form-control" value="<?= htmlspecialchars($quiz['domain']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Question Type</label>
                        <select name="question_type" class="form-select" required>
                            <?php
                            $qtypes = ['MCQ','Slider','Likert'];
                            foreach($qtypes as $qt){
                                $sel = $quiz['question_type']==$qt ? 'selected' : '';
                                echo "<option value='$qt' $sel>$qt</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Question Text</label>
                        <textarea name="question_text" class="form-control" required><?= htmlspecialchars($quiz['question_text']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Options (for MCQ, one per line)</label>
                        <textarea name="options" class="form-control"><?= $quiz['options'] ? implode("\n",json_decode($quiz['options'])) : '' ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Correct Answer</label>
                        <input type="text" name="correct_answer" class="form-control" value="<?= htmlspecialchars($quiz['correct_answer']) ?>">
                    </div>
                    <button type="submit" class="btn btn-success">Update Quiz</button>
                    <a href="quizzes.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>


<?php include 'Footer.php'; ?>
