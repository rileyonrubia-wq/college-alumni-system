<?php
// Function to sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Function to get alumni count
function getAlumniCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM alumni WHERE is_approved = 1 AND is_active = 1");
    return $stmt->fetchColumn();
}

// Function to get recent alumni
function getRecentAlumni($pdo, $limit = 5) {
    $stmt = $pdo->prepare("SELECT * FROM alumni WHERE is_approved = 1 AND is_active = 1 ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to get total alumni by course
function getAlumniByCourse($pdo) {
    $stmt = $pdo->query("SELECT course, COUNT(*) as count FROM alumni WHERE is_approved = 1 AND is_active = 1 GROUP BY course");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to get job posts count
function getJobPostsCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_approved = 1 AND is_active = 1");
    return $stmt->fetchColumn();
}

// Function to get events count
function getEventsCount($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE is_active = 1 AND date >= CURDATE()");
    return $stmt->fetchColumn();
}

// Function to convert timestamp to "time ago" format
function timeAgo($timestamp) {
    $datetime = new DateTime($timestamp);
    $now = new DateTime();
    $interval = $now->diff($datetime);
    
    if ($interval->y >= 1) {
        return $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
    }
    if ($interval->m >= 1) {
        return $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
    }
    if ($interval->d >= 1) {
        return $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
    }
    if ($interval->h >= 1) {
        return $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
    }
    if ($interval->i >= 1) {
        return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';
    }
    return 'just now';
}

// Function to check if page requires authentication
function requireLogin() {
    if (!isLoggedIn()) {
        setAlert('Please login to access this page.', 'error');
        redirect('/auth/login.php');
    }
}
?>