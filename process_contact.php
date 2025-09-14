<?php
// process_contact.php
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include your existing config file
require_once 'config.php';

// Response array
$response = ['success' => false, 'message' => 'An error occurred', 'errors' => []];

// Log the received data for debugging
error_log("Received form data: " . print_r($_POST, true));

// Rate limiting - prevent spam
session_start();
if (!isset($_SESSION['last_submission'])) {
    $_SESSION['last_submission'] = 0;
}

$current_time = time();
if ($current_time - $_SESSION['last_submission'] < 30) {
    $response['message'] = 'Please wait before submitting another message';
    error_log("Rate limiting triggered");
    echo json_encode($response);
    exit;
}

// Honeypot field check
if (!empty($_POST['honeypot'])) {
    $response['success'] = true;
    $response['message'] = 'Message sent successfully!';
    error_log("Honeypot triggered - likely bot");
    echo json_encode($response);
    exit;
}

// Validate required fields
$required = ['name', 'email', 'subject', 'message'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        $response['errors'][$field] = 'This field is required';
        error_log("Required field missing: $field");
    }
}

// Validate email format
if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
    $response['errors']['email'] = 'Please enter a valid email address';
    error_log("Invalid email format: " . $_POST['email']);
}

// Validate phone if provided - MORE LENIENT VALIDATION
if (!empty($_POST['phone'])) {
    $phone = trim($_POST['phone']);
    // Remove any non-digit characters except +
    $cleanPhone = preg_replace('/[^\d\+]/', '', $phone);

    // More lenient validation for testing
    if (strlen($cleanPhone) < 10 || strlen($cleanPhone) > 15) {
        $response['errors']['phone'] = 'Please enter a valid phone number (10-15 digits)';
        error_log("Invalid phone length: " . $cleanPhone);
    }
}

// If there are validation errors, return them
if (!empty($response['errors'])) {
    $response['message'] = 'Please fix the validation errors';
    error_log("Validation errors: " . print_r($response['errors'], true));
    echo json_encode($response);
    exit;
}

// Sanitize input data
$name = htmlspecialchars(trim($_POST['name']));
$email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
$phone = !empty($_POST['phone']) ? htmlspecialchars(trim($_POST['phone'])) : null;
$subject = htmlspecialchars(trim($_POST['subject']));
$message = htmlspecialchars(trim($_POST['message']));
$ip_address = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];

error_log("Processing form for: $name <$email>");

try {
    // Check if database connection exists
    if (!isset($pdo)) {
        throw new Exception("Database connection not established");
    }

    // Create table if it doesn't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_submissions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        phone VARCHAR(20),
        subject VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_read TINYINT(1) DEFAULT 0,
        ip_address VARCHAR(45),
        user_agent TEXT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Insert into database
    $stmt = $pdo->prepare("INSERT INTO contact_submissions (name, email, phone, subject, message, ip_address, user_agent) 
                          VALUES (:name, :email, :phone, :subject, :message, :ip_address, :user_agent)");

    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':phone' => $phone,
        ':subject' => $subject,
        ':message' => $message,
        ':ip_address' => $ip_address,
        ':user_agent' => $user_agent
    ]);

    error_log("Data inserted into database successfully");

    // Send email using your existing function
    $emailSubject = "New Contact Form Submission: $subject";
    $emailBody = "
        <h2>New Contact Form Submission</h2>
        <p><strong>Name:</strong> $name</p>
        <p><strong>Email:</strong> $email</p>
        <p><strong>Phone:</strong> " . ($phone ? $phone : 'Not provided') . "</p>
        <p><strong>Subject:</strong> $subject</p>
        <p><strong>Message:</strong></p>
        <div style='background: #f9f9f9; padding: 15px; border-radius: 5px;'>
            " . nl2br($message) . "
        </div>
        <br>
        <p><strong>IP Address:</strong> $ip_address</p>
        <p><strong>Submitted:</strong> " . date('Y-m-d H:i:s') . "</p>
    ";

    // Send email to yourself
    $emailSent = sendEmail('zohairkhan2008@gmail.com', 'PathSeeker Admin', $emailSubject, $emailBody);
    error_log("Admin email sent: " . ($emailSent ? "YES" : "NO"));

    // Also send confirmation to the user
    $userEmailBody = "
        <h2>Thank you for contacting PathSeeker!</h2>
        <p>We've received your message and will get back to you as soon as possible.</p>
        <p><strong>Your Message:</strong></p>
        <div style='background: #f9f9f9; padding: 15px; border-radius: 5px;'>
            " . nl2br($message) . "
        </div>
        <br>
        <p>Best regards,<br>The PathSeeker Team</p>
    ";

    sendEmail($email, $name, 'Thank you for contacting PathSeeker', $userEmailBody);

    $_SESSION['last_submission'] = $current_time;
    $response['success'] = true;
    $response['message'] = 'Message sent successfully!';
    error_log("Form processed successfully");
} catch (PDOException $e) {
    // Database error
    error_log("Database Error: " . $e->getMessage());
    $response['message'] = 'Database error. Please try again later.';
} catch (Exception $e) {
    // General error
    error_log("General Error: " . $e->getMessage());
    $response['message'] = 'An error occurred. Please try again.';
}

echo json_encode($response);