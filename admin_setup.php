<?php
$host = 'localhost';
$dbname = 'college_alumni_system';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== Admin Account Diagnostic ===\n\n";
    
    // Check if admin table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin'");
    if ($stmt->rowCount() == 0) {
        echo "❌ Admin table does NOT exist!\n";
        echo "Creating admin table...\n";
        $pdo->exec("CREATE TABLE admin (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        echo "✓ Admin table created\n\n";
    } else {
        echo "✓ Admin table exists\n\n";
    }
    
    // Check admin table structure
    echo "Admin table columns:\n";
    $stmt = $pdo->query("DESCRIBE admin");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  - {$col['Field']} ({$col['Type']})\n";
    }
    echo "\n";
    
    // Check if any admin accounts exist
    $stmt = $pdo->query("SELECT id, username, email FROM admin");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($admins)) {
        echo "❌ No admin accounts found!\n\n";
        echo "Creating default admin account...\n";
        
        // Default admin credentials
        $adminUsername = 'admin';
        $adminPassword = md5('admin123'); // Same hashing method as login
        $adminEmail = 'admin@college-alumni.local';
        $adminName = 'System Administrator';
        
        $stmt = $pdo->prepare("INSERT INTO admin (username, password, email, name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$adminUsername, $adminPassword, $adminEmail, $adminName]);
        
        echo "✓ Default admin account created:\n";
        echo "  Username: $adminUsername\n";
        echo "  Password: admin123\n";
        echo "  Email: $adminEmail\n\n";
    } else {
        echo "✓ Admin accounts found:\n";
        foreach ($admins as $admin) {
            echo "  - Username: {$admin['username']}, Email: {$admin['email']}\n";
        }
        echo "\n";
    }
    
    echo "=== Diagnostic Complete ===\n";
    echo "If you created a new admin account, use those credentials to login.\n";
    echo "If you used the default account, username is 'admin' and password is 'admin123'.\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
