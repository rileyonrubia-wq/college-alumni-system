<?php
require_once __DIR__ . '/../config.php';

$errors = [];

// Initialize variables
$search = $_GET['search'] ?? '';
$job_type = $_GET['job_type'] ?? '';
$location = $_GET['location'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where_conditions = ["j.is_active = 1 AND (j.is_approved = 1 OR (j.alumni_id = ? AND j.is_approved = 0))"];
$params = [$_SESSION['user_id'] ?? 0];

if (!empty($search)) {
    $where_conditions[] = "(j.title LIKE ? OR j.company LIKE ? OR j.description LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

if (!empty($job_type)) {
    $where_conditions[] = "j.job_type = ?";
    $params[] = $job_type;
}

if (!empty($location)) {
    $where_conditions[] = "j.location LIKE ?";
    $params[] = "%$location%";
}

$where_sql = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM jobs j WHERE $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_jobs = $stmt->fetchColumn();
$total_pages = ceil($total_jobs / $limit);

// Get jobs data with alumni information
// Make sure company_name is returned as `company`, and get alumni photo as `alumni_photo` and the poster's name as `posted_by`
$sql = "SELECT j.*, j.company AS company, CONCAT(a.first_name, ' ', a.last_name) as posted_by, a.photo AS alumni_photo 
        FROM jobs j 
        LEFT JOIN alumni a ON j.alumni_id = a.id 
        WHERE $where_sql 
        ORDER BY j.created_at DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent jobs for the right-side small box (show a short list)
try {
    $recent_jobs = $pdo->query("SELECT id, title, company AS company, location FROM jobs WHERE is_active = 1 AND is_approved = 1 ORDER BY created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $recent_jobs = [];
}

// Get unique values for filters
$locations = $pdo->query("SELECT DISTINCT location FROM jobs WHERE is_active = 1 ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);
$job_types = ['Full-time', 'Part-time', 'Contract', 'Internship', 'Remote'];

// Job posting moved to separate page: alumni/post-job.php
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<style>
.job-card {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    background: #fff;
    transition: transform 0.2s;
}

.job-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.job-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.job-title {
    color: var(--primary-green);
    font-size: 1.25rem;
    margin-bottom: 0.5rem;
}

.company-name {
    font-weight: 500;
    color: var(--text-dark);
}

.job-meta {
    display: flex;
    gap: 1.5rem;
    margin: 1rem 0;
    color: #666;
    font-size: 0.9rem;
}

.job-description {
    margin: 1rem 0;
    color: var(--text-dark);
}

.job-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #eee;
}

.posted-by {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: #666;
}

.posted-by img {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
}

.job-type-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 500;
}

.job-type-fulltime { background: #e3f2fd; color: #1976d2; }
.job-type-parttime { background: #f3e5f5; color: #7b1fa2; }
.job-type-contract { background: #e8f5e9; color: #2e7d32; }
.job-type-internship { background: #fff3e0; color: #ef6c00; }
.job-type-remote { background: #e0f2f1; color: #00695c; }

/* Layout for main + sidebar */
.jobs-layout { display: grid; grid-template-columns: 1fr 320px; gap: 1.5rem; align-items: start; }
.jobs-side { position: relative; }
.jobs-side .side-box { border: 1px solid #e6e6e6; border-radius: 8px; padding: 1rem; background: #fff; }
.side-job-item { display: block; padding: 0.5rem 0; border-bottom: 1px dashed #f0f0f0; text-decoration: none; color: inherit; }
.side-job-item:last-child { border-bottom: none; }
.side-job-title { font-weight: 600; color: var(--primary-green); font-size: 0.95rem; }
.side-job-meta { font-size: 0.85rem; color: #666; }

.notif-empty { padding: 0.5rem 0; }

/* Keep the side box visible without scrolling (desktop) */
@media (min-width: 992px) {
    .jobs-side .side-box {
        position: sticky;
        top: 80px; /* adjust if header height changes */
        max-height: calc(100vh - 100px);
        overflow-y: auto;
    }
}
/* Sidebar header layout */
.jobs-side .side-box .side-box-header {
    display: block;
}

    /* Sidebar CTA placement (small button, outside the boxed area) */
    .jobs-side .side-post-cta { margin-top: 1rem; display:flex; justify-content:center; }
    .jobs-side .side-post-cta .btn { display:inline-block; width:auto; padding: 0.35rem 0.75rem; font-size: 0.85rem; border-radius: 6px; min-width: 110px; }
    .jobs-side .side-post-cta .btn:hover { transform: translateY(-1px); }

/* Small button useful in compact placements */
.btn-sm {
    padding: 0.25rem 0.6rem;
    font-size: 0.85rem;
    line-height: 1;
    border-radius: 6px;
}

/* No-jobs page layout */
.no-jobs-row {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 1rem;
    margin-top: 1rem;
    margin-left: 0;
}
.no-jobs-card {
    flex: 0 1 60%;
    min-width: 280px;
}
.no-jobs-cta {
    flex: 0 0 auto;
}
@media (max-width: 600px) {
    .no-jobs-row { flex-direction: column; }
    .no-jobs-card { flex: 1 1 100%; }
}

/* Keep the sidebar CTA visible on all screen sizes */
/* remove .sidebar-post-job as not used anymore */


/* Page header layout + responsive CTA */
.page-header {
    margin-bottom: 2rem;
    text-align: left;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.page-header .page-header-text {
    flex: 1 1 auto;
}

/* header CTA removed; floating POST CTA is used at lower-right */
</style>

<div class="main-content">
    <div class="container">
        <div class="page-header">
            <div class="page-header-text">
                <h2>Job Board</h2>
                <p>Discover career opportunities shared by fellow alumni</p>
            </div>

            <!-- Header CTA removed in favor of floating button in lower-right -->
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php displayAlert(); ?>

        <!-- Post a Job floating CTA is available at the lower-right of the page for logged-in alumni -->

        <!-- Search and Filters -->
        <div class="card search-filters" style="margin-top: 2rem;">
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="form-group">
                        <label for="search">Search Jobs</label>
                        <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title, company, or description">
                    </div>
                    
                    <div class="form-group">
                        <label for="job_type">Filter by Job Type</label>
                        <select id="job_type" name="job_type" class="form-control">
                            <option value="">All Types</option>
                            <?php foreach ($job_types as $type): ?>
                                <option value="<?php echo $type; ?>" <?php echo $job_type === $type ? 'selected' : ''; ?>>
                                    <?php echo $type; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Filter by Location</label>
                        <select id="location" name="location" class="form-control">
                            <option value="">All Locations</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?php echo $loc; ?>" <?php echo $location === $loc ? 'selected' : ''; ?>>
                                    <?php echo $loc; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="submit" class="btn">Search</button>
                    <a href="jobs.php" class="btn btn-outline">Clear Filters</a>
                </div>
            </form>
        </div>

                        
                <strong><?php echo $total_jobs; ?></strong> job opportunities found
                <?php if ($search || $job_type || $location): ?>
                    matching your criteria
                <?php endif; ?>
            </p>
        </div>

        <!-- Job Listings and Sidebar -->
        <div class="jobs-layout">
            <div class="jobs-main">
        <?php if ($jobs): ?>
            <?php foreach ($jobs as $job): ?>
            <div class="job-card">
                <div class="job-header">
                <div>
                    <h3 class="job-title"><?php echo htmlspecialchars($job['title']); ?></h3>
                    <div class="company-name"><?php echo htmlspecialchars($job['company']); ?></div>
                </div>
                <span class="job-type-badge job-type-<?php echo strtolower($job['job_type']); ?>">
                    <?php echo htmlspecialchars($job['job_type']); ?>
                </span>
                </div>

                <div class="job-meta">
                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($job['location']); ?></span>
                <?php if ($job['salary_range']): ?>
                    <span><i class="fas fa-money-bill-wave"></i> <?php echo htmlspecialchars($job['salary_range']); ?></span>
                <?php endif; ?>
                <?php if ($job['deadline']): ?>
                    <span><i class="fas fa-calendar-alt"></i> Apply before: <?php echo date('M j, Y', strtotime($job['deadline'])); ?></span>
                <?php endif; ?>
                </div>

                <div class="job-description">
                <?php echo nl2br(htmlspecialchars(substr($job['description'], 0, 300))); ?>
                <?php if (strlen($job['description']) > 300): ?>...<?php endif; ?>
                </div>

                <div class="job-footer">
                <div class="posted-by">
                    <?php if ($job['alumni_photo']): ?>
                    <img src="<?php echo BASE_URL . '/assets/img/profiles/' . $job['alumni_photo']; ?>" alt="Posted by">
                    <?php else: ?>
                    <div style="width: 30px; height: 30px; background: var(--light-green); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary-green);">
                        <?php echo substr($job['posted_by'], 0, 1); ?>
                    </div>
                    <?php endif; ?>
                    <span>Posted by <?php echo htmlspecialchars($job['posted_by']); ?> • <?php echo timeAgo($job['created_at']); ?></span>
                </div>
                <a href="view-job.php?id=<?php echo $job['id']; ?>" class="btn btn-sm">View Details</a>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; margin-top: 2rem; gap: 0.5rem;">
                <?php if ($page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="btn btn-outline">Previous</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="btn <?php echo $i === $page ? '' : 'btn-outline'; ?>" style="min-width: 40px;"><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="btn btn-outline">Next</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            </div><!-- .jobs-main -->

            <aside class="jobs-side">
                <div class="side-box">
                    <div class="side-box-header">
                        <h4 style="margin:0 0 0.75rem;">Recent Job Opportunities</h4>
                    </div>
                    <?php if ($recent_jobs): ?>
                        <?php foreach ($recent_jobs as $rj): ?>
                            <a href="view-job.php?id=<?php echo $rj['id']; ?>" class="side-job-item">
                                <div class="side-job-title"><?php echo htmlspecialchars($rj['title']); ?></div>
                                <div class="side-job-meta"><?php echo htmlspecialchars($rj['company']); ?> · <?php echo htmlspecialchars($rj['location']); ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="notif-empty">No recent jobs</div>
                    <?php endif; ?>
                    <?php if (isLoggedIn() && !isAdmin()): ?>
                    <?php endif; ?>
                </div>
                <?php if (isLoggedIn() && !isAdmin()): ?>
                    <div class="side-post-cta">
                        <a href="<?php echo BASE_URL; ?>/alumni/post-job.php" class="btn btn-sm" title="Post a Job" aria-label="Post a Job">Post a Job</a>
                    </div>
                <?php endif; ?>

                <!-- Sidebar header CTA moved into the side-box header; mobile header CTA remains visible for smaller screens -->
            </aside>

        </div><!-- .jobs-layout -->

        <?php else: ?>
            <div class="no-jobs-row" style="display:flex; align-items:center; justify-content:flex-start; gap:1rem; flex-wrap:wrap; width:100%; margin-left:0; padding-left:0;">
                <div class="card no-jobs-card" style="text-align: left; padding: 3rem;">
                    <h3 style="color: var(--primary-green); margin-bottom: 1rem;">No Jobs Found</h3>
                    <p>There are currently no job postings matching your criteria.</p>
                    <?php if ($search || $job_type || $location): ?>
                        <a href="jobs.php" class="btn" style="margin-top: 1rem;">View All Jobs</a>
                    <?php endif; ?>
                </div>
                <?php if (isLoggedIn() && !isAdmin()): ?>
                    <div class="no-jobs-cta" style="flex:0 0 auto;">
                        <a href="<?php echo BASE_URL; ?>/alumni/post-job.php" class="btn btn-sm" title="Post a Job" aria-label="Post a Job">Post a Job</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php // Floating FAB removed - the CTA is now placed next to the 'No Jobs Found' card (see above). ?>

<?php include '../includes/footer.php'; ?>