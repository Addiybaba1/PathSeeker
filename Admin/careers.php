<?php
$title = "Career Management - PathSeeker Admin";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Sorting
$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'oldest':
        $orderBy = "created_at ASC";
        break;
    case 'title_asc':
        $orderBy = "title ASC";
        break;
    case 'title_desc':
        $orderBy = "title DESC";
        break;
    default:
        $orderBy = "created_at DESC";
}

// Pagination setup
$perPage = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

// Count total careers
$totalStmt = $pdo->query("SELECT COUNT(*) FROM Careers");
$totalCareers = $totalStmt->fetchColumn();
$totalPages = ceil($totalCareers / $perPage);

// Fetch careers with sorting + pagination
$stmt = $pdo->prepare("SELECT * FROM Careers ORDER BY $orderBy LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->execute();
$careers = $stmt->fetchAll();
?>

<style>
    .card { border: none; border-radius: 12px; box-shadow: var(--card-shadow); transition: var(--transition); }
    .card:hover { box-shadow: 0 6px 16px rgba(0,0,0,0.12); }
    .card-header { background: linear-gradient(120deg,var(--primary),var(--secondary)); color:white; border-radius:12px 12px 0 0!important; padding:1.2rem 1.5rem; }
    .stats-card { text-align: center; padding: 1.5rem; }
    .stats-number { font-size: 2rem; font-weight: 700; color: var(--primary); }
    .stats-label { color: var(--gray); font-weight: 500; }
    .action-buttons .btn { padding:0.35rem 0.7rem; border-radius:6px; margin-right:0.4rem; }
    .search-container { position:relative; margin-bottom:1.5rem; }
    .search-container i { position:absolute; left:15px; top:50%; transform:translateY(-50%); color:var(--gray); }
    .search-container input { padding-left:40px; border-radius:8px; border:1px solid #e2e8f0; }
</style>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h3><i class="fas fa-briefcase me-2"></i> Career Management</h3>
        </div>
    </div>

    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card stats-card">
                <div class="stats-number"><?php echo $totalCareers; ?></div>
                <div class="stats-label">Total Careers</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stats-card">
                <div class="stats-number">
                    <?= count(array_filter($careers, fn($c) => $c['job_demand_level'] === 'High')); ?>
                </div>
                <div class="stats-label">High Demand</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stats-card">
                <div class="stats-number">
                    <?= count(array_filter($careers, fn($c) => $c['job_demand_level'] === 'Low')); ?>
                </div>
                <div class="stats-label">Low Demand</div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Manage Careers</h5>
            <a href="add_career.php" class="btn btn-sm btn-light"><i class="fas fa-plus me-1"></i> Add New Career</a>
        </div>
        <div class="card-body">
            <!-- Search + Sort -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="search-container">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" class="form-control" placeholder="Search careers...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="sortSelect">
                        <option value="newest" <?= $sort=="newest"?"selected":"" ?>>Newest First</option>
                        <option value="oldest" <?= $sort=="oldest"?"selected":"" ?>>Oldest First</option>
                        <option value="title_asc" <?= $sort=="title_asc"?"selected":"" ?>>Title (A-Z)</option>
                        <option value="title_desc" <?= $sort=="title_desc"?"selected":"" ?>>Title (Z-A)</option>
                    </select>
                </div>
            </div>

            <!-- Careers Table -->
            <div class="table-responsive">
                <table class="table table-hover" id="careersTable">
                    <thead class="table-light">
                        <tr>
                            <th>Title</th>
                            <th>Domain</th>
                            <th>Salary</th>
                            <th>Demand</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($careers as $career): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($career['title']) ?></div>
                                <small class="text-muted">ID: <?= $career['career_id'] ?></small>
                            </td>
                            <td><?= htmlspecialchars($career['domain']) ?></td>
                            <td><?= htmlspecialchars($career['avg_salary']) ?></td>
                            <td><span class="badge bg-info"><?= $career['job_demand_level'] ?></span></td>
                            <td><?php $d=new DateTime($career['created_at']); echo $d->format('M j, Y'); ?></td>
                            <td class="action-buttons">
                                <a href="edit_career.php?id=<?= $career['career_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                <a href="delete_career.php?id=<?= $career['career_id'] ?>" onclick="return confirm('Are you sure?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($careers)): ?>
                        <tr><td colspan="6" class="text-center py-4"><p class="text-muted">No careers found.</p></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalCareers ?> careers)</div>
                <nav>
                    <ul class="pagination">
                        <li class="page-item <?= $page<=1?'disabled':'' ?>">
                            <a class="page-link" href="?page=<?= $page-1 ?>&sort=<?= $sort ?>">Previous</a>
                        </li>
                        <?php for($i=1;$i<=$totalPages;$i++): ?>
                        <li class="page-item <?= $i==$page?'active':'' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&sort=<?= $sort ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
                            <a class="page-link" href="?page=<?= $page+1 ?>&sort=<?= $sort ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('searchInput').addEventListener('keyup', function() {
        const txt = this.value.toLowerCase();
        document.querySelectorAll('#careersTable tbody tr').forEach(row => {
            const title = row.querySelector('td:first-child .fw-semibold').textContent.toLowerCase();
            const domain = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
            row.style.display = (title.includes(txt) || domain.includes(txt)) ? '' : 'none';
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
    toastr.options={ "closeButton":true,"progressBar":true,"positionClass":"toast-top-right","timeOut":"3000" };
    toastr["<?= $_SESSION['toastr']['type'] ?>"]("<?= $_SESSION['toastr']['message'] ?>");
</script>
<?php unset($_SESSION['toastr']); endif; ?>
