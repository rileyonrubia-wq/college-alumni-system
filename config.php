<?php
// Root configuration file
session_start();

// Define absolute path
define('ROOT_PATH', dirname(__FILE__));

// Database configuration
$host = 'localhost';
$dbname = 'college_alumni_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Define base URL configuration
define('BASE_URL', 'http://localhost/college-alumni-system');

// User roles
define('ROLE_ALUMNI', 'alumni');
define('ROLE_ADMIN', 'admin');

// Load Composer autoload (PHPMailer, etc.)
if (file_exists(ROOT_PATH . '/vendor/autoload.php')) {
    require_once ROOT_PATH . '/vendor/autoload.php';
}

// Core functions that need to be available immediately
function redirect($url) {
    // Ensure exactly one slash between BASE_URL and the provided path
    $base = rtrim(BASE_URL, '/');
    $path = ltrim($url, '/');
    header("Location: " . $base . '/' . $path);
    exit();
}

function setAlert($message, $type = 'success') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

function displayAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        echo "<div class='alert alert-{$alert['type']}'>{$alert['message']}</div>";
        unset($_SESSION['alert']);
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN;
}

// Mail configuration for SMTP (e.g., Gmail)
// For Gmail: use your email as SMTP_USER and generate an App Password at https://myaccount.google.com/apppasswords
// IMPORTANT: Do NOT commit SMTP_PASS to version control. Use environment variables in production.
define('SMTP_ENABLED', true);                                     // Set to true when ready to send mail
define('MAIL_FROM_ADDRESS', 'rilehawge@gmail.com');             // Update this
define('MAIL_FROM_NAME', 'College Alumni System');
define('SMTP_HOST', 'smtp.gmail.com');                           // Gmail SMTP host
define('SMTP_PORT', 587);                                         // 587 for TLS, 465 for SSL
define('SMTP_USER', 'rilehawge@gmail.com');                     // Update this
define('SMTP_PASS', 'myxdypcfsfcvtwgr');                   // Use Gmail App Password, NOT your account password
define('SMTP_SECURE', 'tls');                                     // 'tls' for port 587, 'ssl' for 465
define('MAIL_DEBUG', true);                                       // Set to true to see SMTP debug output in error_log

// Email notification settings
define('NOTIFY_JOB_POST_TO_EMAIL', 'admin@example.com');          // Email to notify when new job posted (comma-separated for multiple)
define('NOTIFY_JOB_POST_ENABLED', false);                         // Set to true to enable job post notifications

// Include the rest of the common functions
require_once ROOT_PATH . '/includes/functions.php';
?>