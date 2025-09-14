<?php
$title = "Career Bank - PathSeeker";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? '';

$query = "
    SELECT c.*, 
           (SELECT COUNT(*) 
            FROM Bookmarks b 
            WHERE b.user_id = ? AND b.career_id = c.career_id) AS is_bookmarked
    FROM Careers c
    WHERE FIND_IN_SET(?, c.target_user_type) > 0
";

$params = [$user_id, $user_type];

if (!empty($_GET['domain'])) {
    $query .= " AND c.domain = ? ";
    $params[] = $_GET['domain'];
}

if (!empty($_GET['salary'])) {
    $query .= " AND CAST(REPLACE(REPLACE(c.avg_salary, '$', ''), ',', '') AS UNSIGNED) >= ? ";
    $params[] = (int)$_GET['salary'];
}

if (!empty($_GET['skill'])) {
    $query .= " AND c.skills_required LIKE ? ";
    $params[] = "%" . $_GET['skill'] . "%";
}

if (!empty($_GET['demand'])) {
    $demand = ucfirst(strtolower($_GET['demand']));
    $query .= " AND c.job_demand_level = ? ";
    $params[] = $demand;
}

if (!empty($_GET['q'])) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ? OR c.skills_required LIKE ?) ";
    $searchTerm = "%" . $_GET['q'] . "%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$sort = $_GET['sort'] ?? 'newest';
switch ($sort) {
    case 'salary_high':
        $query .= " ORDER BY CAST(REPLACE(REPLACE(c.avg_salary, '$', ''), ',', '') AS UNSIGNED) DESC";
        break;
    case 'salary_low':
        $query .= " ORDER BY CAST(REPLACE(REPLACE(c.avg_salary, '$', ''), ',', '') AS UNSIGNED) ASC";
        break;
    case 'demand':
        $query .= " ORDER BY FIELD(c.job_demand_level, 'High', 'Medium', 'Low')";
        break;
    default:
        $query .= " ORDER BY c.created_at DESC";
        break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$careers = $stmt->fetchAll();

$demand_levels = [];
$stmt = $pdo->query("SELECT DISTINCT job_demand_level FROM careers WHERE job_demand_level IS NOT NULL");
$demand_levels = $stmt->fetchAll(PDO::FETCH_ASSOC);
$domains = [];
$stmt = $pdo->query("SELECT DISTINCT domain FROM careers WHERE domain IS NOT NULL AND domain <> ''");
$domains = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?></title>
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <style>
        .career-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
        }

        .career-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 6px 20px rgba(18, 38, 63, 0.06);
            border: 1px solid rgba(99, 114, 130, 0.06);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform .22s ease, box-shadow .22s ease;
            min-height: 220px;
        }

        .career-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 40px rgba(18, 38, 63, 0.10);
        }

        /* Top row: logo + title */
        .card-top {
            display: flex;
            gap: 12px;
            padding: 16px;
            align-items: center;
        }

        .company-logo {
            width: 64px;
            height: 64px;
            border-radius: 10px;
            overflow: hidden;
            flex: 0 0 64px;
            background: #f9fafb;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .company-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* central content */
        .card-body {
            padding: 0 16px 16px 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex-grow: 1;
        }

        .job-title {
            font-size: 1.05rem;
            margin: 0;
            font-weight: 700;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .job-meta {
            display: flex;
            gap: 10px;
            align-items: center;
            color: #6c757d;
            font-size: .92rem;
        }

        .job-desc {
            color: #58616a;
            font-size: .95rem;
            line-height: 1.4;
            margin: 0;
            max-height: 3.0em;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* badges/tags */
        .skill-tags {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 6px;
        }

        .skill-tags .tag {
            background: #f1f5f9;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: .82rem;
            color: #3b4a5a;
            border: 1px solid rgba(59, 74, 90, 0.04);
        }

        /* bottom row */
        .card-foot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 16px;
            border-top: 1px solid #f1f3f5;
            gap: 12px;
        }

        .salary-badge {
            background: linear-gradient(90deg, #0ea5a4, #059669);
            color: #fff;
            padding: 6px 12px;
            border-radius: 999px;
            font-weight: 700;
            font-size: .9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .demand-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .demand-high {
            background-color: #dcfce7;
            color: #166534;
        }

        .demand-medium {
            background-color: #fef3c7;
            color: #92400e;
        }

        .demand-low {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-apply {
            padding: 8px 12px;
            border-radius: 8px;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            border: none;
        }

        .bookmark-icon {
            border-radius: 8px;
            padding: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .bookmark-icon.active {
            background: #0f172a;
            color: #fff;
            border-color: transparent;
        }

        /* small label */
        .job-flag {
            font-size: .78rem;
            padding: 4px 8px;
            border-radius: 6px;
            background: rgba(99, 102, 241, 0.08);
            color: #6b46c1;
            font-weight: 600;
        }

        /* Filter bar styles */
        .filter-toggle {
            display: none;
        }

        .advanced-filters {
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
        }

        .save-search-btn {
            background: #4f46e5;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
        }

        .saved-searches {
            margin-top: 15px;
            padding: 10px;
            background: #f1f5f9;
            border-radius: 6px;
        }

        .search-tag {
            display: inline-block;
            background: #e0e7ff;
            padding: 4px 10px;
            border-radius: 20px;
            margin: 5px;
            font-size: 0.85rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .filter-toggle {
                display: block;
                margin-bottom: 15px;
            }

            .advanced-filters {
                display: none;
            }

            .advanced-filters.show {
                display: block;
            }

            .career-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="career-bank-container">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h3 class="page-title"><i class="fas fa-briefcase me-2"></i>Career Opportunities</h3>
            <div class="results-count"><?= count($careers) ?> Job<?= count($careers) !== 1 ? 's' : '' ?> Found</div>
        </div>

        <!-- Filter Toggle for Mobile -->
        <button class="btn btn-outline-primary filter-toggle mb-3">
            <i class="fas fa-filter me-2"></i> Show Filters
        </button>

        <!-- Filter bar -->
        <div class="advanced-filters" id="advancedFilters">
            <form method="GET" class="row g-3 align-items-end" id="careerFilterForm">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Domain</label>
                    <select name="domain" class="form-select">
                        <option value="">All Domains</option>
                        <?php foreach ($domains as $d): ?>
                            <?php $selected = (isset($_GET['domain']) && $_GET['domain'] == $d['domain']) ? 'selected' : ''; ?>
                            <option value="<?= htmlspecialchars($d['domain']) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($d['domain']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Expected Salary (Min)</label>
                    <input type="number" name="salary" class="form-control"
                        placeholder="Enter minimum salary"
                        value="<?= htmlspecialchars($_GET['salary'] ?? '') ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Skill Keyword</label>
                    <input type="text" name="skill" class="form-control"
                        placeholder="e.g. Python, Marketing"
                        value="<?= htmlspecialchars($_GET['skill'] ?? '') ?>">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Job Demand</label>
                    <select name="demand" class="form-select">
                        <option value="">All Levels</option>
                        <?php foreach ($demand_levels as $d): ?>
                            <?php $selected = (isset($_GET['demand']) && $_GET['demand'] == $d['job_demand_level']) ? 'selected' : ''; ?>
                            <option value="<?= htmlspecialchars($d['job_demand_level']) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($d['job_demand_level']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Smart Search</label>
                    <input type="text" id="smart-search" name="q" class="form-control"
                        placeholder="Search job title, skill or keyword..."
                        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    <div id="smart-suggestion-hint" class="small text-muted mt-1" style="display:none;"></div>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Sort By</label>
                    <select name="sort" class="form-select">
                        <option value="newest" <?= (isset($_GET['sort']) && $_GET['sort'] == 'newest') ? 'selected' : '' ?>>Newest First</option>
                        <option value="salary_high" <?= (isset($_GET['sort']) && $_GET['sort'] == 'salary_high') ? 'selected' : '' ?>>Salary: High to Low</option>
                        <option value="salary_low" <?= (isset($_GET['sort']) && $_GET['sort'] == 'salary_low') ? 'selected' : '' ?>>Salary: Low to High</option>
                        <option value="demand" <?= (isset($_GET['sort']) && $_GET['sort'] == 'demand') ? 'selected' : '' ?>>Job Demand</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>

                <div class="col-12 mt-2 d-flex justify-content-between">
                    <a href="career_bank.php" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </a>

                    <button type="button" id="saveSearchBtn" class="btn btn-outline-primary">
                        <i class="fas fa-save"></i> Save Search
                    </button>
                </div>
            </form>

            <!-- Saved Searches Section -->
            <?php if (!empty($saved_search)): ?>
                <div class="saved-searches mt-3">
                    <h6><i class="fas fa-history me-2"></i>Saved Searches</h6>
                    <?php foreach ($saved_search as $name => $search): ?>
                        <span class="search-tag" data-search='<?= json_encode($search) ?>'>
                            <?= htmlspecialchars($name) ?> <i class="fas fa-times ms-2 remove-search" data-name="<?= $name ?>"></i>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($careers)): ?>
            <div class="career-grid">
                <?php foreach ($careers as $career):
                    $companies = ['Tech Solutions Inc', 'Digital Innovations Ltd', 'Future Systems', 'Global Tech Partners', 'NextGen Technologies'];
                    $company = $companies[array_rand($companies)];

                    // Determine demand badge class
                    $demand_class = '';
                    if (!empty($career['job_demand_level'])) {
                        switch (strtolower($career['job_demand_level'])) {
                            case 'high':
                                $demand_class = 'demand-high';
                                break;
                            case 'medium':
                                $demand_class = 'demand-medium';
                                break;
                            case 'low':
                                $demand_class = 'demand-low';
                                break;
                        }
                    }
                ?>
                    <div class="career-card" data-salary="<?= htmlspecialchars($career['avg_salary']) ?>">
                        <!-- top -->
                        <div class="card-top">
                            <div class="company-logo">
                                <?php if (!empty($career['career_image'])): ?>
                                    <img src="../Admin/<?= htmlspecialchars($career['career_image']) ?>" alt="<?= htmlspecialchars($career['title']) ?>">
                                <?php else: ?>
                                    <img src="https://via.placeholder.com/64x64/ffffff/777?text=<?= urlencode(substr($career['title'], 0, 2)) ?>" alt="logo">
                                <?php endif; ?>
                            </div>
                            <div style="flex:1">
                                <div class="job-title">
                                    <?= htmlspecialchars($career['title']) ?>
                                    <span style="margin-left:auto;">
                                        <span class="job-flag"><?= htmlspecialchars($career['job_type'] ?? $user_type) ?></span>
                                    </span>
                                </div>
                                <div class="job-meta">
                                    <div><i class="fas fa-building me-1"></i> <?= $company ?></div>
                                    <div>&middot;</div>
                                    <div><i class="fas fa-map-marker-alt me-1"></i> Multiple Locations</div>
                                    <?php if (!empty($career['job_demand_level'])): ?>
                                        <div>&middot;</div>
                                        <div><span class="demand-badge <?= $demand_class ?>"><?= htmlspecialchars($career['job_demand_level']) ?> Demand</span></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- body -->
                        <div class="card-body">
                            <p class="job-desc"><?= htmlspecialchars(substr($career['description'], 0, 180)) ?><?= (strlen($career['description']) > 180 ? '...' : '') ?></p>
                            <div class="skill-tags">
                                <?php
                                $skills = array_filter(array_map('trim', explode(',', $career['skills_required'] ?? '')));
                                $skills = array_slice($skills, 0, 4);
                                foreach ($skills as $s): ?>
                                    <span class="tag"><?= htmlspecialchars($s) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- footer -->
                        <div class="card-foot">
                            <div>
                                <div class="salary-badge">
                                    <i class="fas fa-money-bill-wave"></i>
                                    <span><?= htmlspecialchars($career['avg_salary']) ?></span>
                                </div>
                            </div>
                            <div class="actions">
                                <div class="bookmark-icon <?= $career['is_bookmarked'] ? 'active' : '' ?>"
                                    data-id="<?= $career['career_id'] ?>" title="<?= $career['is_bookmarked'] ? 'Bookmarked' : 'Bookmark' ?>">
                                    <?php if ($career['is_bookmarked']): ?>
                                        <i class="fas fa-bookmark"></i>
                                    <?php else: ?>
                                        <i class="far fa-bookmark"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state text-center py-5 text-muted">
                <i class="fas fa-briefcase fa-3x mb-3"></i>
                <h4>No Career Opportunities Available</h4>
                <p>There are currently no career recommendations matching your criteria. Try adjusting your filters.</p>
                <a href="career_bank.php" class="btn btn-primary mt-3">Reset Filters</a>
            </div>
        <?php endif; ?>
    </div>



    <?php include 'Footer.php'; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelector('.filter-toggle').addEventListener('click', function() {
                document.getElementById('advancedFilters').classList.toggle('show');
            });

            document.querySelector('.career-grid')?.addEventListener('click', function(e) {
                const btn = e.target.closest('.bookmark-icon');
                if (!btn) return;
                const careerId = btn.dataset.id;
                btn.classList.add('opacity-75');
                fetch("bookmark_action.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "career_id=" + encodeURIComponent(careerId)
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            if (data.message.toLowerCase().includes("removed")) {
                                btn.classList.remove('active');
                                btn.innerHTML = '<i class="far fa-bookmark"></i>';
                                toastr.success(data.message);
                                btn.title = 'Bookmark';
                            } else {
                                btn.classList.add('active');
                                btn.innerHTML = '<i class="fas fa-bookmark"></i>';
                                toastr.success(data.message);
                                btn.title = 'Bookmarked';
                            }
                        } else {
                            toastr.error(data.message || 'Unable to update bookmark');
                        }
                    })
                    .catch(() => toastr.error("Something went wrong!"))
                    .finally(() => btn.classList.remove('opacity-75'));
            });

            document.getElementById('saveSearchBtn').addEventListener('click', function() {
                const searchName = prompt('Please name this search:');
                if (searchName) {
                    const formData = new FormData(document.getElementById('careerFilterForm'));
                    const searchParams = {};

                    for (let [key, value] of formData.entries()) {
                        if (value) searchParams[key] = value;
                    }

                    let savedSearches = {};
                    if (document.cookie.includes('career_search_preferences')) {
                        const cookieValue = document.cookie
                            .split('; ')
                            .find(row => row.startsWith('career_search_preferences='))
                            .split('=')[1];
                        savedSearches = JSON.parse(decodeURIComponent(cookieValue));
                    }

                    savedSearches[searchName] = searchParams;

                    const expiryDate = new Date();
                    expiryDate.setDate(expiryDate.getDate() + 30);
                    document.cookie = `career_search_preferences=${encodeURIComponent(JSON.stringify(savedSearches))}; expires=${expiryDate.toUTCString()}; path=/`;

                    toastr.success('Search saved successfully!');
                    location.reload();
                }
            });

            document.querySelectorAll('.search-tag').forEach(tag => {
                tag.addEventListener('click', function(e) {
                    if (!e.target.classList.contains('remove-search')) {
                        const searchData = JSON.parse(this.dataset.search);

                        for (const key in searchData) {
                            const element = document.querySelector(`[name="${key}"]`);
                            if (element) {
                                element.value = searchData[key];
                            }
                        }

                        document.getElementById('careerFilterForm').submit();
                    }
                });
            });

            document.querySelectorAll('.remove-search').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const searchName = this.dataset.name;

                    let savedSearches = {};
                    if (document.cookie.includes('career_search_preferences')) {
                        const cookieValue = document.cookie
                            .split('; ')
                            .find(row => row.startsWith('career_search_preferences='))
                            .split('=')[1];
                        savedSearches = JSON.parse(decodeURIComponent(cookieValue));
                    }

                    // Remove the search
                    delete savedSearches[searchName];

                    // Update cookie
                    const expiryDate = new Date();
                    expiryDate.setDate(expiryDate.getDate() + 30);
                    document.cookie = `career_search_preferences=${encodeURIComponent(JSON.stringify(savedSearches))}; expires=${expiryDate.toUTCString()}; path=/`;

                    toastr.success('Search removed!');
                    this.parentElement.remove();
                });
            });
        });

        // Enhanced autocomplete with better spell check handling
        // Enhanced autocomplete with better spell check handling
        $(function() {
            let originalQuery = "";
            let showingSpellSuggestion = false;
            let spellSuggestion = "";

            $("#smart-search").autocomplete({
                minLength: 2,
                delay: 300,
                source: function(request, response) {
                    originalQuery = request.term;
                    showingSpellSuggestion = false;
                    spellSuggestion = "";

                    $.ajax({
                        url: "career_search_suggest.php",
                        method: "GET",
                        dataType: "json",
                        data: {
                            q: request.term,
                            domain: $("select[name=domain]").val() || '',
                            skill: $("input[name=skill]").val() || ''
                        },
                        success: function(data) {
                            let items = data.suggestions || [];

                            // Add spell correction suggestion if available
                            if (data.didYouMean && data.didYouMean !== data.originalQuery) {
                                spellSuggestion = data.didYouMean;
                                items.unshift({
                                    label: "Did you mean: \"" + data.didYouMean + "\"?",
                                    value: data.didYouMean,
                                    type: 'spellcheck',
                                    special: true,
                                    isCorrection: true
                                });
                                showingSpellSuggestion = true;
                            }

                            // Add "Search for [original term]" option if we have corrections
                            if (data.didYouMean && data.didYouMean !== data.originalQuery && items.length > 1) {
                                items.splice(1, 0, {
                                    label: "Search for \"" + data.originalQuery + "\" instead",
                                    value: data.originalQuery,
                                    type: 'original',
                                    special: true,
                                    isOriginal: true
                                });
                            }

                            // Add "No results found" if empty
                            if (items.length === 0 && !data.didYouMean) {
                                items.push({
                                    label: "No results found for \"" + data.originalQuery + "\"",
                                    value: "",
                                    type: 'noresults',
                                    special: true
                                });
                            }

                            response(items);

                            // Update hint text
                            if (data.didYouMean && data.didYouMean !== data.originalQuery) {
                                $("#smart-suggestion-hint").html("Did you mean: <a href='#' class='spell-suggestion'>" + data.didYouMean + "</a>").show();
                            } else {
                                $("#smart-suggestion-hint").hide();
                            }
                        },
                        error: function() {
                            response([]);
                            $("#smart-suggestion-hint").hide();
                        }
                    });
                },
                select: function(event, ui) {
                    if (ui.item.special) {
                        if (ui.item.isCorrection) {
                            // Use the corrected term
                            $("#smart-search").val(ui.item.value);
                            $(this).closest('form').submit();
                        } else if (ui.item.isOriginal) {
                            // Use the original term despite spell check
                            $("#smart-search").val(ui.item.value);
                            $(this).closest('form').submit();
                        }
                        return false;
                    }

                    $("#smart-search").val(ui.item.value);
                    $(this).closest('form').submit();
                    return false;
                },
                focus: function(event, ui) {
                    // Prevent the value from changing when navigating with keyboard
                    if (ui.item.special) {
                        event.preventDefault();
                    }
                }
            }).autocomplete("instance")._renderItem = function(ul, item) {
                if (item.special) {
                    if (item.type === 'spellcheck') {
                        return $("<li>")
                            .append("<div class='spell-suggestion-item'><i class='fas fa-spell-check me-2 text-success'></i>" + item.label + "</div>")
                            .appendTo(ul);
                    } else if (item.type === 'original') {
                        return $("<li>")
                            .append("<div class='original-search-item'><i class='fas fa-search me-2 text-info'></i>" + item.label + "</div>")
                            .appendTo(ul);
                    } else if (item.type === 'noresults') {
                        return $("<li>")
                            .append("<div class='no-results-item text-muted'><i class='fas fa-exclamation-circle me-2'></i>" + item.label + "</div>")
                            .appendTo(ul);
                    }
                }

                let icon = item.type === 'skill' ? 'fas fa-code' : 'fas fa-briefcase';
                let typeLabel = item.type === 'skill' ? 'Skill' : 'Job Title';

                return $("<li>")
                    .append("<div><i class='" + icon + " me-2 text-secondary'></i>" +
                        item.label + " <small class='text-muted'>(" + typeLabel + ")</small></div>")
                    .appendTo(ul);
            };

            // Click handler for spell suggestion hint
            $(document).on('click', '.spell-suggestion', function(e) {
                e.preventDefault();
                $("#smart-search").val($(this).text());
                $("#careerFilterForm").submit();
            });

            // Add a custom event for when the user wants to search despite spell check
            $("#smart-search").on('keydown', function(e) {
                if (e.key === 'Enter' && showingSpellSuggestion) {
                    // User pressed enter despite seeing spell suggestions
                    // This means they want to search for the original term
                    $(this).val(originalQuery);
                }
            });

            // Add auto-correct on blur if there's a suggestion
            $("#smart-search").on('blur', function() {
                if (spellSuggestion && confirm("Did you mean '" + spellSuggestion + "'?")) {
                    $(this).val(spellSuggestion);
                    $("#careerFilterForm").submit();
                }
            });
        });

        // Add some CSS for the spell check suggestions
        const style = document.createElement('style');
        style.textContent = `
    .spell-suggestion-item {
        font-style: italic;
        color: #1f2937;
        background-color: #f0f9ff;
        padding: 8px;
        border-left: 3px solid #10b981;
    }
    
    .original-search-item {
        padding: 8px;
        background-color: #f8fafc;
        border-left: 3px solid #94a3b8;
    }
    
    .no-results-item {
        padding: 8px;
        font-style: italic;
    }
    
    .spell-suggestion {
        color: #10b981;
        text-decoration: underline;
        cursor: pointer;
        font-weight: 500;
    }
    
    .ui-autocomplete {
        max-height: 300px;
        overflow-y: auto;
        overflow-x: hidden;
        border-radius: 8px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    
    .ui-menu-item {
        border-bottom: 1px solid #f1f5f9;
    }
    
    .ui-menu-item:last-child {
        border-bottom: none;
    }
    
    .ui-menu-item:hover {
        background-color: #f1f5f9;
    }
    
    #smart-suggestion-hint {
        background-color: #ecfdf5;
        padding: 8px 12px;
        border-radius: 6px;
        border-left: 3px solid #10b981;
        margin-top: 5px;
    }
`;
        document.head.appendChild(style);
    </script>