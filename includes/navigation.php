<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Toggle Button -->
<button class="sidebar-toggle">
    <i class="fas fa-bars"></i>
    <span class="toggle-tooltip">Toggle Sidebar</span>
</button>



<!-- Sidebar Navigation -->
<aside class="sidebar">
    <?php if (isLoggedIn()): ?>
    <div class="sidebar-user">
        <div class="user-info-compact">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
            </div>
            <div class="user-meta">
                <div class="user-name"><?php echo $_SESSION['name']; ?></div>
                <a href="<?php echo BASE_URL; ?>/auth/logout.php" class="logout-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="sidebar-user">
        <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-outline">
            <i class="fas fa-sign-in-alt"></i> Login
        </a>
    </div>
    <?php endif; ?>

    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/index.php" class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/alumni/directory.php" class="nav-link <?php echo $current_page == 'directory.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span>Alumni Directory</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo BASE_URL; ?>/alumni/jobs.php" class="nav-link <?php echo $current_page == 'jobs.php' ? 'active' : ''; ?>">
                    <i class="fas fa-briefcase"></i>
                    <span>Job Board</span>
                </a>
            </li>
            
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Admin Dashboard</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>/alumni/profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                            <i class="fas fa-user-circle"></i>
                            <span>My Profile</span>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

<!-- Add JavaScript for sidebar toggle -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get the toggle button and handle click
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const body = document.body;
    
    // Check if there's a saved preference
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (sidebarCollapsed) {
        body.classList.add('sidebar-collapsed');
    }
    
    toggleBtn.addEventListener('click', function() {
        body.classList.toggle('sidebar-collapsed');
        // Save the preference
        localStorage.setItem('sidebarCollapsed', body.classList.contains('sidebar-collapsed'));
    });

    // notification handled in header
    
    // Handle escape key to close sidebar on mobile
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && window.innerWidth <= 1024) {
            body.classList.add('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', 'true');
        }
    });
});
</script>