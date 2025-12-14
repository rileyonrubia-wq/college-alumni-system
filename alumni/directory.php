<?php
require_once __DIR__ . '/../config.php';

// Require login for this page
requireLogin();

// Check if mentor and referral columns exist
$check_mentor = $pdo->query("SHOW COLUMNS FROM alumni LIKE 'is_mentor'");
$mentor_exists = $check_mentor->rowCount() > 0;

$check_referral = $pdo->query("SHOW COLUMNS FROM alumni LIKE 'job_referral'");
$referral_exists = $check_referral->rowCount() > 0;

// Check expertise column exists
$check_expertise = $pdo->query("SHOW COLUMNS FROM alumni LIKE 'expertise'");
$expertise_exists = $check_expertise->rowCount() > 0;

// Search and filter parameters
$search = $_GET['search'] ?? '';
$course = $_GET['course'] ?? '';
$batch_year = $_GET['batch_year'] ?? '';
$company = $_GET['company'] ?? '';
$mentor = isset($_GET['mentor']) ? '1' : '';
$referral = isset($_GET['referral']) ? '1' : '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Get expertise list
// Populate expertise list only if column exists
if ($expertise_exists) {
    try {
        $expertise_list = $pdo->query("SELECT DISTINCT expertise FROM alumni WHERE expertise IS NOT NULL AND expertise != '' AND is_approved = 1 AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $expertise_list = [];
    }
} else {
    $expertise_list = [];
}

// Build query
$where_conditions = ["a.is_approved = 1", "a.is_active = 1"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(CONCAT(a.first_name, ' ', a.last_name) LIKE ? OR a.email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($course)) {
    $where_conditions[] = "a.course = ?";
    $params[] = $course;
}

if (!empty($batch_year)) {
    $where_conditions[] = "a.graduation_year = ?";
    $params[] = $batch_year;
}

if (!empty($company)) {
    $where_conditions[] = "a.company LIKE ?";
    $params[] = "%$company%";
}

if (!empty($mentor)) {
    $where_conditions[] = "a.is_mentor = 1";
}

if (!empty($referral)) {
    $where_conditions[] = "a.job_referral = 1";
}

$where_sql = implode(" AND ", $where_conditions);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM alumni a WHERE $where_sql";
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_alumni = $stmt->fetchColumn();
$total_pages = ceil($total_alumni / $limit);

// Get alumni data
$sql = "SELECT a.* FROM alumni a WHERE $where_sql ORDER BY a.first_name, a.last_name ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alumni_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unique values for filters
$courses = $pdo->query("SELECT DISTINCT course FROM alumni WHERE is_approved = 1 AND is_active = 1 ORDER BY course")->fetchAll(PDO::FETCH_COLUMN);
$batch_years = $pdo->query("SELECT DISTINCT graduation_year FROM alumni WHERE is_approved = 1 AND is_active = 1 ORDER BY graduation_year DESC")->fetchAll(PDO::FETCH_COLUMN);
$companies = $pdo->query("SELECT DISTINCT company FROM alumni WHERE company IS NOT NULL AND company != '' AND is_approved = 1 AND is_active = 1 ORDER BY company")->fetchAll(PDO::FETCH_COLUMN);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<style>
.tag {
    display: inline-block;
    background: var(--light-green);
    color: var(--primary-green);
    padding: 0.2rem 0.5rem;
    border-radius: 15px;
    font-size: 0.8rem;
    margin: 0.2rem;
}

.alumni-expertise {
    margin: 0.5rem 0;
    text-align: center;
}

.alumni-status {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin: 0.5rem 0;
}

.badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.2rem 0.5rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 500;
}

.badge-mentor {
    background: #e3f2fd;
    color: #1976d2;
}

.badge-referral {
    background: #f3e5f5;
    color: #7b1fa2;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: var(--text-dark);
}

.checkbox-label input[type="checkbox"] {
    width: 1rem;
    height: 1rem;
}
</style>

<div class="main-content">
    <div class="container">
        <!-- Search and Filters -->
        <div class="card search-filters">
            <h3 style="color: var(--primary-green); margin-bottom: 1.5rem;">Find Alumni</h3>
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="form-group">
                        <label for="search">Search by Name, Email, or ID</label>
                        <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Enter name, email, or student ID">
                    </div>
                    
                    <div class="form-group">
                        <label for="course">Filter by Course</label>
                        <select id="course" name="course" class="form-control">
                            <option value="">All Courses</option>
                            <?php
                            $course_map_display = [
                                'BSIT' => 'Bachelor of Science in Information Technology',
                                'BSCS' => 'Bachelor of Science in Computer Science',
                                'ACT'  => 'Associate in Computer Technology',
                            ];
                            foreach ($courses as $course_option):
                                $label = $course_map_display[$course_option] ?? $course_option;
                            ?>
                                <option value="<?php echo htmlspecialchars($course_option); ?>" <?php echo $course === $course_option ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="batch_year">Filter by Batch Year</label>
                        <select id="batch_year" name="batch_year" class="form-control">
                            <option value="">All Years</option>
                            <?php foreach ($batch_years as $year): ?>
                                <option value="<?php echo $year; ?>" <?php echo $batch_year === $year ? 'selected' : ''; ?>>
                                    Class of <?php echo $year; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="company">Filter by Company</label>
                        <select id="company" name="company" class="form-control">
                            <option value="">All Companies</option>
                            <?php foreach ($companies as $company_option): ?>
                                <option value="<?php echo $company_option; ?>" <?php echo $company === $company_option ? 'selected' : ''; ?>>
                                    <?php echo $company_option; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($mentor_exists || $referral_exists): ?>
                    <div class="form-group">
                        <div style="margin-bottom: 0.5rem;">Additional Filters</div>
                        <div style="display: flex; gap: 1rem;">
                            <?php if ($mentor_exists): ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="mentor" value="1" <?php echo $mentor ? 'checked' : ''; ?>>
                                Available as Mentor
                            </label>
                            <?php endif; ?>
                            <?php if ($referral_exists): ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="referral" value="1" <?php echo $referral ? 'checked' : ''; ?>>
                                Open to Job Referrals
                            </label>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem;">
                    <button type="submit" class="btn">Search</button>
                    <a href="directory.php" class="btn btn-outline">Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Results Count -->
        <div style="margin-bottom: 1rem; color: var(--text-dark);">
            <p>
                <strong><?php echo $total_alumni; ?></strong> alumni found
                <?php if ($search || $course || $batch_year || $company): ?>
                    matching your criteria
                <?php endif; ?>
            </p>
        </div>

        <!-- Alumni Grid -->
        <?php if ($alumni_list): ?>
            <div class="grid grid-3">
                <?php foreach ($alumni_list as $alumni): ?>
                    <?php $full_name = trim(($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? '')); ?>
                    <div class="alumni-card">
                        <div class="alumni-photo">
                            <?php if (!empty($alumni['photo'] ?? '')): ?>
                                <img src="<?php echo BASE_URL . '/assets/img/profiles/' . ($alumni['photo'] ?? ''); ?>" alt="<?php echo htmlspecialchars($full_name); ?>">
                            <?php else: ?>
                                <div style="width: 100%; height: 100%; background: var(--light-green); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary-green); font-weight: bold; font-size: 1.5rem;">
                                    <?php echo substr($full_name, 0, 1); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="alumni-name"><?php echo htmlspecialchars($full_name); ?></div>
                        <div class="alumni-course">
                            <?php
                            $course_display_map = [
                                'BSIT' => 'Bachelor of Science in Information Technology',
                                'BSCS' => 'Bachelor of Science in Computer Science',
                                'ACT'  => 'Associate in Computer Technology',
                            ];
                            $course_val = $alumni['course'] ?? '';
                            $course_label = $course_display_map[$course_val] ?? $course_val;
                            echo htmlspecialchars($course_label);
                            ?> • <?php echo htmlspecialchars($alumni['graduation_year']); ?>
                        </div>
                        
                        <?php if ($alumni['current_job']): ?>
                            <div class="alumni-company">
                                <?php echo htmlspecialchars($alumni['current_job']); ?>
                                <?php if ($alumni['company']): ?>
                                    at <?php echo htmlspecialchars($alumni['company']); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        

                        <?php if ($mentor_exists || $referral_exists): ?>
                        <div class="alumni-status">
                            <?php if ($mentor_exists && !empty($alumni['is_mentor'])): ?>
                                <span class="badge badge-mentor" title="Available for Mentoring">
                                    Mentor
                                </span>
                            <?php endif; ?>
                            <?php if ($referral_exists && !empty($alumni['job_referral'])): ?>
                                <span class="badge badge-referral" title="Open for Job Referrals">
                                    Job Referrals
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                            <?php if ($expertise_exists && !empty($alumni['expertise'])): ?>
                            <div class="alumni-expertise">
                                <?php
                                    $tags = array_filter(array_map('trim', explode(',', $alumni['expertise'])));
                                    foreach ($tags as $tag):
                                ?>
                                    <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                        <div style="margin-top: 1rem; display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap;">
                            <?php if ($alumni['linkedin_url']): ?>
                                <a href="<?php echo htmlspecialchars($alumni['linkedin_url']); ?>" target="_blank" class="btn btn-sm" style="background: #0077b5; padding: 0.25rem 0.5rem; font-size: 0.8rem;">LinkedIn</a>
                            <?php endif; ?>
                            
                            <a href="view-profile.php?id=<?php echo $alumni['id']; ?>" class="btn btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">View Profile</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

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

        <?php else: ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h3 style="color: var(--primary-green); margin-bottom: 1rem;">No Alumni Found</h3>
                <p>Try adjusting your search criteria or browse all alumni.</p>
                <a href="directory.php" class="btn" style="margin-top: 1rem;">View All Alumni</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>