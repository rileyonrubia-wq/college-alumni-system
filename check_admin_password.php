<?php
$host = 'localhost';
$dbname = 'college_alumni_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== Admin Password Diagnostic ===\n\n";
    
    // Get all admin accounts
    $stmt = $pdo->query("SELECT id, username, password FROM admin");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($admins)) {
        echo "Found " . count($admins) . " admin account(s):\n\n";
        
        foreach ($admins as $admin) {
            echo "Username: {$admin['username']}\n";
            echo "Password hash: {$admin['password']}\n";
            echo "Hash length: " . strlen($admin['password']) . "\n";
            echo "\n";
        }
        
        echo "=== Password Test ===\n";
        echo "Testing with password 'admin123':\n";
        echo "MD5 hash: " . md5('admin123') . "\n\n";
        
        // Check if any admin password matches the MD5 hash of 'admin123'
        $testPassword = md5('admin123');
        $stmt = $pdo->prepare("SELECT username FROM admin WHERE password = ?");
        $stmt->execute([$testPassword]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "✓ Found account with 'admin123' password: " . $result['username'] . "\n";
        } else {
            echo "❌ No admin account has 'admin123' as password.\n";
            echo "\nReset all admin passwords to 'admin123'...\n";
            
            // Reset all admin passwords to 'admin123' (MD5 hashed)
            $newPassword = md5('admin123');
            $stmt = $pdo->prepare("UPDATE admin SET password = ?");
            $stmt->execute([$newPassword]);
            
            echo "✓ All admin passwords reset to 'admin123'\n";
            echo "\nYou can now login with:\n";
            echo "  Username: admin (or john_admin or sarah_admin)\n";
            echo "  Password: admin123\n";
        }
    } else {
        echo "❌ No admin accounts found!\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
