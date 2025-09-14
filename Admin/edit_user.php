<?php
ob_start();
$title = "Edit User - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: users.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM Users WHERE user_id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: users.php");
    exit();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    if (empty($full_name) || empty($email)) {
        $errors[] = "Full name and email are required.";
    }

    if (empty($errors)) {
        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE Users SET full_name=?, email=?, role=?, password_hash=? WHERE user_id=?");
            $stmt->execute([$full_name, $email, $role, $password_hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE Users SET full_name=?, email=?, role=? WHERE user_id=?");
            $stmt->execute([$full_name, $email, $role, $id]);
        }
        $_SESSION['toastr'] = [
            'type' => 'success',
            'message' => 'User updated successfully!'
        ];
        header("Location: users.php");
        exit();
    }
}
?>

<div class="row">
    <div class="col-lg-6 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5>Edit User</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger"><?= implode('<br>', $errors) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option <?= $user['role'] == "Student" ? "selected" : "" ?>>Student</option>
                            <option <?= $user['role'] == "Graduate" ? "selected" : "" ?>>Graduate</option>
                            <option <?= $user['role'] == "Professional" ? "selected" : "" ?>>Professional</option>
                            <option <?= $user['role'] == "Admin" ? "selected" : "" ?>>Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password (leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-success">Update</button>
                    <a href="users.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'Footer.php'; ?>