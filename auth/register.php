<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/email-templates.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $student_id = sanitizeInput($_POST['student_id'] ?? '');
    $first_name = sanitizeInput($_POST['first_name'] ?? '');
    $middle_initial = sanitizeInput($_POST['middle_initial'] ?? '');
    $last_name = sanitizeInput($_POST['last_name'] ?? '');
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $graduation_year = sanitizeInput($_POST['graduation_year']);
    $course = sanitizeInput($_POST['course'] ?? $_POST['department'] ?? '');

    // Validation
    if (empty($student_id)) {
        $errors[] = "Student ID is required";
    }

    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }

    if (empty($first_name)) {
        $errors[] = "First name is required";
    }

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (empty($graduation_year)) {
        $errors[] = "Graduation year is required";
    }

    if (empty($course)) {
        $errors[] = "Course/Department is required";
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM alumni WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Email already exists";
    }

    if (empty($errors)) {
        // Hash password
        $hashed_password = md5($password);

        // Insert alumni
        $stmt = $pdo->prepare("INSERT INTO alumni (student_id, first_name, middle_initial, last_name, email, password, graduation_year, course, is_approved) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)");
        if ($stmt->execute([$student_id, $middle_initial, $first_name, $last_name, $email, $hashed_password, $graduation_year, $course])) {
            // Send welcome email
            $alumni_data = [
                'student_id' => $student_id,
                'first_name' => $first_name,
                'middle_initial' => $middle_initial,
                'last_name' => $last_name,
                'email' => $email,
                'graduation_year' => $graduation_year,
                'course' => $course
            ];
            $email_template = getRegistrationWelcomeEmail($alumni_data);
            sendMail($email, $email_template['subject'], $email_template['html']);

            setAlert('Registration successful! Please wait for admin approval.', 'success');
            redirect('/auth/login.php');
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <div class="auth-container">
            <div class="auth-card">
                <h2>Alumni Registration</h2>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo $error; ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="student_id">Student ID *</label>
                        <input type="text" id="student_id" name="student_id" class="form-control" value="<?php echo isset($_POST['student_id']) ? $_POST['student_id'] : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input type="text" id="last_name" name="last_name" class="form-control" value="<?php echo isset($_POST['last_name']) ? $_POST['last_name'] : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input type="text" id="first_name" name="first_name" class="form-control" value="<?php echo isset($_POST['first_name']) ? $_POST['first_name'] : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="middle_initial">Middle Initial</label>
                        <input type="text" id="middle_initial" name="middle_initial" maxlength="1" class="form-control" value="<?php echo isset($_POST['middle_initial']) ? $_POST['middle_initial'] : ''; ?>" placeholder="Optional">
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="graduation_year">Graduation Year *</label>
                        <select id="graduation_year" name="graduation_year" class="form-control" required>
                            <option value="">Select Year</option>
                            <?php for ($year = date('Y'); $year >= 1990; $year--): ?>
                                <option value="<?php echo $year; ?>" <?php echo (isset($_POST['graduation_year']) && $_POST['graduation_year'] == $year) ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="course">Course *</label>
                        <select id="course" name="course" class="form-control" required>
                            <option value="">Select Course</option>
                            <option value="BSCS" <?php echo (isset($_POST['course']) && $_POST['course'] == 'BSCS') ? 'selected' : ''; ?>>BSCS - Computer Science</option>
                            <option value="BSIT" <?php echo (isset($_POST['course']) && $_POST['course'] == 'BSIT') ? 'selected' : ''; ?>>BSIT - Information Technology</option>
                            <option value="BSIS" <?php echo (isset($_POST['course']) && $_POST['course'] == 'BSIS') ? 'selected' : ''; ?>>BSIS - Information Systems</option>
                            <option value="BSCpE" <?php echo (isset($_POST['course']) && $_POST['course'] == 'BSCpE') ? 'selected' : ''; ?>>BSCpE - Computer Engineering</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn" style="width: 100%;">Register</button>
                </form>

                <div class="auth-links">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>