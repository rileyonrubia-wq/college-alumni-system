<?php
require_once 'config.php';
requireLogin(); // Require login to access this page

// Get recent announcements
$stmt = $pdo->query("SELECT * FROM announcements WHERE is_active = 1 ORDER BY post_date DESC LIMIT 3");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming events (flexible date column detection)
$evt_date_col = null;
try {
    $col = $pdo->query("SHOW COLUMNS FROM events LIKE 'event_date'")->fetchAll(PDO::FETCH_ASSOC);
    if (count($col)) {
        $evt_date_col = 'event_date';
    } else {
        $col = $pdo->query("SHOW COLUMNS FROM events LIKE 'start_date'")->fetchAll(PDO::FETCH_ASSOC);
        if (count($col)) {
            $evt_date_col = 'start_date';
        } else {
            $col = $pdo->query("SHOW COLUMNS FROM events LIKE 'date'")->fetchAll(PDO::FETCH_ASSOC);
            if (count($col)) {
                $evt_date_col = 'date';
            }
        }
    }
} catch (Exception $e) {
    $evt_date_col = null;
}

try {
    if ($evt_date_col) {
        $stmt = $pdo->query("SELECT id, title, description, {$evt_date_col} AS event_date FROM events WHERE is_active = 1 AND ({$evt_date_col} IS NULL OR {$evt_date_col} >= CURDATE()) ORDER BY {$evt_date_col} ASC LIMIT 3");
    } else {
        $stmt = $pdo->query("SELECT id, title, description, NULL AS event_date FROM events WHERE is_active = 1 LIMIT 3");
    }
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $events = [];
}

// Get alumni statistics
$total_alumni = getAlumniCount($pdo);
$recent_alumni = getRecentAlumni($pdo, 6);
$job_posts_count = getJobPostsCount($pdo);
$events_count = getEventsCount($pdo);
$alumni_by_course = getAlumniByCourse($pdo);
?>

<?php include 'includes/header.php'; ?>
<?php include 'includes/navigation.php'; ?>

<div class="main-content">
    <div class="container">
        <?php displayAlert(); ?>
        
        <div class="page-header">
            <h2>Welcome to College of Computing Studies</h2>
            <p>Connecting alumni, fostering relationships, and building opportunities</p>
        </div>

<!-- Statistics Section - Simple Grid -->
<div class="stats-grid-simple">
    <div class="stat-item">
        <div class="stat-number"><?php echo $total_alumni; ?></div>
        <div class="stat-label">Total Alumni</div>
    </div>
    <div class="stat-item">
        <div class="stat-number"><?php echo $job_posts_count; ?></div>
        <div class="stat-label">Job Opportunities</div>
    </div>
    <div class="stat-item">
        <div class="stat-number"><?php echo $events_count; ?></div>
        <div class="stat-label">Upcoming Events</div>
    </div>
    <div class="stat-item">
        <div class="stat-number">3</div>
        <div class="stat-label">Courses</div>
    </div>
</div>
            <!-- Upcoming Events Section -->
            <div class="card">
                <div class="card-header">
                    <h3>Upcoming Events</h3>
                </div>
                <?php if ($events): ?>
                    <div class="events-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                        <?php foreach ($events as $e): ?>
                            <div class="event-card card" style="padding:1rem;">
                                <h4 style="margin:0 0 0.5rem; color:var(--primary-green);"><?php echo htmlspecialchars($e['title']); ?></h4>
                                <div style="color:#666; font-size:0.9rem; margin-bottom:0.5rem;">
                                    <?php echo !empty($e['event_date']) ? date('M j, Y', strtotime($e['event_date'])) : 'Date TBA'; ?>
                                </div>
                                <div style="color:var(--text-dark); font-size:0.95rem;">
                                    <?php echo nl2br(htmlspecialchars(substr($e['description'], 0, 160))); ?><?php if (strlen($e['description']) > 160) echo '...'; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>No Upcoming Events</h3>
                        <p>There are no upcoming events at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        <!-- Rest of your index.php content remains the same -->
        <!-- ... (copy the rest from the previous index.php) ... -->
        
    </div>
</div>

<?php include 'includes/footer.php'; ?>