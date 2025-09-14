<?php
$title = "User Management - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$currentAdminEmail = $_SESSION['email'] ?? null;

// Sorting
$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'oldest':
        $orderBy = "created_at ASC";
        break;
    case 'name_asc':
        $orderBy = "full_name ASC";
        break;
    case 'name_desc':
        $orderBy = "full_name DESC";
        break;
    default:
        $orderBy = "created_at DESC";
}

// Pagination setup
$perPage = 5; // users per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

// Count total users
$totalStmt = $pdo->prepare("SELECT COUNT(*) 
                            FROM Users 
                            WHERE email != :email AND role != 'Admin'");
$totalStmt->execute([':email' => $currentAdminEmail]);
$totalUsers = $totalStmt->fetchColumn();
$totalPages = ceil($totalUsers / $perPage);

// Main query with sorting + pagination
$stmt = $pdo->prepare("SELECT user_id, full_name, email, role, profile_image, created_at 
                       FROM Users 
                       WHERE email != :email AND role != 'Admin' 
                       ORDER BY $orderBy 
                       LIMIT :limit OFFSET :offset");

$stmt->bindValue(':email', $currentAdminEmail, PDO::PARAM_STR);
$stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

$stmt->execute();
$users = $stmt->fetchAll();

?>
<style>
    .card {
        border: none;
        border-radius: 12px;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
    }

    .card:hover {
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
    }

    .card-header {
        background: linear-gradient(120deg, var(--primary), var(--secondary));
        color: white;
        border-radius: 12px 12px 0 0 !important;
        padding: 1.2rem 1.5rem;
    }

    .btn-primary {
        background: var(--primary);
        border: none;
        border-radius: 8px;
        padding: 0.5rem 1.2rem;
        transition: var(--transition);
    }

    .btn-primary:hover {
        background: var(--secondary);
        transform: translateY(-2px);
    }

    .table th {
        border-top: none;
        font-weight: 600;
        color: var(--gray);
        padding: 1rem 0.75rem;
    }

    .table td {
        padding: 1rem 0.75rem;
        vertical-align: middle;
    }

    .table-hover tbody tr:hover {
        background-color: rgba(67, 97, 238, 0.05);
    }

    .badge-role {
        padding: 0.5rem 0.8rem;
        border-radius: 20px;
        font-weight: 500;
    }

    .badge-user {
        background-color: rgba(76, 201, 240, 0.2);
        color: #138496;
    }

    .badge-editor {
        background-color: rgba(255, 193, 7, 0.2);
        color: #e0a800;
    }

    .action-buttons .btn {
        padding: 0.35rem 0.7rem;
        border-radius: 6px;
        margin-right: 0.4rem;
    }

    .search-container {
        position: relative;
        margin-bottom: 1.5rem;
    }

    .search-container i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray);
    }

    .search-container input {
        padding-left: 40px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--primary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        margin-right: 10px;
    }

    .user-info {
        display: flex;
        align-items: center;
    }

    .pagination {
        margin-bottom: 0;
    }

    .stats-card {
        text-align: center;
        padding: 1.5rem;
    }

    .stats-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary);
    }

    .stats-label {
        color: var(--gray);
        font-weight: 500;
    }
</style>
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h3><i class="fas fa-users-cog me-2"></i> User Management</h3>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="stats-number"><?php echo $totalUsers; ?></div>
                <div class="stats-label">Total Users</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="stats-number"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'Student')); ?></div>
                <div class="stats-label">Students</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="stats-number"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'Graduate')); ?></div>
                <div class="stats-label">Graduates</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card">
                <div class="stats-number"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'Professional')); ?></div>
                <div class="stats-label">Professionals</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Manage Users</h5>
                    <a href="add_user.php" class="btn btn-sm btn-light"><i class="fas fa-plus me-1"></i> Add New User</a>
                </div>
                <div class="card-body">
                    <!-- Search and Filter -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="search-container">
                                <i class="fas fa-search"></i>
                                <input type="text" id="searchInput" class="form-control" placeholder="Search users...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="roleFilter">
                                <option value="">All Roles</option>
                                <option value="Student" <?= ($sort == "Student") ? "selected" : "" ?>>Student</option>
                                <option value="Graduate">Graduate</option>
                                <option value="Professional">Professional</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="sortSelect">
                                <option value="newest" <?= $sort == "newest" ? "selected" : "" ?>>Newest First</option>
                                <option value="oldest" <?= $sort == "oldest" ? "selected" : "" ?>>Oldest First</option>
                                <option value="name_asc" <?= $sort == "name_asc" ? "selected" : "" ?>>Name (A-Z)</option>
                                <option value="name_desc" <?= $sort == "name_desc" ? "selected" : "" ?>>Name (Z-A)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Users Table -->
                    <div class="table-responsive">
                        <table class="table table-hover" id="usersTable">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="user-info">
                                                <div class="user-avatar bg-info"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                                                <div>
                                                    <div class="fw-semibold"><?= htmlspecialchars($user['full_name']) ?></div>
                                                    <small class="text-muted">ID: <?= htmlspecialchars($user['user_id']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <span class="badge badge-role bg-success">
                                                <?= htmlspecialchars($user['role']) ?>
                                            </span>
                                        </td>

                                        <td><?php $date = new DateTime($user['created_at']);
                                            echo $date->format('M j, Y'); ?></td>
                                        <td class="action-buttons">
                                            <a href="edit_user.php?id=<?= $user['user_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                            <a href="delete_user.php?id=<?= $user['user_id'] ?>" onclick="return confirm('Are you sure?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <p class="text-muted">No users found.</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalUsers ?> users)</div>
                        <nav>
                            <ul class="pagination">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>&sort=<?= $sort ?>">Previous</a>
                                </li>
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&sort=<?= $sort ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>&sort=<?= $sort ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const searchText = this.value.toLowerCase();
        const rows = document.querySelectorAll('#usersTable tbody tr');

        rows.forEach(row => {
            const name = row.querySelector('.user-info .fw-semibold').textContent.toLowerCase();
            const email = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            row.style.display = (name.includes(searchText) || email.includes(searchText)) ? '' : 'none';
        });
    });

    document.getElementById('roleFilter').addEventListener('change', function() {
        const role = this.value;
        const rows = document.querySelectorAll('#usersTable tbody tr');

        rows.forEach(row => {
            if (!role) {
                row.style.display = '';
                return;
            }
            const userRole = row.querySelector('.badge-role').textContent.trim();
            row.style.display = userRole === role ? '' : 'none';
        });
    });


    document.getElementById('sortSelect').addEventListener('change', function() {
        const sort = this.value;
        window.location.href = `?page=1&sort=${sort}`;
    });
</script>


<?php include 'Footer.php'; ?>

<?php if (isset($_SESSION['toastr'])): ?>
    <script>
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "toast-top-right",
            "timeOut": "3000"
        };
        toastr["<?= $_SESSION['toastr']['type'] ?>"]("<?= $_SESSION['toastr']['message'] ?>");
    </script>
<?php unset($_SESSION['toastr']);
endif; ?>