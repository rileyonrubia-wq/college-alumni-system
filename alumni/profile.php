<?php
require_once __DIR__ . '/../config.php';

if (!isLoggedIn() || isAdmin()) {
    setAlert('Access denied. Please login as alumni.', 'error');
    redirect('/auth/login.php');
}

$errors = [];
$success = '';

// Get current alumni data
$stmt = $pdo->prepare("SELECT * FROM alumni WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$alumni = $stmt->fetch(PDO::FETCH_ASSOC);

// Build full name from first_name + last_name for display compatibility
$full_name = trim(($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $current_job = sanitizeInput($_POST['current_job']);
    if ($current_job === 'Other' && !empty($_POST['other_job'])) {
        $current_job = sanitizeInput($_POST['other_job']);
    }
    $course = sanitizeInput($_POST['course']);
    $company = sanitizeInput($_POST['company']);
    $contact_number = sanitizeInput($_POST['contact_number']);
    $linkedin_url = sanitizeInput($_POST['linkedin_url']);
    // old portfolio_url field is now used for a portfolio description;
    // we will store the textarea value into the same DB column `portfolio_url`
    $portfolio = sanitizeInput($_POST['portfolio'] ?? '');
    $facebook_url = sanitizeInput($_POST['facebook_url']);

    // Validation
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }

            if (empty($errors)) {
        // Handle photo upload
        $photo = $alumni['photo'] ?? '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../assets/img/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $new_filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;

            // Check file type
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                    // Delete old photo if exists
                    if ($photo && file_exists($upload_dir . $photo)) {
                        unlink($upload_dir . $photo);
                    }
                    $photo = $new_filename;
                }
            } else {
                $errors[] = "Only JPG, JPEG, PNG, and GIF files are allowed.";
            }
        }

        if (empty($errors)) {
            // Update alumni profile (store into first_name / last_name)
            $stmt = $pdo->prepare("UPDATE alumni SET first_name = ?, last_name = ?, current_job = ?, course = ?, company = ?, contact_number = ?, linkedin_url = ?, portfolio_url = ?, facebook_url = ?, photo = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");

            if ($stmt->execute([$first_name, $last_name, $current_job, $course, $company, $contact_number, $linkedin_url, $portfolio, $facebook_url, $photo, $_SESSION['user_id']])) {
                // Update session name to concatenated full name
                // We store last name, first name in session
                $_SESSION['name'] = trim($last_name . ', ' . $first_name);
                setAlert('Profile updated successfully!', 'success');
                redirect('/alumni/profile.php');
            } else {
                $errors[] = "Failed to update profile. Please try again.";
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <?php displayAlert(); ?>
        
        <div class="page-header">
            <h2>My Profile</h2>
            <p>Update your personal and professional information</p>
        </div>

        <div class="grid grid-2">
            <!-- Profile Information -->
            <div class="card">
                <div class="card-header">
                    <h3>Profile Information</h3>
                </div>
                <!-- Removed left-side print action; moved it to the profile preview lower-right -->
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="photo">Profile Photo</label>
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                            <div style="width: 80px; height: 80px; border-radius: 50%; overflow: hidden; background: var(--light-green); display: flex; align-items: center; justify-content: center;">
                                <?php if (!empty($alumni['photo'] ?? '')): ?>
                                    <img src="<?php echo BASE_URL . '/assets/img/profiles/' . ($alumni['photo'] ?? ''); ?>" alt="Profile Photo" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <span style="font-size: 2rem; color: var(--primary-green); font-weight: bold;">
                                        <?php echo substr($full_name, 0, 1); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <input type="file" id="photo" name="photo" class="form-control" accept="image/*">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo htmlspecialchars($alumni['last_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo htmlspecialchars($alumni['first_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" class="form-control" value="<?php echo htmlspecialchars($alumni['email'] ?? ''); ?>" disabled>
                        <small style="color: #666;">Email cannot be changed</small>
                    </div>

                    <div class="form-group">
                        <label for="student_id">Student ID</label>
                        <input type="text" id="student_id" class="form-control" value="<?php echo htmlspecialchars($alumni['student_id'] ?? ''); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="graduation_year">Graduation Year</label>
                        <input type="text" id="graduation_year" class="form-control" value="<?php echo htmlspecialchars($alumni['graduation_year'] ?? ''); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="course">Course</label>
                        <?php
                        // Use standardized course codes in the DB and map to full names for display.
                        $course_map_full = [
                            'BSIT' => 'Bachelor of Science in Information Technology',
                            'BSCS' => 'Bachelor of Science in Computer Science',
                            'ACT'  => 'Associate in Computer Technology',
                        ];

                        // Support legacy full-name values: map them to codes when comparing for selection
                        $legacy_map = [
                            'Bachelor of Science in Information Management' => 'BSIT',
                            'Bachelor of Science in Computer Science' => 'BSCS',
                            'Associate in Computer Technology' => 'ACT',
                        ];

                        $current_course_raw = $alumni['course'] ?? '';
                        $current_course_code = '';
                        if (isset($course_map_full[$current_course_raw])) {
                            $current_course_code = $current_course_raw; // already a code
                        } elseif (isset($legacy_map[$current_course_raw])) {
                            $current_course_code = $legacy_map[$current_course_raw];
                        }
                        ?>
                        <select id="course" name="course" class="form-control">
                            <option value="">Select a course...</option>
                            <?php foreach ($course_map_full as $code => $full): ?>
                                <option value="<?php echo $code; ?>" <?php echo ($current_course_code === $code) ? 'selected' : ''; ?>><?php echo htmlspecialchars($full); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="current_job">Current Position/Job Title</label>
                        <?php
                        // Prepare known positions array so we can check for 'Other' and prefill the other_job input
                        $known_jobs = ['', 'Software Engineer', 'Web Developer', 'Data Scientist', 'Business Analyst', 'Project Manager', 'Product Manager', 'UI/UX Designer', 'Digital Marketing Manager', 'Systems Administrator', 'Network Engineer', 'Cloud Solutions Architect', 'DevOps Engineer', 'Quality Assurance Engineer', 'Database Administrator', 'IT Consultant', 'Technical Support Engineer', 'IT Manager', 'CTO', 'CEO', 'Freelancer'];
                        $is_current_job_other = !in_array($alumni['current_job'] ?? '', $known_jobs) && !empty($alumni['current_job']);
                        ?>
                        <select id="current_job" name="current_job" class="form-control customize-native">
                            <option value="">Select a position...</option>
                            <option value="Software Engineer" <?php echo ($alumni['current_job'] == 'Software Engineer') ? 'selected' : ''; ?>>Software Engineer</option>
                            <option value="Web Developer" <?php echo ($alumni['current_job'] == 'Web Developer') ? 'selected' : ''; ?>>Web Developer</option>
                            <option value="Data Scientist" <?php echo ($alumni['current_job'] == 'Data Scientist') ? 'selected' : ''; ?>>Data Scientist</option>
                            <option value="Business Analyst" <?php echo ($alumni['current_job'] == 'Business Analyst') ? 'selected' : ''; ?>>Business Analyst</option>
                            <option value="Project Manager" <?php echo ($alumni['current_job'] == 'Project Manager') ? 'selected' : ''; ?>>Project Manager</option>
                            <option value="Product Manager" <?php echo ($alumni['current_job'] == 'Product Manager') ? 'selected' : ''; ?>>Product Manager</option>
                            <option value="UI/UX Designer" <?php echo ($alumni['current_job'] == 'UI/UX Designer') ? 'selected' : ''; ?>>UI/UX Designer</option>
                            <option value="Digital Marketing Manager" <?php echo ($alumni['current_job'] == 'Digital Marketing Manager') ? 'selected' : ''; ?>>Digital Marketing Manager</option>
                            <option value="Systems Administrator" <?php echo ($alumni['current_job'] == 'Systems Administrator') ? 'selected' : ''; ?>>Systems Administrator</option>
                            <option value="Network Engineer" <?php echo ($alumni['current_job'] == 'Network Engineer') ? 'selected' : ''; ?>>Network Engineer</option>
                            <option value="Cloud Solutions Architect" <?php echo ($alumni['current_job'] == 'Cloud Solutions Architect') ? 'selected' : ''; ?>>Cloud Solutions Architect</option>
                            <option value="DevOps Engineer" <?php echo ($alumni['current_job'] == 'DevOps Engineer') ? 'selected' : ''; ?>>DevOps Engineer</option>
                            <option value="Quality Assurance Engineer" <?php echo ($alumni['current_job'] == 'Quality Assurance Engineer') ? 'selected' : ''; ?>>Quality Assurance Engineer</option>
                            <option value="Database Administrator" <?php echo ($alumni['current_job'] == 'Database Administrator') ? 'selected' : ''; ?>>Database Administrator</option>
                            <option value="IT Consultant" <?php echo ($alumni['current_job'] == 'IT Consultant') ? 'selected' : ''; ?>>IT Consultant</option>
                            <option value="Technical Support Engineer" <?php echo ($alumni['current_job'] == 'Technical Support Engineer') ? 'selected' : ''; ?>>Technical Support Engineer</option>
                            <option value="IT Manager" <?php echo ($alumni['current_job'] == 'IT Manager') ? 'selected' : ''; ?>>IT Manager</option>
                            <option value="CTO" <?php echo ($alumni['current_job'] == 'CTO') ? 'selected' : ''; ?>>CTO</option>
                            <option value="CEO" <?php echo ($alumni['current_job'] == 'CEO') ? 'selected' : ''; ?>>CEO</option>
                            <option value="Freelancer" <?php echo ($alumni['current_job'] == 'Freelancer') ? 'selected' : ''; ?>>Freelancer</option>
                            <option value="Other" <?php echo (!in_array($alumni['current_job'], ['', 'Software Engineer', 'Web Developer', 'Data Scientist', 'Business Analyst', 'Project Manager', 'Product Manager', 'UI/UX Designer', 'Digital Marketing Manager', 'Systems Administrator', 'Network Engineer', 'Cloud Solutions Architect', 'DevOps Engineer', 'Quality Assurance Engineer', 'Database Administrator', 'IT Consultant', 'Technical Support Engineer', 'IT Manager', 'CTO', 'CEO', 'Freelancer'])) ? 'selected' : ''; ?>>Other</option>
                        </select>
                        <input type="text" id="other_job" name="other_job" class="form-control" value="<?php echo htmlspecialchars($is_current_job_other ? $alumni['current_job'] : ''); ?>" style="display: <?php echo $is_current_job_other ? 'block' : 'none'; ?>; margin-top: 10px;" placeholder="Please specify your position">
                    </div>

                    <div class="form-group">
                        <label for="company">Company/Organization</label>
                        <input type="text" id="company" name="company" class="form-control" value="<?php echo htmlspecialchars($alumni['company'] ?? ''); ?>" placeholder="e.g., Tech Company Inc.">
                    </div>

                    <div class="form-group">
                        <label for="contact_number">Contact Number</label>
                        <input type="text" id="contact_number" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($alumni['contact_number'] ?? ''); ?>" placeholder="e.g., +63 912 345 6789">
                    </div>

                    <div class="form-group">
                        <label for="linkedin_url">LinkedIn Profile URL</label>
                        <input type="url" id="linkedin_url" name="linkedin_url" class="form-control" value="<?php echo htmlspecialchars($alumni['linkedin_url'] ?? ''); ?>" placeholder="https://linkedin.com/in/yourprofile">
                    </div>

                    <div class="form-group">
                        <label for="portfolio">Portfolio / Projects</label>
                        <textarea id="portfolio" name="portfolio" class="form-control" rows="4" placeholder="Describe your portfolio, showcase projects, or paste links to projects (one per line)"><?php echo htmlspecialchars($alumni['portfolio_url'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="facebook_url">Facebook Profile URL</label>
                        <input type="url" id="facebook_url" name="facebook_url" class="form-control" value="<?php echo htmlspecialchars($alumni['facebook_url'] ?? ''); ?>" placeholder="https://facebook.com/yourprofile">
                    </div>

                    <button type="submit" class="btn">Update Profile</button>
                </form>
            </div>

            <!-- Profile Preview -->
            <div class="card">
                <div class="card-header">
                    <h3>Profile Preview</h3>
                </div>
                <div style="text-align: center; padding: 2rem;">
                    <div style="width: 120px; height: 120px; border-radius: 50%; overflow: hidden; background: var(--light-green); margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; border: 3px solid var(--primary-green);">
                        <?php if (!empty($alumni['photo'] ?? '')): ?>
                            <img src="<?php echo BASE_URL . '/assets/img/profiles/' . ($alumni['photo'] ?? ''); ?>" alt="Profile Photo" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span style="font-size: 3rem; color: var(--primary-green); font-weight: bold;">
                                <?php echo substr($full_name, 0, 1); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <h3 style="color: var(--primary-green); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($full_name); ?></h3>
                    <p style="color: var(--text-dark); margin-bottom: 0.5rem;">
                        <?php
                        // Map stored course code to full name for display. Support legacy full-name values.
                        $display_course = $alumni['course'] ?? '';
                        $course_display_map = [
                            'BSIT' => 'Bachelor of Science in Information Technology',
                            'BSCS' => 'Bachelor of Science in Computer Science',
                            'ACT'  => 'Associate in Computer Technology',
                        ];
                        $legacy_to_code = [
                            'Bachelor of Science in Information Management' => 'BSIT',
                            'Bachelor of Science in Computer Science' => 'BSCS',
                            'Associate in Computer Technology' => 'ACT',
                        ];

                        if (isset($course_display_map[$display_course])) {
                            $display_course = $course_display_map[$display_course];
                        } elseif (isset($legacy_to_code[$display_course])) {
                            $display_course = $course_display_map[$legacy_to_code[$display_course]];
                        }

                        echo htmlspecialchars($display_course);
                        ?> • Class of <?php echo htmlspecialchars($alumni['graduation_year'] ?? ''); ?>
                    </p>
                    
                    <?php if ($alumni['current_job']): ?>
                        <p style="color: #666; margin-bottom: 1rem;">
                            <strong><?php echo htmlspecialchars($alumni['current_job']); ?></strong>
                            <?php if ($alumni['company']): ?>
                                at <?php echo htmlspecialchars($alumni['company']); ?>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>

                    <div style="margin-top: 2rem; text-align: left;">
                        <h4 style="color: var(--primary-green); margin-bottom: 1rem;">Contact Information</h4>
                        
                        <?php if ($alumni['contact_number']): ?>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($alumni['contact_number']); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($alumni['email']): ?>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($alumni['email']); ?></p>
                        <?php endif; ?>

                        <div style="margin-top: 1.5rem;">
                            <h4 style="color: var(--primary-green); margin-bottom: 1rem;">Social Links</h4>
                            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                <?php if (!empty($alumni['linkedin_url'] ?? '')): ?>
                                    <a href="<?php echo htmlspecialchars($alumni['linkedin_url'] ?? ''); ?>" target="_blank" class="btn btn-sm" style="background: #0077b5;">LinkedIn</a>
                                <?php endif; ?>
                                <?php if (!empty($alumni['facebook_url'] ?? '')): ?>
                                    <a href="<?php echo htmlspecialchars($alumni['facebook_url'] ?? ''); ?>" target="_blank" class="btn btn-sm" style="background: #1877f2;">Facebook</a>
                                <?php endif; ?>
                                <?php if (!empty($alumni['portfolio_url'] ?? '')): ?>
                                    <?php
                                    $portfolio_value = $alumni['portfolio_url'] ?? '';
                                    if (filter_var($portfolio_value, FILTER_VALIDATE_URL)) {
                                        echo '<a href="' . htmlspecialchars($portfolio_value) . '" target="_blank" class="btn btn-sm">Portfolio</a>';
                                    } else {
                                        // If it's not a URL, render it as a description block and preserve newlines
                                        echo '<div class="portfolio-description" style="background: #f9f9f9; padding: 0.75rem; border-radius: 6px;">' . nl2br(htmlspecialchars($portfolio_value)) . '</div>';
                                    }
                                    ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div style="margin-top: 1.25rem; display:flex; justify-content:flex-end; align-items:center;">
                            <a href="<?php echo BASE_URL; ?>/alumni/print-profile.php?id=<?php echo intval($_SESSION['user_id']); ?>" class="btn" target="_blank" rel="noopener noreferrer">Print My Profile</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Handle Current Job dropdown
document.getElementById('current_job').addEventListener('change', function() {
    var otherInput = document.getElementById('other_job');
    if (this.value === 'Other') {
        otherInput.style.display = 'block';
        otherInput.required = true;
    } else {
        otherInput.style.display = 'none';
        otherInput.required = false;
    }
});

// Show other input field if "Other" is selected on page load
if (document.getElementById('current_job').value === 'Other') {
    document.getElementById('other_job').style.display = 'block';
}
</script>

<?php include '../includes/footer.php'; ?>