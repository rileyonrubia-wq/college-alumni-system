<?php
require_once __DIR__ . '/../config.php';

if (!isAdmin()) {
    setAlert('Access denied. Admin login required.', 'error');
    redirect('/auth/login.php');
}

// Get statistics
$total_alumni = $pdo->query("SELECT COUNT(*) FROM alumni")->fetchColumn();
$approved_alumni = $pdo->query("SELECT COUNT(*) FROM alumni WHERE is_approved = 1")->fetchColumn();
$pending_alumni = $pdo->query("SELECT COUNT(*) FROM alumni WHERE is_approved = 0")->fetchColumn();
$total_jobs = $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$approved_jobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_approved = 1")->fetchColumn();
$total_events = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
$active_events = $pdo->query("SELECT COUNT(*) FROM events WHERE is_active = 1 AND date >= CURDATE()")->fetchColumn();

// Get recent pending alumni
$pending_alumni_list = $pdo->query("SELECT * FROM alumni WHERE is_approved = 0 ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Get recent job posts (from `jobs` table)
$recent_jobs = $pdo->query("SELECT j.*, j.company AS company, CONCAT(a.first_name, ' ', a.last_name) as alumni_name, a.photo as alumni_photo FROM jobs j LEFT JOIN alumni a ON j.alumni_id = a.id ORDER BY j.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Get alumni by course (only active, approved alumni). Coalesce empty course to 'Unspecified' and order by count desc.
$alumni_by_course = $pdo->query("SELECT COALESCE(NULLIF(course, ''), 'Unspecified') AS course, COUNT(*) as count FROM alumni WHERE is_approved = 1 AND is_active = 1 GROUP BY course ORDER BY count DESC")->fetchAll(PDO::FETCH_ASSOC);

$current_page = 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - College Alumni System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-green: #508f5e;
            --dark-green: #377c4d;
            --light-green: #e0efe0;
            --lighter-green: #f0f7f0;
            --accent-gold: #295f3e;
            --text-dark: #333333;
            --text-light: #ffffff;
            --sidebar-width: 280px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--lighter-green);
            overflow-x: hidden;
        }

        /* Admin Sidebar */
        .admin-sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, var(--primary-green), var(--dark-green));
            color: white;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .admin-nav {
            padding: 1rem 0;
        }

        .admin-nav ul {
            list-style: none;
        }

        .admin-nav li {
            margin-bottom: 0.25rem;
        }

        .admin-nav a {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .admin-nav a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--accent-gold);
        }

        .admin-nav a.active {
            background: rgba(255,255,255,0.15);
            color: white;
            border-left-color: var(--accent-gold);
            font-weight: 600;
        }

        .admin-nav a i {
            margin-right: 1rem;
            font-size: 1.1rem;
            width: 20px;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.1);
        }

        .user-info-sidebar {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .user-avatar-sidebar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .user-details {
            flex: 1;
        }

        .user-details strong {
            display: block;
            margin-bottom: 0.25rem;
        }

        .user-details small {
            opacity: 0.8;
        }

        .logout-btn {
            display: block;
            width: 100%;
            padding: 0.75rem;
            background: rgba(255,255,255,0.1);
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.2);
        }

        /* Main Content Area */
        .admin-main {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            padding-top: calc(var(--header-height) + 2rem);
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h2 {
            color: var(--primary-green);
            font-size: 2rem;
        }

        .btn {
            padding: 0.6rem 1.5rem;
            background: var(--primary-green);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn:hover {
            background: var(--dark-green);
            transform: translateY(-2px);
        }

        .btn-lg {
            padding: 0.8rem 2rem;
            font-size: 1.1rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-icon {
            font-size: 2.5rem;
            width: 60px;
            height: 60px;
            background: var(--light-green);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .stat-content {
            flex: 1;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-green);
        }

        .stat-label {
            color: var(--text-dark);
            font-weight: 600;
        }

        .stat-subtext {
            color: #666;
            font-size: 0.875rem;
        }

        /* Card */
        .card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light-green);
        }

        .card-header h3 {
            color: var(--primary-green);
            font-size: 1.3rem;
        }

        /* Grid Layout */
        .grid {
            display: grid;
            gap: 1.5rem;
        }

        .grid-2 {
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        }

        .grid-3 {
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        }

        .grid-4 {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        }

        /* Table */
        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        .table th {
            background: var(--light-green);
            color: var(--primary-green);
            font-weight: 600;
        }

        .table tr:hover {
            background: var(--lighter-green);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.875rem;
        }

        .btn-approve {
            background: #28a745;
        }

        .btn-approve:hover {
            background: #218838;
        }

        .btn-reject {
            background: #dc3545;
        }

        .btn-reject:hover {
            background: #c82333;
        }

        .btn-edit {
            background: #ffc107;
            color: #333;
        }

        .btn-edit:hover {
            background: #e0a800;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        /* Alert */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        /* Action Section */
        .action-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .action-section h4 {
            color: var(--primary-green);
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary-green);
            color: var(--primary-green);
        }

        .btn-outline:hover {
            background: var(--primary-green);
            color: white;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .admin-sidebar.active {
                transform: translateX(0);
            }

            .admin-main {
                margin-left: 0;
            }

            .mobile-toggle {
                display: block !important;
                position: fixed;
                top: 1rem;
                left: 1rem;
                z-index: 999;
                background: var(--primary-green);
                color: white;
                border: none;
                padding: 0.75rem;
                border-radius: 5px;
                cursor: pointer;
            }
        }

        .mobile-toggle {
            display: none;
        }

        @media (max-width: 768px) {
            .grid-2,
            .grid-3,
            .grid-4 {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Admin Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <h2>Admin Panel</h2>
            <p>College of Computing Studies</p>
        </div>

        <nav class="admin-nav">
            <ul>
                <li><a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a></li>
                <li><a href="manage-alumni.php" class="<?php echo $current_page == 'manage-alumni.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Manage Alumni
                </a></li>
                <li><a href="job-posts.php" class="<?php echo $current_page == 'job-posts.php' ? 'active' : ''; ?>">
                    <i class="fas fa-briefcase"></i> Job Posts
                </a></li>
                <li><a href="announcements.php" class="<?php echo $current_page == 'announcements.php' ? 'active' : ''; ?>">
                    <i class="fas fa-bullhorn"></i> Announcements
                </a></li>
                <li><a href="events.php" class="<?php echo $current_page == 'events.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar"></i> Events
                </a></li>
                <li><a href="<?php echo BASE_URL; ?>">
                    <i class="fas fa-home"></i> View Website
                </a></li>
            </ul>
        </nav>

        <div class="sidebar-footer">
            <div class="user-info-sidebar">
                <div class="user-avatar-sidebar">
                    <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
                </div>
                <div class="user-details">
                    <strong><?php echo $_SESSION['name']; ?></strong>
                    <small>Administrator</small>
                </div>
            </div>
            <a href="<?php echo BASE_URL; ?>/auth/logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
        <div class="page-header">
            <div>
                <h2>Admin Dashboard</h2>
                <p>Manage alumni, job posts, events, and announcements</p>
            </div>
        </div>

        <?php if (isset($_SESSION['alert'])): ?>
            <div class="alert alert-<?php echo $_SESSION['alert']['type']; ?>">
                <?php echo $_SESSION['alert']['message']; unset($_SESSION['alert']); ?>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $total_alumni; ?></div>
                    <div class="stat-label">Total Alumni</div>
                    <div class="stat-subtext"><?php echo $approved_alumni; ?> approved</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $pending_alumni; ?></div>
                    <div class="stat-label">Pending Approval</div>
                    <div class="stat-subtext">Awaiting review</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💼</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $total_jobs; ?></div>
                    <div class="stat-label">Job Posts</div>
                    <div class="stat-subtext"><?php echo $approved_jobs; ?> approved</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $total_events; ?></div>
                    <div class="stat-label">Events</div>
                    <div class="stat-subtext"><?php echo $active_events; ?> upcoming</div>
                </div>
            </div>
        </div>

        <div class="grid grid-2">
            <!-- Pending Alumni Approval -->
            <div class="card">
                <div class="card-header">
                    <h3>Pending Alumni Approval</h3>
                    <a href="manage-alumni.php?filter=pending" class="btn btn-sm">View All</a>
                </div>
                <?php if ($pending_alumni_list): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Course</th>
                                    <th>Year</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_alumni_list as $alumni): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(trim(($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? ''))); ?></td>
                                        <td><?php
                                            $course_display_map = [
                                                'BSIT' => 'Bachelor of Science in Information Technology',
                                                'BSCS' => 'Bachelor of Science in Computer Science',
                                                'ACT'  => 'Associate in Computer Technology',
                                            ];
                                            $course_val = $alumni['course'] ?? '';
                                            echo htmlspecialchars($course_display_map[$course_val] ?? $course_val);
                                        ?></td>
                                        <td><?php echo htmlspecialchars($alumni['graduation_year']); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="manage-alumni.php?approve=<?php echo $alumni['id']; ?>" class="btn btn-sm btn-approve">Approve</a>
                                                <a href="manage-alumni.php?reject=<?php echo $alumni['id']; ?>" class="btn btn-sm btn-reject" onclick="return confirm('Are you sure?')">Reject</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 2rem; color: #666;">No pending alumni approvals</p>
                <?php endif; ?>
            </div>

            <!-- Recent Job Posts -->
            <div class="card">
                <div class="card-header">
                    <h3>Recent Job Posts</h3>
                    <a href="job-posts.php" class="btn btn-sm">View All</a>
                </div>
                <?php if ($recent_jobs): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Job Title</th>
                                    <th>Company</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_jobs as $job): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($job['title']); ?></td>
                                        <td><?php echo htmlspecialchars($job['company']); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $job['is_approved'] ? 'status-approved' : 'status-pending'; ?>">
                                                <?php echo $job['is_approved'] ? 'Approved' : 'Pending'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 2rem; color: #666;">No job posts yet</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alumni Distribution by Course -->
            <div class="card">
            <div class="card-header">
                <h3>Alumni Distribution by Course</h3>
            </div>
            <div class="grid grid-4">
                <?php
                // Map course codes to full names for display
                $course_map = [
                    'BSIT' => 'Bachelor of Science in Information Technology',
                    'BSCS' => 'Bachelor of Science in Computer Science',
                    'ACT'  => 'Associate in Computer Technology',
                ];
                ?>
                <?php foreach ($alumni_by_course as $course): ?>
                    <?php $label = $course_map[$course['course']] ?? $course['course']; ?>
                    <div style="text-align: center; padding: 1.5rem; background: var(--lighter-green); border-radius: 8px;">
                        <div class="stat-number"><?php echo $course['count']; ?></div>
                        <div class="stat-label"><?php echo htmlspecialchars($label); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('adminSidebar').classList.toggle('active');
        }

        // Close sidebar when clicking outside on mobile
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