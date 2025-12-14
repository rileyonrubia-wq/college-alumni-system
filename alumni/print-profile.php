<?php
require_once __DIR__ . '/../config.php';

// Get profile id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    http_response_code(400);
    echo "Invalid profile ID";
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM alumni WHERE id = ? AND is_approved = 1 AND is_active = 1 LIMIT 1");
    $stmt->execute([$id]);
    $alumni = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Fallback for legacy column sets
    try {
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, course, graduation_year, company, current_job, photo, student_id, contact_number, linkedin_url, facebook_url, portfolio_url, expertise, bio, is_mentor, job_referral FROM alumni WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $alumni = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $ee) {
        $alumni = false;
    }
}

if (!$alumni) {
    http_response_code(404);
    echo "Profile not found or not available.";
    exit;
}

$full_name = trim((($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? '')));
$display_course = $alumni['course'] ?? '';
$display_graduation = $alumni['graduation_year'] ?? '';
$portfolio_value = $alumni['portfolio_url'] ?? '';
$expertise = $alumni['expertise'] ?? '';
$bio = $alumni['bio'] ?? '';
$contact_number = $alumni['contact_number'] ?? '';
$student_id = $alumni['student_id'] ?? '';
$email = $alumni['email'] ?? '';
$has_linkedin = !empty($alumni['linkedin_url'] ?? '');
$has_facebook = !empty($alumni['facebook_url'] ?? '');
$is_mentor = !empty($alumni['is_mentor'] ?? 0);
$is_referral = !empty($alumni['job_referral'] ?? 0);

// Support format parameter: 'text' for plain text output, otherwise render minimal HTML for printing
$format = isset($_GET['format']) ? strtolower(trim($_GET['format'])) : '';
if ($format === 'text') {
    // Output as plain text for quick copy/print
    header('Content-Type: text/plain; charset=utf-8');
    $lines = [];
    $lines[] = "Name: " . $full_name;
    $lines[] = "Course: " . ($display_course ?: '—') . " • Class of " . ($display_graduation ?: '—');
    $lines[] = "Current Position: " . (!empty($alumni['current_job']) ? $alumni['current_job'] : '—') . (!empty($alumni['company']) ? ' at ' . $alumni['company'] : '');
    $lines[] = "Phone: " . ($contact_number ?: '—');
    $lines[] = "Email: " . ($email ?: '—');
    if (!empty($student_id)) $lines[] = "Student ID: " . $student_id;
    if (!empty($portfolio_value)) {
        if (filter_var($portfolio_value, FILTER_VALIDATE_URL)) {
            $lines[] = "Portfolio: " . $portfolio_value;
        } else {
            $lines[] = "Portfolio:\n" . preg_replace('/\r\n|\r|\n/', "\n", $portfolio_value);
        }
    }
    if (!empty($expertise)) {
        $tags = array_filter(array_map('trim', explode(',', $expertise)));
        $lines[] = "Expertise: " . (!empty($tags) ? implode(', ', $tags) : '—');
    }
    if (!empty($bio)) { $lines[] = "Biography:"; $lines[] = preg_replace('/\r\n|\r|\n/', "\n", $bio); }
    $lines[] = "Mentoring: " . ($is_mentor ? 'Yes' : 'No') . ($is_referral ? ' • Open for referrals' : '');
    $lines[] = "\nPrinted from " . (defined('BASE_URL') ? BASE_URL : 'site') . " on " . date('Y-m-d H:i');
    echo implode("\n", $lines);
    exit;
}

// Simple page output: minimal HTML for printing
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Profile - <?php echo htmlspecialchars($full_name); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; margin: 20px; color: #222; }
        h1 { font-size: 22px; margin: 0 0 8px 0; }
        p { margin: 6px 0; }
        .muted { color: #666; }
        .section { margin-top: 12px; }
        .label { font-weight: bold; }
        .tags { margin-top: 6px; }
        .tag { display:inline-block; background:#f2f2f2; padding: 3px 8px; border-radius:4px; margin-right: 6px; font-size: .9rem; }
        .meta { margin-top: 8px; }
        .hr { height:1px; background:#ccc; margin:16px 0; }
        @media print { body { margin: 8mm; } }
    </style>
</head>
<body>
    <script>
        // auto-open print dialog after page loads for convenience
        window.addEventListener('load', function() {
            setTimeout(function(){ window.print(); }, 300);
        });
    </script>

    <h1><?php echo htmlspecialchars($full_name); ?></h1>
    <p class="muted"><?php echo htmlspecialchars($display_course); ?> • Class of <?php echo htmlspecialchars($display_graduation); ?></p>

    <div class="hr"></div>

    <div class="section">
        <div class="label">Current Position:</div>
        <p><?php echo !empty($alumni['current_job']) ? htmlspecialchars($alumni['current_job']) : '—'; ?><?php echo (!empty($alumni['company']) ? ' at ' . htmlspecialchars($alumni['company']) : ''); ?></p>
    </div>

    <div class="section">
        <div class="label">Contact Information</div>
        <p><?php echo !empty($contact_number) ? ('Phone: ' . htmlspecialchars($contact_number)) : 'Phone: —'; ?></p>
        <p><?php echo !empty($email) ? ('Email: ' . htmlspecialchars($email)) : 'Email: —'; ?></p>
        <?php if (!empty($student_id)): ?><p>Student ID: <?php echo htmlspecialchars($student_id); ?></p><?php endif; ?>
        <p>
            <?php if ($has_linkedin): ?>LinkedIn: <?php echo htmlspecialchars($alumni['linkedin_url']); ?><br><?php endif; ?>
            <?php if ($has_facebook): ?>Facebook: <?php echo htmlspecialchars($alumni['facebook_url']); ?><br><?php endif; ?>
        </p>
    </div>

    <?php if (!empty($portfolio_value)): ?>
    <div class="section">
        <div class="label">Portfolio</div>
        <p>
            <?php if (filter_var($portfolio_value, FILTER_VALIDATE_URL)): ?>
                <?php echo htmlspecialchars($portfolio_value); ?>
            <?php else: ?>
                <?php echo nl2br(htmlspecialchars($portfolio_value)); ?>
            <?php endif; ?>
        </p>
    </div>
    <?php endif; ?>

    <?php if (!empty($expertise)): ?>
    <div class="section">
        <div class="label">Expertise</div>
        <div class="tags">
            <?php $tags = array_filter(array_map('trim', explode(',', $expertise))); foreach ($tags as $tag): ?>
                <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="section">
        <div class="label">Biography</div>
        <p><?php echo !empty($bio) ? nl2br(htmlspecialchars($bio)) : '—'; ?></p>
    </div>

    <div class="section meta">
        <div class="label">Preferences</div>
        <p>
            <?php if ($is_mentor): ?>Available for mentoring<?php else: ?>Not available for mentoring<?php endif; ?><?php echo ($is_referral ? ' • Open to job referrals' : ''); ?>
        </p>
    </div>

    <div class="hr"></div>

    <p class="muted">Printed from <?php echo htmlspecialchars(BASE_URL); ?> on <?php echo date('Y-m-d H:i'); ?></p>
</body>
</html>
