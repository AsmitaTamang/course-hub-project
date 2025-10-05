<?php
session_start();
require_once '../includes/db-connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();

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