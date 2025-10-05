<?php
// This just tests if our password is working
require_once '../includes/db-connect.php';

$conn = getDBConnection();

// Get the admin user
$stmt = $conn->prepare("SELECT * FROM Admins WHERE Username = 'admin'");
$stmt->execute();
$admin = $stmt->fetch();

if ($admin) {
    echo "Admin user found!<br>";
    echo "Username: " . $admin['Username'] . "<br>";
    echo "Password hash: " . $admin['PasswordHash'] . "<br><br>";
    
    // Test if password 'admin123' works with this hash
    $password_correct = password_verify('admin123', $admin['PasswordHash']);
    
    if ($password_correct) {
        echo "✅ Password 'admin123' is CORRECT!";
    } else {
        echo "❌ Password 'admin123' is WRONG!";
        echo "<br><br>Let's fix this...";
        
        // Create a new password hash
        $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
        echo "<br>New hash: " . $new_hash;
        
        // Update the database
        $update_stmt = $conn->prepare("UPDATE Admins SET PasswordHash = ? WHERE Username = 'admin'");
        $update_stmt->execute([$new_hash]);
        
        echo "<br>✅ Database updated! Try logging in now.";
    }
} else {
    echo "No admin user found!";
}
?>