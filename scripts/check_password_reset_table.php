<?php
require_once __DIR__ . '/../config/db.php';

$stmt = $pdo->query("SHOW TABLES LIKE 'password_reset_tokens'");
$exists = $stmt->rowCount() > 0;
if ($exists) {
    echo "password_reset_tokens table exists\n";
    $cols = $pdo->query("DESCRIBE password_reset_tokens")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo $c['Field'] . '\t' . $c['Type'] . '\n';
    }
} else {
    echo "password_reset_tokens table does not exist\n";
}
