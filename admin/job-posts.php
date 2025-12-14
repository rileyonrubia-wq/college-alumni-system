<?php
require_once __DIR__ . '/../config.php';

if (!isAdmin()) {
    setAlert('Access denied. Admin login required.', 'error');
    redirect('/auth/login.php');
}

// Handle job post actions
if (isset($_GET['approve'])) {
    $job_id = intval($_GET['approve']);
    $stmt = $pdo->prepare("UPDATE jobs SET is_approved = 1 WHERE id = ?");
    if ($stmt->execute([$job_id])) {
        setAlert('Job post approved successfully!', 'success');
    }
    redirect('/admin/job-posts.php');
}

if (isset($_GET['reject'])) {
    $job_id = intval($_GET['reject']);
    $stmt = $pdo->prepare("UPDATE jobs SET is_approved = 0 WHERE id = ?");
    if ($stmt->execute([$job_id])) {
        setAlert('Job post rejected successfully!', 'success');
    }
    redirect('/admin/job-posts.php');
}

if (isset($_GET['delete'])) {
    $job_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ?");
    if ($stmt->execute([$job_id])) {
        setAlert('Job post deleted successfully!', 'success');
    }
    redirect('/admin/job-posts.php');
}

// Handle edit (load) and update (POST)
$editing_job = null;
if (isset($_GET['edit'])) {
    $job_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT j.*, j.company AS company, CONCAT(a.first_name, ' ', a.last_name) as posted_by, a.email as alumni_email FROM jobs j LEFT JOIN alumni a ON j.alumni_id = a.id WHERE j.id = ?");
    $stmt->execute([$job_id]);
    $editing_job = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_job'])) {
    $job_id = intval($_POST['job_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $company = trim($_POST['company'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $job_type = trim($_POST['job_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');
    $salary_range = trim($_POST['salary_range'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $deadline = trim($_POST['deadline'] ?? null);
    $is_approved = isset($_POST['is_approved']) ? 1 : 0;

    $errors = [];
    if (empty($title)) $errors[] = 'Job title is required';
    if (empty($company)) $errors[] = 'Company name is required';
    if (!empty($contact_email) && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid contact email';

    if (empty($errors)) {
        $sql = "UPDATE jobs SET title = ?, company = ?, location = ?, job_type = ?, description = ?, requirements = ?, salary_range = ?, contact_email = ?, deadline = ?, is_approved = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$title, $company, $location, $job_type, $description, $requirements, $salary_range, $contact_email, $deadline, $is_approved, $job_id])) {
            setAlert('Job post updated successfully!', 'success');
            redirect('/admin/job-posts.php');
        } else {
            $errors[] = 'Failed to update job post.';
            // reload editing job for form display
            $stmt = $pdo->prepare("SELECT j.*, j.company AS company, CONCAT(a.first_name, ' ', a.last_name) as posted_by, a.email as alumni_email FROM jobs j LEFT JOIN alumni a ON j.alumni_id = a.id WHERE j.id = ?");
            $stmt->execute([$job_id]);
            $editing_job = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        // preserve submitted values in $editing_job so the form shows them
        $editing_job = [
            'id' => $job_id,
            'title' => $title,
            'company' => $company,
            'location' => $location,
            'job_type' => $job_type,
            'description' => $description,
            'requirements' => $requirements,
            'salary_range' => $salary_range,
            'contact_email' => $contact_email,
            'deadline' => $deadline,
            'is_approved' => $is_approved,
        ];
    }
}

// Filter parameters
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$company = $_GET['company'] ?? '';

// Build query
$where_conditions = ["1=1"];
$params = [];

if ($filter === 'pending') {
    $where_conditions[] = "j.is_approved = 0";
} elseif ($filter === 'approved') {
    $where_conditions[] = "j.is_approved = 1";
} elseif ($filter === 'active') {
    $where_conditions[] = "j.is_approved = 1 AND j.deadline >= CURDATE()";
} elseif ($filter === 'expired') {
    $where_conditions[] = "j.deadline < CURDATE()";
}

if (!empty($search)) {
    $where_conditions[] = "(j.title LIKE ? OR j.company LIKE ? OR j.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($company)) {
    $where_conditions[] = "j.company = ?";
    $params[] = $company;
}

$where_sql = implode(" AND ", $where_conditions);

// Ensure `company_name` is returned as `company` to match template keys
$sql = "SELECT j.*, j.company AS company, CONCAT(a.first_name, ' ', a.last_name) as posted_by, a.email as alumni_email 
    FROM jobs j 
    LEFT JOIN alumni a ON j.alumni_id = a.id 
    WHERE $where_sql 
    ORDER BY j.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$job_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get companies for filter
$companies = $pdo->query("SELECT DISTINCT company FROM jobs ORDER BY company")->fetchAll(PDO::FETCH_COLUMN);

$page_title = 'Manage Job Posts';
include 'includes/admin_sidebar.php';
?>

        <div class="page-header">
            <div>
                <h2>Manage Job Posts</h2>
                <p>Review and manage job opportunities posted by alumni</p>
            </div>
        </div>

        <?php if (isset($_SESSION['alert'])): ?>
            <div class="alert alert-<?php echo $_SESSION['alert']['type']; ?>">
                <?php echo $_SESSION['alert']['message']; unset($_SESSION['alert']); ?>
            </div>
        <?php endif; ?>

        <!-- Edit Job Form (visible when editing) -->
        <?php if (!empty($editing_job)): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Edit Job Post</h3>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="job_id" value="<?php echo $editing_job['id']; ?>">
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="title">Job Title *</label>
                            <input type="text" id="title" name="title" class="form-control" required value="<?php echo htmlspecialchars($editing_job['title'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="company">Company Name *</label>
                            <input type="text" id="company" name="company" class="form-control" required value="<?php echo htmlspecialchars($editing_job['company'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="location">Location</label>
                            <input type="text" id="location" name="location" class="form-control" value="<?php echo htmlspecialchars($editing_job['location'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="job_type">Job Type</label>
                            <input type="text" id="job_type" name="job_type" class="form-control" value="<?php echo htmlspecialchars($editing_job['job_type'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="salary_range">Salary Range</label>
                            <input type="text" id="salary_range" name="salary_range" class="form-control" value="<?php echo htmlspecialchars($editing_job['salary_range'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="deadline">Application Deadline</label>
                            <input type="date" id="deadline" name="deadline" class="form-control" value="<?php echo htmlspecialchars($editing_job['deadline'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Job Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4"><?php echo htmlspecialchars($editing_job['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="requirements">Job Requirements</label>
                        <textarea id="requirements" name="requirements" class="form-control" rows="4"><?php echo htmlspecialchars($editing_job['requirements'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="contact_email">Contact Email</label>
                        <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($editing_job['contact_email'] ?? ''); ?>">
                    </div>

                    <div style="display:flex; gap:1rem; align-items:center; margin-top:1rem;">
                        <label style="display:flex; align-items:center; gap:0.5rem;"><input type="checkbox" name="is_approved" <?php echo !empty($editing_job['is_approved']) ? 'checked' : ''; ?>> Approved</label>
                        <button type="submit" name="update_job" class="btn">Update Job</button>
                        <a href="job-posts.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="card">
            <div class="card-header">
                <h3>Filters & Search</h3>
            </div>
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="form-group">
                        <label for="filter">Status Filter</label>
                        <select id="filter" name="filter" class="form-control">
                            <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Jobs</option>
                            <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                            <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="expired" <?php echo $filter === 'expired' ? 'selected' : ''; ?>>Expired</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by title, company, or location">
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
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn">Apply Filters</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Job Posts List -->
        <div class="card">
            <div class="card-header">
                <h3>Job Posts (<?php echo count($job_posts); ?>)</h3>
            </div>
            
            <?php if ($job_posts): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Job Title</th>
                                <th>Company</th>
                                <th>Location</th>
                                <th>Posted By</th>
                                <th>Posted Date</th>
                                <th>Expiry Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($job_posts as $job): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($job['title']); ?></strong>
                                        <div style="font-size: 0.8rem; color: #666;">
                                            <?php echo htmlspecialchars($job['job_type']); ?>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($job['company']); ?></td>
                                    <td><?php echo htmlspecialchars($job['location']); ?></td>
                                    <td>
                                        <?php if ($job['posted_by']): ?>
                                            <div><?php echo htmlspecialchars($job['posted_by']); ?></div>
                                            <div style="font-size: 0.8rem; color: #666;"><?php echo htmlspecialchars($job['alumni_email']); ?></div>
                                        <?php else: ?>
                                            <em>Admin</em>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($job['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                        $expiry_date = strtotime($job['deadline']);
                                        $is_expired = $expiry_date < time();
                                        echo date('M j, Y', $expiry_date);
                                        if ($is_expired) {
                                            echo ' <span class="status-badge status-expired">Expired</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if (!$job['is_approved']): ?>
                                            <span class="status-badge status-pending">Pending</span>
                                        <?php elseif ($is_expired): ?>
                                            <span class="status-badge status-expired">Expired</span>
                                        <?php else: ?>
                                            <span class="status-badge status-approved">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $job['id']; ?>" class="btn btn-sm btn-edit" title="Edit Job Post">Edit</a>
                                            <?php if (!$job['is_approved']): ?>
                                                <a href="?approve=<?php echo $job['id']; ?>" class="btn btn-sm btn-approve" title="Approve Job Post">Approve</a>
                                                <a href="?reject=<?php echo $job['id']; ?>" class="btn btn-sm btn-reject" title="Reject Job Post" onclick="return confirm('Are you sure you want to reject this job post?')">Reject</a>
                                            <?php endif; ?>
                                            
                                            <a href="?delete=<?php echo $job['id']; ?>" class="btn btn-sm btn-reject" title="Delete Job Post" onclick="return confirm('Are you sure you want to delete this job post? This action cannot be undone.')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No job posts found</h3>
                    <p>Try adjusting your filters or search criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('adminSidebar').classList.toggle('active');
        }

        document.addEventListener('click', function(e) {
            if (window.innerWidth <= 1024) {
                const sidebar = document.getElementById('adminSidebar');
                const toggle = document.querySelector('.mobile-toggle');
                
                if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
    </script>
</body>
</html>