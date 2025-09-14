<?php
require '../config.php';
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';

// Get performance data
$performance_stmt = $pdo->prepare("
    SELECT q.domain, AVG(qa.score) AS avg_score
    FROM quiz_attempts qa
    INNER JOIN quizzes q ON qa.quiz_id = q.quiz_id
    WHERE qa.user_id = ?
    GROUP BY q.domain
    ORDER BY avg_score DESC
");
$performance_stmt->execute([$user_id]);
$performance_data = $performance_stmt->fetchAll();

$strengths = [];
foreach ($performance_data as $data) {
    if ($data['avg_score'] >= 70) {
        $strengths[] = $data['domain'];
    }
}
if (empty($strengths) && !empty($performance_data)) {
    $strengths = array_column(array_slice($performance_data, 0, 2), 'domain');
}

$ai_suggestions = [];
if (!empty($strengths)) {
    $strengths_str = implode(", ", $strengths);
    $prompt = "Based on a $user_role's quiz performance with strengths in: $strengths_str, suggest 4 suitable careers. ";
    $prompt .= "Provide response as JSON array with each item containing: career_title, reason, match_percentage (number), and suggested_skills_to_develop (array).";

    try {
        $result = $client
            ->generativeModel('gemini-1.5-flash')
            ->generateContent($prompt);

        $json = $result->text();
        $cleanedJson = trim(str_replace(['```json', '```'], '', $json));
        $ai_suggestions = json_decode($cleanedJson, true);

        if (!$ai_suggestions || !isset($ai_suggestions[0]['career_title'])) {
            $ai_suggestions = [];
        }
    } catch (Exception $e) {
        error_log("Gemini Error: " . $e->getMessage());
    }
}

echo json_encode($ai_suggestions);
