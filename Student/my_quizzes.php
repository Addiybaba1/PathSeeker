<?php
ob_start();
require '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_type'])) {
    header("Location: ../login.php");
    exit();
}

$user_type = $_SESSION['user_type'];

$stmt = $pdo->prepare("SELECT DISTINCT quiz_group_id, domain FROM Quizzes WHERE user_type = ? ORDER BY created_at DESC");
$stmt->execute([$user_type]);
$quiz_groups = $stmt->fetchAll();
?>
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #696cff, #6a7bff);
            --secondary-gradient: linear-gradient(135deg, #2ecc71, #27ae60);
            --glass-bg: rgba(255, 255, 255, 0.15);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
            --text-primary: #2c3e50;
            --text-secondary: #6c757d;
        }


        .quiz-selection-container {
            padding: 40px 20px;
            max-width: 1300px;
            margin: 0 auto;
            backdrop-filter: blur(5px);
        }

        .page-header {
            text-align: center;
            margin-bottom: 60px;
            animation: fadeInDown 1s ease;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .page-header h2 {
            font-weight: 800;
            margin-bottom: 15px;
            font-size: 2.5rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .page-header p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .quiz-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }

        .quiz-card {
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--glass-shadow);
            transition: all 0.4s ease;
            border: 1px solid var(--glass-border);
            height: 100%;
            display: flex;
            flex-direction: column;
            opacity: 0;
            transform: translateY(20px);
            animation: cardAppear 0.6s ease forwards;
        }

        .quiz-card:nth-child(1) { animation-delay: 0.2s; }
        .quiz-card:nth-child(2) { animation-delay: 0.3s; }
        .quiz-card:nth-child(3) { animation-delay: 0.4s; }
        .quiz-card:nth-child(4) { animation-delay: 0.5s; }
        .quiz-card:nth-child(5) { animation-delay: 0.6s; }

        @keyframes cardAppear {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .quiz-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            background: rgba(255, 255, 255, 0.25);
        }

        .quiz-card-header {
            background: var(--primary-gradient);
            color: white !important;
            padding: 25px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .quiz-card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(45deg);
            transition: all 0.5s ease;
            z-index: 1;
        }

        .quiz-card:hover .quiz-card-header::before {
            transform: rotate(45deg) translate(20px, 20px);
        }

        .quiz-card-header h5 {
            margin: 0;
            font-weight: 700;
            font-size: 1.4rem;
            position: relative;
            z-index: 2;
            color: white;
        }

        .quiz-card-body {
            padding: 30px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .quiz-description {
            color: rgba(21, 21, 21, 0.85);
            margin-bottom: 25px;
            flex-grow: 1;
            font-size: 1rem;
            line-height: 1.6;
        }

        .quiz-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 25px;
            font-size: 0.95rem;
            color: rgba(0, 0, 0, 0.8);
        }

        .quiz-meta span {
            display: flex;
            align-items: center;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 50px;
            backdrop-filter: blur(5px);
        }

        .quiz-meta i {
            margin-right: 8px;
        }

        .quiz-action {
            margin-top: auto;
        }

        .btn-quiz {
            background: var(--secondary-gradient);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 14px 25px;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            box-shadow: 0 6px 15px rgba(46, 204, 113, 0.3);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }

        .btn-quiz::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 0%;
            height: 100%;
            background: linear-gradient(135deg, #27ae60, #219653);
            transition: all 0.5s ease;
            z-index: -1;
        }

        .btn-quiz:hover::before {
            width: 100%;
        }

        .btn-quiz:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(46, 204, 113, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            border-radius: 20px;
            border: 1px solid var(--glass-border);
            box-shadow: var(--glass-shadow);
            max-width: 600px;
            margin: 0 auto;
            animation: fadeIn 1s ease;
        }

        .empty-state i {
            font-size: 5rem;
            margin-bottom: 25px;
            opacity: 0.7;
        }

        .empty-state h4 {
            margin-bottom: 15px;
            font-size: 1.8rem;
        }

        .empty-state p {
            margin-bottom: 25px;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-weight: 600;
            box-shadow: 0 6px 15px rgba(105, 108, 255, 0.3);
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(105, 108, 255, 0.4);
            background: linear-gradient(135deg, #6a7bff, #696cff);
        }

        @media (max-width: 768px) {
            .quiz-grid {
                grid-template-columns: 1fr;
            }

            .quiz-selection-container {
                padding: 20px 15px;
            }

            .page-header h2 {
                font-size: 2rem;
            }

            .page-header p {
                font-size: 1rem;
            }
        }
    </style>
<div class="quiz-selection-container">
    <div class="page-header">
        <h2>Select Your Assessment</h2>
        <p>Choose a domain to test your knowledge and skills</p>
    </div>

    <?php if (count($quiz_groups) > 0): ?>
        <div class="quiz-grid">
            <?php foreach ($quiz_groups as $group):
                // Get quiz count for this group
                $stmt = $pdo->prepare("SELECT COUNT(*) as quiz_count FROM Quizzes WHERE quiz_group_id = ? AND user_type = ?");
                $stmt->execute([$group['quiz_group_id'], $user_type]);
                $quiz_count = $stmt->fetch()['quiz_count'];

                // Get domain description
                $domain_descriptions = [
                    'Technical' => 'Evaluate your technical skills and programming knowledge with challenging problems and scenarios',
                    'Behavioral' => 'Assess your soft skills, communication abilities, and workplace behaviors',
                    'Analytical' => 'Test your problem-solving capabilities and analytical thinking approaches',
                    'Domain' => 'Evaluate your expertise in specific domain knowledge and industry practices'
                ];

                $description = $domain_descriptions[$group['domain']] ?? 'Test your knowledge and skills in this specialized domain';
            ?>
                <div class="quiz-card">
                    <div class="quiz-card-header">
                        <h5><?= htmlspecialchars($group['domain']) ?> Assessment</h5>
                    </div>
                    <div class="quiz-card-body">
                        <p class="quiz-description"><?= $description ?></p>

                        <div class="quiz-meta">
                            <span><i class="fas fa-question-circle"></i> <?= $quiz_count ?> Questions</span>
                            <span><i class="fas fa-clock"></i> 10-15 min</span>
                        </div>

                        <div class="quiz-action">
                            <a href="take_quiz.php?group_id=<?= $group['quiz_group_id'] ?>" class="btn btn-quiz">
                                Start Assessment <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-clipboard-list"></i>
            <h4>No Assessments Available</h4>
            <p>There are currently no quizzes assigned for your user type. Please check back later or contact your administrator.</p>
            <a href="dashboard.php" class="btn btn-primary mt-3">Return to Dashboard</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'Footer.php'; ?>