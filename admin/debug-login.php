<?php
session_start();
require_once '../includes/db-connect.php';

echo "<h3>Login Debug Information</h3>";

// Test database connection
try {
    $conn = getDBConnection();
    echo "✓ Database connection successful<br>";
    
    // Check if admin exists
    $stmt = $conn->prepare("SELECT * FROM Admins WHERE Username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✓ Admin user found in database<br>";
        echo "Username: " . $admin['Username'] . "<br>";
        echo "Password Hash: " . $admin['PasswordHash'] . "<br>";
        
        // Test password verification
        $test_password = 'admin123';
        $is_valid = password_verify($test_password, $admin['PasswordHash']);
        echo "Password 'admin123' verification: " . ($is_valid ? '✓ VALID' : '✗ INVALID') . "<br>";
        
        if (!$is_valid) {
            echo "Let's check what's happening:<br>";
            echo "Password we're testing: 'admin123'<br>";
            echo "Hash in database: " . $admin['PasswordHash'] . "<br>";
            
            // Create a new hash to compare
            $new_hash = password_hash($test_password, PASSWORD_DEFAULT);
            echo "New hash of same password: " . $new_hash . "<br>";
            echo "New hash verification: " . (password_verify($test_password, $new_hash) ? '✓ WORKS' : '✗ FAILS') . "<br>";
        }
    } else {
        echo "✗ No admin user found in database<br>";
    }
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<h4>Test Login Form</h4>";
?>

<form method="POST" action="login.php">
    <input type="text" name="username" value="admin" placeholder="Username">
    <input type="password" name="password" value="admin123" placeholder="Password">
    <button type="submit">Test Login</button>
</form>