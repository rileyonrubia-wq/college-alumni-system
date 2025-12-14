<?php
require_once __DIR__ . '/../config.php';

if (!isset($_GET['id'])) {
    setAlert('Job ID not provided.', 'error');
    redirect('/alumni/jobs.php');
}

$job_id = intval($_GET['id']);

// Get job details with alumni information
// Alias company_name to `company` and alumni photo to `alumni_photo` so templates continue to use `company` key
$sql = "SELECT j.*, j.company AS company, CONCAT(a.first_name, ' ', a.last_name) as posted_by, a.email as alumni_email, a.photo AS alumni_photo
        FROM jobs j 
        LEFT JOIN alumni a ON j.alumni_id = a.id 
        WHERE j.id = ? AND j.is_active = 1 AND (j.is_approved = 1 OR j.alumni_id = ?)";
$stmt = $pdo->prepare($sql);
$stmt->execute([$job_id, $_SESSION['user_id'] ?? 0]);
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    setAlert('Job posting not found.', 'error');
    redirect('/alumni/jobs.php');
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <div class="card">
            <div style="margin-bottom: 2rem;">
                <a href="jobs.php" class="btn btn-outline">&larr; Back to Job Board</a>
            </div>

            <div class="job-header" style="margin-bottom: 2rem;">
                <div>
                    <h2 style="color: var(--primary-green); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($job['title']); ?></h2>
                    <div style="font-size: 1.2rem; font-weight: 500; color: var(--text-dark);">
                        <?php echo htmlspecialchars($job['company']); ?>
                    </div>
                </div>
                <span class="job-type-badge job-type-<?php echo strtolower($job['job_type']); ?>" style="font-size: 1rem;">
                    <?php echo htmlspecialchars($job['job_type']); ?>
                </span>
            </div>

            <div class="job-meta" style="margin-bottom: 2rem; font-size: 1rem;">
                <div><strong>Location:</strong> <?php echo htmlspecialchars($job['location']); ?></div>
                <?php if ($job['salary_range']): ?>
                    <div><strong>Salary Range:</strong> <?php echo htmlspecialchars($job['salary_range']); ?></div>
                <?php endif; ?>
                <?php if ($job['deadline']): ?>
                    <div><strong>Application Deadline:</strong> <?php echo date('F j, Y', strtotime($job['deadline'])); ?></div>
                <?php endif; ?>
            </div>

            <div class="section">
                <h3 style="color: var(--primary-green); margin-bottom: 1rem;">Job Description</h3>
                <div style="white-space: pre-line;"><?php echo htmlspecialchars($job['description']); ?></div>
            </div>

            <div class="section" style="margin-top: 2rem;">
                <h3 style="color: var(--primary-green); margin-bottom: 1rem;">Requirements</h3>
                <div style="white-space: pre-line;"><?php echo htmlspecialchars($job['requirements']); ?></div>
            </div>

            <div class="section" style="margin-top: 2rem;">
                <h3 style="color: var(--primary-green); margin-bottom: 1rem;">How to Apply</h3>
                <p>To apply for this position, please send your resume and cover letter to:</p>
                <p style="margin-top: 0.5rem;"><strong><?php echo htmlspecialchars($job['contact_email']); ?></strong></p>
            </div>

            <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #eee;">
                <div class="posted-by" style="display: flex; align-items: center; gap: 1rem;">
                    <?php if ($job['alumni_photo']): ?>
                        <img src="<?php echo BASE_URL . '/assets/img/profiles/' . $job['alumni_photo']; ?>" alt="Posted by" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                    <?php else: ?>
                        <div style="width: 50px; height: 50px; background: var(--light-green); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary-green); font-size: 1.5rem;">
                            <?php echo substr($job['posted_by'], 0, 1); ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div style="font-weight: 500;">Posted by <?php echo htmlspecialchars($job['posted_by']); ?></div>
                        <div style="color: #666; font-size: 0.9rem;">Posted <?php echo timeAgo($job['created_at']); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>