<?php
// Run this file once to set up the database and admin user
require_once 'includes/db-connect.php';

try {
    $conn = getDBConnection();
    
    // Create Admins table if it doesn't exist
    $conn->exec("
        CREATE TABLE IF NOT EXISTS Admins (
            AdminID INT AUTO_INCREMENT PRIMARY KEY,
            Username VARCHAR(50) NOT NULL UNIQUE,
            PasswordHash VARCHAR(255) NOT NULL,
            CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create default admin user if it doesn't exist
    $stmt = $conn->prepare("SELECT COUNT(*) FROM Admins WHERE Username = 'admin'");
    $stmt->execute();
    $adminExists = $stmt->fetchColumn();
    
    if (!$adminExists) {
        $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO Admins (Username, PasswordHash) VALUES (?, ?)");
        $stmt->execute(['admin', $passwordHash]);
        echo "✅ Admin user created successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    } else {
        echo "✅ Admin user already exists.<br>";
    }
    
    echo "✅ Database setup complete!<br>";
    echo "<a href='admin/login.php'>Go to Admin Login</a>";
    
} catch (PDOException $e) {
    echo "❌ Error setting up database: " . $e->getMessage();
}
?>