<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="container nav-container">
        <ul class="nav-menu">
            <li><a href="<?php echo BASE_URL; ?>/index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">Home</a></li>
            <li><a href="<?php echo BASE_URL; ?>/alumni/directory.php" class="<?php echo $current_page == 'directory.php' ? 'active' : ''; ?>">Alumni Directory</a></li>
            <li><a href="<?php echo BASE_URL; ?>/alumni/jobs.php" class="<?php echo $current_page == 'jobs.php' ? 'active' : ''; ?>">Job Board</a></li>
            
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <li><a href="<?php echo BASE_URL; ?>/admin/dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">Admin Dashboard</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/admin/manage-alumni.php" class="<?php echo $current_page == 'manage-alumni.php' ? 'active' : ''; ?>">Manage Alumni</a></li>
                    <li><a href="<?php echo BASE_URL; ?>/admin/announcements.php" class="<?php echo $current_page == 'announcements.php' ? 'active' : ''; ?>">Announcements</a></li>
                <?php else: ?>
                    <li><a href="<?php echo BASE_URL; ?>/alumni/profile.php" class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">My Profile</a></li>
                <?php endif; ?>
            <?php endif; ?>
        </ul>
        
        <div class="user-info">
            <?php if (isLoggedIn()): ?>
                <span>Welcome, <?php echo $_SESSION['name']; ?>!</span>
                <a href="<?php echo BASE_URL; ?>/auth/logout.php" class="btn btn-outline">Logout</a>
            <?php else: ?>
                <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-outline">Login</a>
                <a href="<?php echo BASE_URL; ?>/auth/register.php" class="btn">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>