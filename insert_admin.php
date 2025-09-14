<?php
require 'config.php'; 
$full_name = "SuperAdmin";
$email = "Admin@PathSeeker.com";
$password_plain = "SuperAdmin@123";
$password_hash = password_hash($password_plain, PASSWORD_BCRYPT);

$role = "Admin";
$education = "Master of Computer Science";
$skills = "Management, Leadership, Security";
$interests = "Technology, Education, AI";
$work_experience = "5+ years of managing enterprise systems and security protocols";
$resume_path = "uploads/resumes/Admin_resume.pdf";
$profile_image = "uploads/profile_images/admin_avatar.png";

try {
    $stmt = $pdo->prepare("SELECT * FROM Users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        echo "⚠ Admin already exists!";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO Users 
            (full_name, email, password_hash, role, education, skills, interests, work_experience, resume_path, profile_image) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $full_name,
            $email,
            $password_hash,
            $role,
            $education,
            $skills,
            $interests,
            $work_experience,
            $resume_path,
            $profile_image
        ]);

        echo "✅ Admin inserted successfully!";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
