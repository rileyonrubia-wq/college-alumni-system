<?php
require_once __DIR__ . '/../config.php';

if (!isAdmin()) {
    setAlert('Access denied. Admin login required.', 'error');
    redirect('/auth/login.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitizeInput($_POST['title']);
    $content = sanitizeInput($_POST['content']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($title) || empty($content)) {
        setAlert('Title and content are required.', 'error');
    } else {
        $stmt = $pdo->prepare("INSERT INTO announcements (created_by, title, content, is_active) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$_SESSION['user_id'], $title, $content, $is_active])) {
            setAlert('Announcement created successfully!', 'success');
            redirect('/admin/announcements.php');
        } else {
            setAlert('Failed to create announcement.', 'error');
        }
    }
}

// Handle actions
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $stmt = $pdo->prepare("UPDATE announcements SET is_active = NOT is_active WHERE id = ?");
    $stmt->execute([$id]);
    setAlert('Announcement status updated!', 'success');
    redirect('/admin/announcements.php');
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
    if ($stmt->execute([$id])) {
        setAlert('Announcement deleted successfully!', 'success');
    }
    redirect('/admin/announcements.php');
}

$stmt = $pdo->query("SELECT a.*, ad.username as admin_name FROM announcements a LEFT JOIN admin ad ON a.created_by = ad.id ORDER BY a.post_date DESC");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Manage Announcements';
include 'includes/admin_sidebar.php';
?>

        <div class="page-header">
            <div>
                <h2>Manage Announcements</h2>
                <p>Create and manage system announcements</p>
            </div>
        </div>

        <?php if (isset($_SESSION['alert'])): ?>
            <div class="alert alert-<?php echo $_SESSION['alert']['type']; ?>">
                <?php echo $_SESSION['alert']['message']; unset($_SESSION['alert']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-2">
            <!-- Create Announcement Form -->
            <div class="card">
                <div class="card-header">
                    <h3>Create New Announcement</h3>
                </div>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input type="text" id="title" name="title" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="content">Content *</label>
                        <textarea id="content" name="content" class="form-control" rows="6" required></textarea>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Active (visible to users)</span>
                        </label>
                    </div>

                    <button type="submit" class="btn">Create Announcement</button>
                </form>
            </div>

            <!-- Announcements List -->
            <div class="card">
                <div class="card-header">
                    <h3>All Announcements (<?php echo count($announcements); ?>)</h3>
                </div>
                
                <?php if ($announcements): ?>
                    <div class="announcements-list">
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-item <?php echo !$announcement['is_active'] ? 'inactive' : ''; ?>">
                                <div class="announcement-header">
                                    <h4><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                    <div class="announcement-meta">
                                        <span>By: <?php echo htmlspecialchars($announcement['admin_name']); ?></span>
                                        <span>Date: <?php echo date('M j, Y g:i A', strtotime($announcement['post_date'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="announcement-content">
                                    <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                                </div>
                                
                                <div class="announcement-actions">
                                    <span class="status-badge <?php echo $announcement['is_active'] ? 'status-approved' : 'status-inactive'; ?>">
                                        <?php echo $announcement['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                    
                                    <div class="action-buttons">
                                        <a href="?toggle=<?php echo $announcement['id']; ?>" class="btn btn-sm <?php echo $announcement['is_active'] ? 'btn-reject' : 'btn-approve'; ?>">
                                            <?php echo $announcement['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                        </a>
                                        <a href="?delete=<?php echo $announcement['id']; ?>" class="btn btn-sm btn-reject" onclick="return confirm('Are you sure you want to delete this announcement?')">Delete</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>No Announcements</h3>
                        <p>Create your first announcement using the form on the left.</p>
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