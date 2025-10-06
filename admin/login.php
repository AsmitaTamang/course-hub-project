<?php
// Enhanced session security at the very top
session_start();

// Regenerate session ID to prevent fixation
session_regenerate_id(true);

// Set secure session parameters
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // Use if you have HTTPS
ini_set('session.use_strict_mode', 1);

require_once '../includes/db-connect.php';

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: dashboard.php");
    exit;
}

$error_message = "";

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input using your security function
    $username = sanitizeInput($_POST['username']);
    $password = trim($_POST['password']); // Keep password raw for verification
    
    // Enhanced validation
    if (empty($username) || empty($password)) {
        $error_message = "Please enter both username and password.";
    } elseif (!preg_match("/^[a-zA-Z0-9_]*$/", $username)) {
        $error_message = "Username can only contain letters, numbers, and underscores.";
    } else {
        try {
            $conn = getDBConnection();
            $stmt = $conn->prepare("SELECT AdminID, Username, PasswordHash FROM Admins WHERE Username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin && password_verify($password, $admin['PasswordHash'])) {
                // Login successful - set comprehensive session data
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['AdminID'];
                $_SESSION['admin_username'] = $admin['Username'];
                $_SESSION['login_time'] = time();
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
                
                // Regenerate session ID after login to prevent fixation
                session_regenerate_id(true);
                
                header("Location: dashboard.php");
                exit;
            } else {
                // Generic error message to prevent username enumeration
                $error_message = "Invalid username or password.";
                // Add delay to prevent timing attacks (simple implementation)
                usleep(rand(100000, 2000000)); // 0.1 to 2 seconds delay
            }
        } catch (PDOException $e) {
            $error_message = "Login failed. Please try again.";
            // Log the actual error for debugging but don't show to users
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - University Course Hub</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .login-box {
            background: white;
            padding: 3rem;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        
        .login-title {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 2rem;
            font-size: 1.5rem;
        }
        
        .login-form .form-group {
            margin-bottom: 1.5rem;
        }
        
        .login-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .login-form input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .login-form input:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .login-btn {
            width: 100%;
            padding: 12px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .login-btn:hover {
            background: #2980b9;
        }
        
        .login-btn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
        }
        
        .demo-credentials {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1.5rem;
            font-size: 0.9rem;
            border-left: 4px solid #3498db;
        }
        
        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 1.5rem;
            font-weight: bold;
        }
        
        .alert-error {
            background: #fee;
            border: 1px solid #e74c3c;
            color: #c0392b;
        }
        
        .security-notice {
            font-size: 0.8rem;
            color: #7f8c8d;
            text-align: center;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <h1 class="login-title">Admin Login</h1>
            
            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo escapeHTML($error_message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="login.php" class="login-form" autocomplete="on">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required 
                           autocomplete="username"
                           value="<?php echo isset($_POST['username']) ? escapeHTML($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required 
                           autocomplete="current-password">
                </div>
                
                <button type="submit" class="login-btn">Login</button>
                
                <div class="demo-credentials">
                    <strong>Demo Credentials:</strong><br>
                    Username: <code>admin</code><br>
                    Password: <code>admin123</code>
                </div>
                
                <div class="security-notice">
                    🔒 Secure admin access only
                </div>
            </form>
        </div>
    </div>
</body>
</html>
