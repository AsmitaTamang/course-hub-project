
<?php
require_once 'includes/db-connect.php';
require_once 'includes/header.php';

$conn = getDBConnection();

// Get programme ID from URL - Enhanced security
$programme_id = isset($_GET['programme']) ? intval($_GET['programme']) : 0;
$programme_name = "";

// If programme ID is provided, get programme name
if ($programme_id > 0) {
    $stmt = $conn->prepare("SELECT ProgrammeName FROM Programmes WHERE ProgrammeID = ?");
    $stmt->execute([$programme_id]);
    $programme = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($programme) {
        $programme_name = $programme['ProgrammeName'];
    } else {
        // If programme doesn't exist, redirect to programmes page
        header("Location: programmes.php");
        exit;
    }
}

// Handle form submission
$success_message = "";
$error_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all inputs using your security function :cite[2]:cite[4]
    $student_name = sanitizeInput($_POST['student_name']);
    $email = sanitizeInput($_POST['email']);
    $programme_id = intval($_POST['programme_id']); // intval for numbers
    
    // Enhanced validation
    if (empty($student_name) || empty($email) || $programme_id <= 0) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $student_name)) {
        $error_message = "Name can only contain letters and spaces.";
    } else {
        try {
            // Check if this email is already registered for this programme
            $stmt = $conn->prepare("SELECT InterestID FROM InterestedStudents WHERE Email = ? AND ProgrammeID = ?");
            $stmt->execute([$email, $programme_id]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $error_message = "This email is already registered for this programme. Please use a different email address.";
            } else {
                // Insert new interest registration
                $stmt = $conn->prepare("INSERT INTO InterestedStudents (ProgrammeID, StudentName, Email) VALUES (?, ?, ?)");
                $stmt->execute([$programme_id, $student_name, $email]);
                
                $success_message = "Thank you for registering your interest in " . escapeHTML($programme_name) . "! We'll be in touch with updates about open days, application deadlines, and programme information.";
                
                // Clear form fields
                $student_name = "";
                $email = "";
                $programme_id = 0;
            }
        } catch (PDOException $e) {
            $error_message = "Sorry, there was an error processing your registration. Please try again later.";
            // You can log the error for debugging: error_log($e->getMessage());
        }
    }
}
?>

<section class="registration-form">
    <h1>Register Your Interest</h1>
    
    <?php if (!empty($programme_name) && empty($success_message)): ?>
        <div class="programme-notice">
            <p>You're registering interest in: <strong><?php echo escapeHTML($programme_name); ?></strong></p>
        </div>
    <?php endif; ?>
    
    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <h3>Registration Successful!</h3>
            <p><?php echo $success_message; ?></p>
        </div>
        <div class="text-center">
            <a href="programmes.php" class="btn">Browse More Programmes</a>
            <a href="index.php" class="btn-secondary">Return to Home</a>
        </div>
    <?php else: ?>
        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <h3>Registration Error</h3>
                <p><?php echo escapeHTML($error_message); ?></p>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="register-interest.php" class="interest-form">
            <input type="hidden" name="programme_id" value="<?php echo $programme_id; ?>">
            
            <div class="form-group">
                <label for="student_name">Full Name *</label>
                <input type="text" id="student_name" name="student_name" 
                       value="<?php echo isset($student_name) ? escapeHTML($student_name) : ''; ?>" 
                       required
                       placeholder="Enter your full name">
            </div>
            
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo isset($email) ? escapeHTML($email) : ''; ?>" 
                       required
                       placeholder="your.email@example.com">
                <small>We'll send programme updates to this email address. Your email will not be shared with third parties.</small>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-large">Register Interest</button>
                <a href="<?php echo $programme_id > 0 ? 'programme-detail.php?id=' . $programme_id : 'programmes.php'; ?>" class="btn-secondary">
                    <?php echo $programme_id > 0 ? 'Back to Programme' : 'Cancel'; ?>
                </a>
            </div>
            
            <p class="form-note">
                <small>By registering, you agree to receive emails about this programme, including open days, application deadlines, and important updates. You can unsubscribe at any time.</small>
            </p>
        </form>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>

