<?php
require_once __DIR__ . '/../config.php';

// Store message before destroying session
$message = 'You have been logged out successfully.';

// Destroy all session data
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Set alert message in a way that will persist after redirect
// Since we destroyed the session, we'll use a GET parameter
header("Location: " . BASE_URL . "/auth/login.php?message=" . urlencode($message));
exit();
?>