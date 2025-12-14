<?php
require_once __DIR__ . '/../config.php';

// Get profile id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    setAlert('Invalid profile ID', 'error');
    redirect('/alumni/directory.php');
}

try {
    $stmt = $pdo->prepare("SELECT * FROM alumni WHERE id = ? AND is_approved = 1 AND is_active = 1 LIMIT 1");
    $stmt->execute([$id]);
    $alumni = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // In case the column structure is different, attempt a safer fetch
    try {
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, course, graduation_year, company, current_job, photo FROM alumni WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $alumni = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $ee) {
        $alumni = false;
    }
}

if (!$alumni) {
    setAlert('Profile not found or not available', 'error');
    redirect('/alumni/directory.php');
}

$full_name = trim((($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? '')));

// Determine if some optional columns exist in the result
$has_expertise = array_key_exists('expertise', $alumni) && !empty($alumni['expertise'] ?? '');
$has_contact = array_key_exists('contact_number', $alumni) && !empty($alumni['contact_number'] ?? '');
$has_linkedin = array_key_exists('linkedin_url', $alumni) && !empty($alumni['linkedin_url'] ?? '');
$has_facebook = array_key_exists('facebook_url', $alumni) && !empty($alumni['facebook_url'] ?? '');
$has_portfolio = array_key_exists('portfolio_url', $alumni) && !empty($alumni['portfolio_url'] ?? '');
$has_student_id = array_key_exists('student_id', $alumni) && !empty($alumni['student_id'] ?? '');
$has_mentor = array_key_exists('is_mentor', $alumni) && !empty($alumni['is_mentor'] ?? 0);
$has_referral = array_key_exists('job_referral', $alumni) && !empty($alumni['job_referral'] ?? 0);

?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <?php displayAlert(); ?>

        <div class="page-header">
            <h2><?php echo htmlspecialchars($full_name); ?></h2>
            <p><?php echo htmlspecialchars($alumni['course'] ?? ''); ?> • <?php echo htmlspecialchars($alumni['graduation_year'] ?? ''); ?></p>
        </div>

        <div class="grid grid-3">
            <div class="card" style="text-align:center;">
                <div style="width: 140px; height: 140px; border-radius: 50%; margin: 0 auto 1rem; overflow: hidden;">
                    <?php if (!empty($alumni['photo'] ?? '')): ?>
                        <img src="<?php echo BASE_URL . '/assets/img/profiles/' . ($alumni['photo'] ?? ''); ?>" alt="<?php echo htmlspecialchars($full_name); ?>" style="width:100%; height:100%; object-fit:cover;">
                    <?php else: ?>
                        <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; background: var(--light-green); color:var(--primary-green); font-weight:bold; font-size:2rem;">
                            <?php echo substr($full_name, 0, 1); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="margin-bottom: 0.5rem;">
                    <strong><?php echo htmlspecialchars($alumni['current_job'] ?? ''); ?></strong>
                    <?php if (!empty($alumni['company'] ?? '')): ?>
                        <div style="color: #666; font-size: 0.95rem; margin-top: 0.4rem;">at <?php echo htmlspecialchars($alumni['company']); ?></div>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 1rem; display:flex; gap:0.5rem; justify-content:center; flex-wrap:wrap;">
                    <?php if ($has_linkedin): ?>
                        <a href="<?php echo htmlspecialchars($alumni['linkedin_url']); ?>" class="btn btn-sm" target="_blank" style="background:#0077b5;">LinkedIn</a>
                    <?php endif; ?>
                    <?php if ($has_portfolio): ?>
                        <?php
                        $portfolio_value = $alumni['portfolio_url'] ?? '';
                        if (filter_var($portfolio_value, FILTER_VALIDATE_URL)) {
                            echo '<a href="' . htmlspecialchars($portfolio_value) . '" class="btn btn-sm" target="_blank" style="background:#333;">Portfolio</a>';
                        } else {
                            echo '<div class="portfolio-description" style="background:#f9f9f9; padding: 0.5rem; border-radius: 6px; color:#333; max-width:320px;">' . nl2br(htmlspecialchars($portfolio_value)) . '</div>';
                        }
                        ?>
                    <?php endif; ?>
                    <?php if ($has_facebook): ?>
                        <a href="<?php echo htmlspecialchars($alumni['facebook_url']); ?>" class="btn btn-sm" target="_blank" style="background:#4267B2;">Facebook</a>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 1rem;">
                    <?php if ($has_contact): ?>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($alumni['contact_number']); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($alumni['email'] ?? '')): ?>
                        <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($alumni['email']); ?>"><?php echo htmlspecialchars($alumni['email']); ?></a></p>
                    <?php endif; ?>

                    <?php if ($has_student_id): ?>
                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($alumni['student_id']); ?></p>
                    <?php endif; ?>
                </div>

                <div style="margin-top: 1rem; display:flex; gap:0.5rem; justify-content:center; align-items:center;">
                    <a href="<?php echo BASE_URL; ?>/alumni/print-profile.php?id=<?php echo intval($id); ?>" class="btn" target="_blank" rel="noopener noreferrer" style="margin-left:0.5rem;">Print Profile</a>
                    <!-- Text version link removed per request -->
                    <?php if (isLoggedIn() && (isAdmin() || $_SESSION['user_id'] == $alumni['id'])): ?>
                        <a href="<?php echo BASE_URL; ?>/alumni/profile.php" class="btn" style="margin-left:0.5rem;">Edit Profile</a>
                    <?php endif; ?>
                </div>

            </div>

            <div class="card" style="grid-column: span 2;">
                <div class="card-header">
                    <h3>About</h3>
                </div>

                <div style="padding: 1rem;">
                    <?php if (!empty($alumni['expertise'] ?? '') && $has_expertise): ?>
                        <div style="margin-bottom:1rem;">
                            <strong>Expertise</strong>
                            <div style="margin-top:0.5rem;">
                                <?php $tags = array_filter(array_map('trim', explode(',', $alumni['expertise']))); foreach ($tags as $tag): ?>
                                    <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($alumni['bio'] ?? '')): ?>
                        <div style="white-space: pre-wrap;"><?php echo htmlspecialchars($alumni['bio']); ?></div>
                    <?php else: ?>
                        <p style="color:#666;">No biography provided.</p>
                    <?php endif; ?>

                    <div style="margin-top:1.5rem;"> 
                        <?php if ($has_mentor): ?>
                            <span class="badge badge-mentor">Available for Mentoring</span>
                        <?php endif; ?>
                        <?php if ($has_referral): ?>
                            <span class="badge badge-referral">Open to Job Referrals</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
