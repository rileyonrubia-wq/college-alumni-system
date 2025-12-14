<?php
require_once __DIR__ . '/../config.php';

if (!isAdmin()) {
    setAlert('Access denied. Admin login required.', 'error');
    redirect('/auth/login.php');
}

// Determine which date column exists for events (event_date or start_date)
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
    // ignore - table may not exist yet
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $dateVal = $_POST['event_date'] ?? null;

    if (empty($title) || empty($description)) {
        setAlert('Title and description are required.', 'error');
    } else {
        try {
            if ($evt_date_col && $dateVal) {
                $sql = "INSERT INTO events (created_by, title, description, {$evt_date_col}, is_active) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $ok = $stmt->execute([$_SESSION['user_id'], $title, $description, $dateVal, $is_active]);
            } elseif ($evt_date_col) {
                // insert null date
                $sql = "INSERT INTO events (created_by, title, description, {$evt_date_col}, is_active) VALUES (?, ?, ?, NULL, ?)";
                $stmt = $pdo->prepare($sql);
                $ok = $stmt->execute([$_SESSION['user_id'], $title, $description, $is_active]);
            } else {
                // no date column - insert without date
                $sql = "INSERT INTO events (created_by, title, description, is_active) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $ok = $stmt->execute([$_SESSION['user_id'], $title, $description, $is_active]);
            }

            if ($ok) {
                setAlert('Event created successfully!', 'success');
                redirect('/admin/events.php');
            } else {
                setAlert('Failed to create event.', 'error');
            }
        } catch (Exception $e) {
            setAlert('Database error: ' . $e->getMessage(), 'error');
        }
    }
}

// Handle toggle active
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $stmt = $pdo->prepare("UPDATE events SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    setAlert('Event status updated!', 'success');
    redirect('/admin/events.php');
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ?");
    if ($stmt->execute([$id])) {
        setAlert('Event deleted successfully!', 'success');
    } else {
        setAlert('Failed to delete event.', 'error');
    }
    redirect('/admin/events.php');
}

// Fetch events for listing; try to show date column if present
$date_select = $evt_date_col ? "e.{$evt_date_col} AS event_date" : "NULL AS event_date";
$stmt = $pdo->query("SELECT e.*, ad.username as admin_name, {$date_select} FROM events e LEFT JOIN admin ad ON e.created_by = ad.id ORDER BY " . ($evt_date_col ? "e.{$evt_date_col} DESC" : "e.id DESC"));
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Manage Events';
include 'includes/admin_sidebar.php';
?>

        <div class="page-header">
            <div>
                <h2>Manage Events</h2>
                <p>Create and manage system events</p>
            </div>
        </div>

        <?php if (isset($_SESSION['alert'])): ?>
            <div class="alert alert-<?php echo $_SESSION['alert']['type']; ?>">
                <?php echo $_SESSION['alert']['message']; unset($_SESSION['alert']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-2">
            <!-- Create Event Form -->
            <div class="card">
                <div class="card-header">
                    <h3>Create New Event</h3>
                </div>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" class="form-control" rows="6" required></textarea>
                    </div>

                    <?php if ($evt_date_col): ?>
                    <div class="form-group">
                        <label for="event_date">Event Date</label>
                        <input type="date" id="event_date" name="event_date" class="form-control">
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Active (visible to users)</span>
                        </label>
                    </div>

                    <button type="submit" class="btn">Create Event</button>
                </form>
            </div>

            <!-- Events List -->
            <div class="card">
                <div class="card-header">
                    <h3>All Events (<?php echo count($events); ?>)</h3>
                </div>
                <?php if ($events): ?>
                    <div class="announcements-list">
                        <?php foreach ($events as $event): ?>
                            <div class="announcement-item <?php echo !$event['is_active'] ? 'inactive' : ''; ?>">
                                <div class="announcement-header">
                                    <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                                    <div class="announcement-meta">
                                        <span>By: <?php echo htmlspecialchars($event['admin_name']); ?></span>
                                        <span>Date: <?php echo $event['event_date'] ? date('M j, Y', strtotime($event['event_date'])) : 'TBA'; ?></span>
                                    </div>
                                </div>

                                <div class="announcement-content">
                                    <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                                </div>

                                <div class="announcement-actions">
                                    <span class="status-badge <?php echo $event['is_active'] ? 'status-approved' : 'status-inactive'; ?>">
                                        <?php echo $event['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>

                                    <div class="action-buttons">
                                        <a href="?toggle=<?php echo $event['id']; ?>" class="btn btn-sm <?php echo $event['is_active'] ? 'btn-reject' : 'btn-approve'; ?>">
                                            <?php echo $event['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </a>
                                        <a href="?delete=<?php echo $event['id']; ?>" class="btn btn-sm btn-reject" onclick="return confirm('Are you sure you want to delete this event?')">Delete</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>No Events</h3>
                        <p>Create your first event using the form on the left.</p>
                    </div>
                <?php endif; ?>
            </div>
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
