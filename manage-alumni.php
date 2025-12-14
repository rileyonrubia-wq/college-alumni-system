<?php
// Redirect shortcut to the admin manage-alumni page
// This allows accessing the admin page via
// http://localhost/college-alumni-system/manage-alumni.php

// If your app is hosted under a different base path, adjust the Location header accordingly.
header('Location: /college-alumni-system/admin/manage-alumni.php');
exit;

// Fallback HTML if headers already sent
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Manage Alumni - Redirect</title>
</head>
<body>
    <p>If you are not redirected automatically, <a href="/college-alumni-system/admin/manage-alumni.php">click here</a>.</p>
</body>
</html>