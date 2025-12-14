<?php
require_once __DIR__ . '/../config.php';

// Only alumni (non-admin) can post jobs
if (!isLoggedIn() || isAdmin()) {
    setAlert('You must be logged in as an alumni to post a job.', 'error');
    redirect('/auth/login.php');
}

$errors = [];
$job_types = ['Full-time', 'Part-time', 'Contract', 'Internship', 'Remote'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $company = sanitizeInput($_POST['company'] ?? '');
    $location = sanitizeInput($_POST['location'] ?? '');
    $job_type = sanitizeInput($_POST['job_type'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $requirements = sanitizeInput($_POST['requirements'] ?? '');
    $salary_range = sanitizeInput($_POST['salary_range'] ?? '');
    $contact_email = sanitizeInput($_POST['contact_email'] ?? '');
    $deadline = sanitizeInput($_POST['deadline'] ?? null);

    // Validation
    if (empty($title)) $errors[] = "Job title is required";
    if (empty($company)) $errors[] = "Company name is required";
    if (empty($location)) $errors[] = "Location is required";
    if (empty($job_type)) $errors[] = "Job type is required";
    if (empty($description)) $errors[] = "Job description is required";
    if (empty($requirements)) $errors[] = "Job requirements are required";
    if (empty($contact_email)) $errors[] = "Contact email is required";
    if (!filter_var($contact_email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";

    if (empty($errors)) {
        $sql = "INSERT INTO jobs (posted_by, alumni_id, title, company, location, job_type, description, requirements, salary_range, contact_email, deadline, is_approved) \
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";
        $stmt = $pdo->prepare($sql);

        if ($stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $title, $company, $location, $job_type, $description, $requirements, $salary_range, $contact_email, $deadline])) {
            // Send job post notification to admins if enabled
            if (defined('NOTIFY_JOB_POST_ENABLED') && NOTIFY_JOB_POST_ENABLED && defined('NOTIFY_JOB_POST_TO_EMAIL')) {
                require_once __DIR__ . '/../includes/mailer.php';
                
                // Get poster name
                $q = $pdo->prepare("SELECT first_name, last_name FROM alumni WHERE id = ?");
                $q->execute([$_SESSION['user_id']]);
                $user = $q->fetch(PDO::FETCH_ASSOC);
                $poster_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                
                // Compose notification email
                $subject = "New Job Posting Notification: {$title}";
                $body = "<p>A new job posting has been submitted for review.</p>" .
                        "<p><strong>Details:</strong></p>" .
                        "<ul>" .
                        "<li><strong>Title:</strong> " . htmlspecialchars($title) . "</li>" .
                        "<li><strong>Company:</strong> " . htmlspecialchars($company) . "</li>" .
                        "<li><strong>Location:</strong> " . htmlspecialchars($location) . "</li>" .
                        "<li><strong>Type:</strong> " . htmlspecialchars($job_type) . "</li>" .
                        "<li><strong>Posted by:</strong> " . htmlspecialchars($poster_name) . "</li>" .
                        "</ul>" .
                        "<p><a href='" . BASE_URL . "/admin/job-posts.php'>Review in Admin Panel</a></p>";
                
                @sendMail(NOTIFY_JOB_POST_TO_EMAIL, $subject, $body);
            }
            
            setAlert('Job posting submitted successfully! It will be reviewed by an admin.', 'success');
            redirect('/alumni/jobs.php');
        } else {
            $errors[] = "Failed to create job posting. Please try again.";
        }
    }
}

include '../includes/header.php';
include '../includes/navigation.php';
?>

<div class="main-content">
    <div class="container">
        <div class="page-header">
            <h2>Post a Job</h2>
            <p>Share a job opportunity with your fellow alumni. Submissions will be reviewed by an admin.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php displayAlert(); ?>

        <div class="card">
            <form method="POST" action="">
                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="title">Job Title *</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="company">Company Name *</label>
                        <input type="text" id="company" name="company" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="location">Location *</label>
                        <input type="text" id="location" name="location" class="form-control" required placeholder="e.g., Manila, Philippines">
                    </div>

                    <div class="form-group">
                        <label for="job_type">Job Type *</label>
                        <select id="job_type" name="job_type" class="form-control" required>
                            <option value="">Select job type...</option>
                            <?php foreach ($job_types as $type): ?>
                                <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="salary_range">Salary Range</label>
                        <input type="text" id="salary_range" name="salary_range" class="form-control" placeholder="e.g., ₱30,000 - ₱40,000">
                    </div>

                    <div class="form-group">
                        <label for="deadline">Application Deadline</label>
                        <input type="date" id="deadline" name="deadline" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Job Description *</label>
                    <textarea id="description" name="description" class="form-control" rows="5" required></textarea>
                </div>

                <div class="form-group">
                    <label for="requirements">Job Requirements *</label>
                    <textarea id="requirements" name="requirements" class="form-control" rows="5" required></textarea>
                </div>

                <div class="form-group">
                    <label for="contact_email">Contact Email *</label>
                    <input type="email" id="contact_email" name="contact_email" class="form-control" required>
                </div>

                <button type="submit" class="btn">Post Job</button>
            </form>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
