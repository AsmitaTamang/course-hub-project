<?php
session_start();
require_once '../includes/db-connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();

// Function to sanitize input
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Update this section in register-interest.php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all inputs
    $student_name = sanitizeInput($_POST['student_name']);
    $email = sanitizeInput($_POST['email']);
    $programme_id = intval($_POST['programme_id']); // intval for numbers
    
    // Basic validation
    if (empty($student_name) || empty($email) || $programme_id <= 0) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        try {
            // Insert into database
            $stmt = $conn->prepare("INSERT INTO InterestedStudents (StudentName, Email, ProgrammeID) VALUES (?, ?, ?)");
            $stmt->execute([$student_name, $email, $programme_id]);
            
            $success_message = "Student registration added successfully!";
        } catch (PDOException $e) {
            $error_message = "Error adding registration: " . $e->getMessage();
        }
    }
}

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=student_registrations_' . date('Y-m-d') . '.csv');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, array('Student Name', 'Email', 'Programme', 'Registration Date'));
    
    $stmt = $conn->prepare("
        SELECT i.StudentName, i.Email, p.ProgrammeName, i.RegisteredAt 
        FROM InterestedStudents i 
        JOIN Programmes p ON i.ProgrammeID = p.ProgrammeID 
        ORDER BY i.RegisteredAt DESC
    ");
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

// Get all programmes for the dropdown
$programmes_stmt = $conn->prepare("SELECT ProgrammeID, ProgrammeName FROM Programmes ORDER BY ProgrammeName");
$programmes_stmt->execute();
$programmes = $programmes_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all registrations for display
$stmt = $conn->prepare("
    SELECT i.*, p.ProgrammeName 
    FROM InterestedStudents i 
    JOIN Programmes p ON i.ProgrammeID = p.ProgrammeID 
    ORDER BY i.RegisteredAt DESC
");
$stmt->execute();
$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registrations - Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .export-btn {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin: 1rem 0;
        }
        
        .export-btn:hover {
            background: #219653;
        }
        
        .registrations-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .registrations-table th,
        .registrations-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .registrations-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .no-data {
            text-align: center;
            padding: 2rem;
            color: #7f8c8d;
        }
        
        .add-registration-form {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .submit-btn {
            background: #3498db;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        
        .submit-btn:hover {
            background: #2980b9;
        }
        
        .alert {
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <nav class="admin-nav">
                <h1>Student Registrations</h1>
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="registrations.php" style="background: #34495e;">Registrations</a></li>
                    <li><a href="programmes.php">Manage Programmes</a></li>
                    <li><a href="logout.php" class="logout-btn">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="welcome-message">
            <h2>Student Interest Registrations</h2>
            <p>View and export all student registrations for your programmes.</p>
        </div>

        <!-- Add New Registration Form -->
        <div class="add-registration-form">
            <h3>Add New Student Registration</h3>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error"><?php echo $error_message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="student_name">Student Name *</label>
                    <input type="text" id="student_name" name="student_name" required 
                           value="<?php echo isset($_POST['student_name']) ? htmlspecialchars($_POST['student_name']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="programme_id">Programme *</label>
                    <select id="programme_id" name="programme_id" required>
                        <option value="">Select a programme</option>
                        <?php foreach($programmes as $programme): ?>
                            <option value="<?php echo $programme['ProgrammeID']; ?>"
                                <?php echo (isset($_POST['programme_id']) && $_POST['programme_id'] == $programme['ProgrammeID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($programme['ProgrammeName']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="submit-btn">Add Registration</button>
            </form>
        </div>

        <a href="registrations.php?export=csv" class="export-btn">📥 Export to CSV</a>

        <div class="recent-registrations">
            <?php if (count($registrations) > 0): ?>
                <table class="registrations-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Programme</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($registrations as $registration): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($registration['StudentName']); ?></td>
                                <td><?php echo htmlspecialchars($registration['Email']); ?></td>
                                <td><?php echo htmlspecialchars($registration['ProgrammeName']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($registration['RegisteredAt'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="no-data">No student registrations yet.</p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>