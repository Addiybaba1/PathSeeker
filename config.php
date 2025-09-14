<?php
require 'vendor/autoload.php';

$host = 'localhost';
$db   = 'pathseeker';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'chatgptforth@gmail.com');
define('SMTP_PASSWORD', 'oybf qhoy rakg udcj');
define('SMTP_FROM', 'chatgptforth@gmail.com');
define('SMTP_FROM_NAME', 'PathSeeker');

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}


$client = Gemini::client("AIzaSyA22JJVc5QTQ1jkBEFUMrl-N3TVFphsHgs");
function generateQuizQuestion($user_type, $domain, $question_type)
{
    global $client;
    $seed = rand(1000, 9999);
    $prompt = "Generate a {$question_type} quiz question for {$user_type} in the domain {$domain}.
                Include unique content or example {$seed}.
                Output JSON with keys: 'question_text', 'options' (if MCQ), 'correct_answer'.";

    try {
        $result = $client
            ->generativeModel('gemini-2.5-flash')
            ->generateContent($prompt);

        $json = $result->text();
        $cleanedJson = trim(str_replace(['```json', '```', '```'], '', $json));
        $data = json_decode($cleanedJson, true);

        if (!$data || !isset($data['question_text'])) {
            error_log("Failed to decode JSON or missing question_text. Raw AI response: " . $cleanedJson);
            return null;
        }

        return $data;
    } catch (\Exception $e) {
        error_log("Gemini API Error: " . $e->getMessage());
        return null;
    }
}

function sendEmail($to, $toName, $subject, $body)
{
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
