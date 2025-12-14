<?php
require_once __DIR__ . '/../config/db.php';

$email = 'test@example.com';
$token = bin2hex(random_bytes(16));
$user_type = 'alumni';
$expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

try {
    $stmt = $pdo->prepare("INSERT INTO password_reset_tokens (email, token, user_type, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$email, $token, $user_type, $expires_at]);
    echo "Inserted token: $token\n";
} catch (PDOException $e) {
    echo "Error inserting: " . $e->getMessage() . "\n";
}
